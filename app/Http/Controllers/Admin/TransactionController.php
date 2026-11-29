<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TransactionController extends Controller
{
    /**
     * Tampilkan Halaman Monitoring Transaksi & Escrow Admin.
     */
        public function index(Request $request)
    {
        // Jalankan auto-expire pesanan yang telah kadaluarsa
        app(\App\Services\BookingExpirationService::class)->expireOutdatedBookings();

        $statusFilter = $request->query('status', 'all');
        $sort = $request->query('sort', 'latest');
        $search = $request->query('search', '');

        $query = Contract::with([
            'client.user',
            'photographer.user',
            'bookingDetail.service',
            'payments',
            'cancellation'
        ]);

        if ($statusFilter !== 'all') {
            if ($statusFilter === 'pending_payment') {
                $query->where('status_contract', 'pending_payment');
            } elseif ($statusFilter === 'cancelled') {
                $query->cancelledByUser();
            } elseif ($statusFilter === 'expired') {
                $query->expiredBySystem();
            } else {
                $query->where('status_payout', $statusFilter);
                if ($statusFilter === 'holding') {
                    $query->whereNotIn('status_contract', ['pending_payment', 'cancelled']);
                }
            }
        }

        if (!empty($search)) {
            $extractedId = null;
            if (preg_match('/(?:INV-LM-\d+-0*|#?KTRK-0*)(\d+)/i', $search, $matches)) {
                $extractedId = (int) $matches[1];
            } elseif (is_numeric($search)) {
                $extractedId = (int) $search;
            }

            $query->where(function ($q) use ($search, $extractedId) {
                $q->whereHas('client', function ($cq) use ($search) {
                    $cq->where('nama', 'like', "%{$search}%");
                })->orWhereHas('photographer', function ($pq) use ($search) {
                    $pq->where('nama', 'like', "%{$search}%");
                })->orWhereHas('payments', function ($payq) use ($search) {
                    $payq->where('external_id', 'like', "%{$search}%");
                });

                if ($extractedId) {
                    $q->orWhere('id', $extractedId);
                }
            });
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc')->orderBy('id', 'asc');
        } elseif ($sort === 'highest') {
            $query->orderBy('jumlah', 'desc')->orderBy('id', 'desc');
        } elseif ($sort === 'lowest') {
            $query->orderBy('jumlah', 'asc')->orderBy('id', 'asc');
        } else {
            $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) $perPage = 10;
        $contracts = $query->paginate($perPage)->withQueryString();

        // Calculate Overview Statistics
        $allContracts = Contract::with('payments')->get();
        $allElearning = \App\Models\ElearningTransaction::all();
        
        $totalElearningRevenue = $allElearning->where('payment_status', 'completed')->sum('nominal');
        $totalElearningSales = $allElearning->where('payment_status', 'completed')->count();

        // Query Contest Registrations with Fees
        $contestRegistrations = \App\Models\ContestRegistration::with(['contest', 'user'])
            ->whereHas('contest', function($q) {
                $q->where('biaya_pendaftaran', '>', 0);
            })
            ->latest()
            ->get();

        $allPaidContests = $contestRegistrations->where('status_pembayaran', 'lunas');
        $totalContestRevenue = $allPaidContests->sum(function ($r) {
            $fee = (float) ($r->contest->biaya_pendaftaran ?? 0);
            if ($r->contest && $r->contest->isCommunityContest()) {
                return round($fee * 0.10, 2);
            }
            return $fee;
        });
        $totalContestSales = $allPaidContests->count();

        $settledContracts = $allContracts->where('status_contract', '!=', 'cancelled')->filter(fn($c) => 
            $c->payments->where('payment_status', 'completed')->isNotEmpty() || 
            (in_array($c->status_contract, ['active', 'completed']) && $c->status_payout !== null)
        );

        $totalGrossVolume = $settledContracts->sum(fn($c) => $c->actual_paid_amount > 0 ? $c->actual_paid_amount : $c->jumlah) + $totalElearningRevenue + $totalContestRevenue;
        $totalEscrowHolding = $allContracts->where('status_payout', 'holding')->where('status_contract', '!=', 'cancelled')->filter(fn($c) => $c->payments->where('payment_status', 'completed')->isNotEmpty())->sum(fn($c) => $c->actual_escrow_holding);
        $totalEscrowReady = $allContracts->where('status_payout', 'ready')->filter(fn($c) => $c->payments->where('payment_status', 'completed')->isNotEmpty())->sum(fn($c) => $c->actual_escrow_holding);
        $totalPayoutPaid = $allContracts->where('status_payout', 'paid')->sum(fn($c) => $c->net_payout_amount);
        $totalMarketplaceFee = $settledContracts->sum(function ($c) {
            $paid = $c->actual_paid_amount > 0 ? (float) $c->actual_paid_amount : (float) $c->jumlah;
            if ($c->payment_type === 'dp' && $paid < (float) $c->jumlah) {
                return $paid * 0.10;
            }
            return (float) ($c->fee_marketplace > 0 ? $c->fee_marketplace : ($paid * 0.10));
        });
        $totalPlatformRevenue = $totalMarketplaceFee + $totalElearningRevenue + $totalContestRevenue;

        // Query Elearning Transactions
        $elearningTransactions = \App\Models\ElearningTransaction::with(['user', 'elearning'])
            ->latest()
            ->get();

        return view('admin.transactions.index', compact(
            'contracts',
            'elearningTransactions',
            'contestRegistrations',
            'statusFilter',
            'sort',
            'search',
            'totalGrossVolume',
            'totalEscrowHolding',
            'totalEscrowReady',
            'totalPayoutPaid',
            'totalMarketplaceFee',
            'totalElearningRevenue',
            'totalElearningSales',
            'totalContestRevenue',
            'totalContestSales',
            'totalPlatformRevenue'
        ));
    }

    /**
     * Tampilkan Detail Transaksi Escrow (JSON untuk Modal atau View).
     */
    public function show(Request $request, $id)
    {
        $contract = Contract::with([
            'client.user',
            'photographer.user',
            'photographer.province',
            'photographer.city',
            'bookingDetail.service',
            'bookingDetail.province',
            'bookingDetail.city',
            'payments',
            'testimonial',
            'cancellation'
        ])->findOrFail($id);

        $feeAmount = $contract->fee_marketplace > 0 ? $contract->fee_marketplace : ($contract->jumlah * 0.10);
        $netPayout = $contract->payout_amount > 0 ? $contract->payout_amount : max(0, $contract->jumlah - $feeAmount);

        $dpPayment = $contract->payments->where('contract_payment_type', 'dp')->first();
        $fullPayment = $contract->payments->where('contract_payment_type', 'full')->first();
        $activePayment = $contract->payments->last();

        $data = [
            'id' => $contract->id,
            'contract_code' => 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT),
            'created_at' => $contract->created_at ? $contract->created_at->format('d M Y, H:i') : '-',
            'status_contract' => $contract->status_contract,
            'status_payout' => $contract->status_payout ?? 'holding',
            'payout_at' => $contract->payout_at ? $contract->payout_at->format('d M Y, H:i') : null,
            'payout_requested_at' => $contract->payout_requested_at ? $contract->payout_requested_at->format('d M Y, H:i') : null,
            'payout_notes' => $contract->payout_notes,
            'jumlah' => (float) $contract->jumlah,
            'jumlah_formatted' => 'Rp ' . number_format($contract->jumlah, 0, ',', '.'),
            'fee_amount' => (float) $feeAmount,
            'fee_amount_formatted' => 'Rp ' . number_format($feeAmount, 0, ',', '.'),
            'net_payout' => (float) $netPayout,
            'net_payout_formatted' => 'Rp ' . number_format($netPayout, 0, ',', '.'),
            'client_name' => $contract->client?->nama ?? 'Klien',
            'client_email' => $contract->client?->user?->email ?? '-',
            'client_phone' => $contract->client?->nomor_telepon ?? '-',
            'photographer_name' => $contract->photographer?->nama ?? 'Fotografer',
            'photographer_email' => $contract->photographer?->user?->email ?? '-',
            'photographer_phone' => $contract->photographer?->nomor_telepon ?? '-',
            'photographer_bank_name' => $contract->photographer?->nama_bank ?? null,
            'photographer_bank_account' => $contract->photographer?->nomor_rekening ?? null,
            'photographer_bank_holder' => $contract->photographer?->atas_nama_rekening ?? null,
            'service_name' => $contract->bookingDetail?->service?->nama_layanan ?? 'Paket Foto',
            'booking_date' => $contract->bookingDetail && $contract->bookingDetail->booking_date ? date('d M Y', strtotime($contract->bookingDetail->booking_date)) : '-',
            'booking_time' => $contract->bookingDetail && $contract->bookingDetail->jam_mulai ? ($contract->bookingDetail->jam_mulai . ($contract->bookingDetail->jam_selesai ? ' - ' . $contract->bookingDetail->jam_selesai : '') . ' ' . \App\Services\BookingScheduleService::getTimezoneLabel()) : '-',
            'location' => $contract->bookingDetail?->lokasi ?? '-',
            'status_booking' => $contract->bookingDetail?->status_booking ?? 'pending',
            'hasil_foto_url' => $contract->bookingDetail?->hasil_foto_url ?? null,
            'catatan_fotografer' => $contract->bookingDetail?->catatan_fotografer ?? null,
            'payment_status' => $contract->payments->first()?->payment_status ?? 'pending',
            'payment_type' => $contract->payments->first()?->payment_type ?? 'transfer',
            'payment_external_id' => $contract->invoice_code,
            'bukti_transfer' => $contract->payments->first()?->bukti_transfer ?? null,
            'cancellation_reason' => $contract->cancellation->alasan ?? null,
            'cancelled_by' => $contract->cancellation->dibatalkan_oleh ?? null,
            'refund_amount' => $contract->cancellation ? 'Rp ' . number_format($contract->cancellation->refund_amount, 0, ',', '.') : null,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('admin.transactions.show', compact('contract', 'data', 'feeAmount', 'netPayout', 'dpPayment', 'fullPayment', 'activePayment'));
    }

    /**
     * Verifikasi Pembayaran Transfer Klien oleh Admin.
     */
    public function verifyPayment(Request $request, $id)
    {
        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $contract = Contract::with(['client.user', 'photographer.user', 'bookingDetail', 'payments'])
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($contract->status_contract === 'cancelled') {
                return ['error' => 'Pesanan sesi foto yang telah dibatalkan tidak dapat diverifikasi pembayarannya.'];
            }

            if ($contract->status_contract === 'draft' || ($contract->status_contract === 'pending' && !$contract->is_validated_photographer)) {
                return ['error' => 'Pembayaran belum dapat diverifikasi karena fotografer belum menyetujui reservasi ini.'];
            }

            $payment = $contract->payments->where('payment_status', 'pending')->first();
            if (!$payment) {
                return ['error' => 'Seluruh pembayaran untuk pesanan sesi ini telah diverifikasi sebelumnya.'];
            }

            $payment->update([
                'payment_status' => 'completed',
            ]);

            // Jika kontrak bertipe DP dan ini adalah verifikasi DP awal, terbitkan record tagihan pelunasan
            if ($contract->payment_type === 'dp' && !$contract->payments()->where('contract_payment_type', 'full')->exists()) {
                $sisaPelunasan = max(0, $contract->jumlah - $contract->jumlah_dp);
                \App\Models\Payment::create([
                    'id_contract' => $contract->id,
                    'payment_amount' => $sisaPelunasan,
                    'payment_status' => 'pending',
                    'contract_payment_type' => 'full',
                    'payment_type' => 'transfer',
                    'external_id' => 'INV-LNS-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
                ]);
            }

            $alreadyCompleted = $contract->status_contract === 'completed' && $contract->is_validated_client;

            $contractUpdates = [
                'status_contract' => $alreadyCompleted ? 'completed' : 'active',
            ];

            if ($alreadyCompleted) {
                $contractUpdates['status_payout'] = 'ready';
            } elseif (empty($contract->status_payout) || $contract->status_payout === 'holding') {
                $contractUpdates['status_payout'] = 'holding';
            }

            $contract->update($contractUpdates);

            if ($contract->bookingDetail && $contract->bookingDetail->status_booking !== 'completed') {
                $contract->bookingDetail->update([
                    'status_booking' => 'confirmed'
                ]);
            }

            return [
                'contract' => $contract,
                'payment' => $payment,
            ];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contract = $txResult['contract'];
        $payment = $txResult['payment'];
        $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);
        $isPelunasan = $contract->payment_type === 'dp' && $payment->contract_payment_type === 'full';

        // Notifikasi ke Klien
        if ($contract->client && $contract->client->id_user) {
            $clientNotifTitle = $isPelunasan ? 'Pelunasan Sesi Foto Terverifikasi' : 'Pembayaran Sesi Foto Terverifikasi';
            $clientNotifDesc = $isPelunasan 
                ? "Pembayaran pelunasan untuk sesi {$code} telah diverifikasi oleh Admin. Sesi pemotretan Anda kini lunas."
                : "Pembayaran untuk sesi {$code} telah diverifikasi oleh Admin. Jadwal pemotretan Anda kini aktif.";

            \App\Models\Notification::send(
                $contract->client->id_user,
                $clientNotifTitle,
                $clientNotifDesc,
                'payment_verified',
                url('/client/bookings')
            );
        }

        // Notifikasi ke Fotografer
        if ($contract->photographer && $contract->photographer->id_user) {
            $photoNotifTitle = $isPelunasan ? 'Pelunasan Pesanan Foto Dikonfirmasi' : 'Pesanan Foto Baru Dikonfirmasi';
            $photoNotifDesc = $isPelunasan
                ? "Klien telah menyelesaikan pelunasan pembayaran sesi {$code} dan telah diverifikasi oleh Admin."
                : "Klien telah menyelesaikan pembayaran sesi {$code} dan telah diverifikasi oleh Admin. Jadwal pemotretan siap dilaksanakan.";

            \App\Models\Notification::send(
                $contract->photographer->id_user,
                $photoNotifTitle,
                $photoNotifDesc,
                'booking_confirmed',
                url('/photographer/bookings')
            );
        }

        \App\Models\ActivityLog::record(
            'payment_verified_admin',
            "Admin memverifikasi pembayaran transfer untuk sesi {$code}",
            $contract
        );

        return redirect()->back()->with('success', "Pembayaran sesi {$code} berhasil diverifikasi. Jadwal sesi kini aktif.");
    }

    /**
     * Tolak Bukti Transfer Klien oleh Admin.
     */
    public function rejectPayment(Request $request, $id)
    {
        $alasan = $request->input('alasan', 'Bukti transfer tidak valid atau nominal tidak sesuai.');

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $contract = Contract::with(['client.user', 'payments'])
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = $contract->payments->where('payment_status', 'pending')->first() ?: $contract->payments->first();

            if ($payment && $payment->payment_status === 'completed') {
                return ['error' => 'Pembayaran yang sudah berstatus lunas (completed) tidak dapat ditolak.'];
            }

            if (in_array($contract->status_contract, ['completed', 'cancelled'])) {
                return ['error' => 'Status pesanan sesi ini tidak dapat diubah lagi.'];
            }

            if ($contract->status_contract === 'draft' || ($contract->status_contract === 'pending' && !$contract->is_validated_photographer)) {
                return ['error' => 'Bukti pembayaran belum dapat diproses karena fotografer belum menyetujui reservasi ini.'];
            }

            $oldProof = null;
            if ($payment) {
                $oldProof = $payment->bukti_transfer;
                $payment->update([
                    'payment_status' => 'pending',
                    'bukti_transfer' => null, // reset agar klien dapat mengunggah ulang
                ]);
            }

            // Pastikan status kontrak pending_payment dan perbarui tenggat pembayaran secara adaptif sesuai jadwal sesi
            $contract->update([
                'status_contract' => 'pending_payment',
                'expired_at' => $contract->calculatePaymentDeadline(),
            ]);

            return [
                'contract' => $contract,
                'oldProof' => $oldProof,
            ];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contract = $txResult['contract'];
        $oldProof = $txResult['oldProof'];
        if ($oldProof) {
            if (str_contains($oldProof, '/storage/booking_payment_proofs/')) {
                $oldPath = str_replace(asset('storage/'), '', $oldProof);
                Storage::disk('public')->delete(ltrim($oldPath, '/'));
            } elseif (str_starts_with($oldProof, 'booking_payment_proofs/') && Storage::disk('public')->exists($oldProof)) {
                Storage::disk('public')->delete($oldProof);
            }
        }

        $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);

        if ($contract->client && $contract->client->id_user) {
            \App\Models\Notification::send(
                $contract->client->id_user,
                'Bukti Transfer Ditolak Admin',
                "Bukti transfer untuk sesi {$code} ditolak Admin: {$alasan}. Silakan unggah ulang bukti transfer yang valid.",
                'payment_rejected',
                url('/pembayaran/' . $contract->id)
            );
        }

        \App\Models\ActivityLog::record(
            'payment_rejected_admin',
            "Admin menolak bukti transfer sesi {$code}: {$alasan}",
            $contract,
            ['alasan' => $alasan]
        );

        return redirect()->back()->with('success', "Bukti transfer sesi {$code} berhasil ditolak. Klien diminta untuk mengunggah ulang.");
    }

    /**
     * Cairkan Dana Payout (90%) ke Rekening Fotografer.
     */
    public function releasePayout(Request $request, $id)
    {
        $request->validate([
            'payout_notes' => 'nullable|string|max:500',
            'bukti_transfer_payout' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ], [
            'bukti_transfer_payout.image' => 'Bukti transfer harus berupa gambar.',
            'bukti_transfer_payout.mimes' => 'Format bukti transfer harus JPG, PNG, atau WEBP.',
            'bukti_transfer_payout.max' => 'Ukuran bukti transfer maksimal 10 MB.',
        ]);

        $payoutSlipUrl = null;
        if ($request->hasFile('bukti_transfer_payout')) {
            $path = $request->file('bukti_transfer_payout')->store('payout_proofs', 'public');
            $payoutSlipUrl = asset('storage/' . $path);
        }

        $adminNote = $request->input('payout_notes') ?: 'Pencairan disetujui Admin.';

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $adminNote, $payoutSlipUrl) {
            $contract = Contract::with(['photographer.user', 'client.user'])
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($contract->status_payout !== 'ready') {
                return ['error' => 'Dana payout hanya dapat dicairkan jika status escrow telah "ready" (klien telah menyetujui hasil foto).'];
            }

            $feeRate = 0.10; // 10%
            $feeMarketplace = (float) ($contract->fee_marketplace > 0 ? $contract->fee_marketplace : ($contract->jumlah * $feeRate));
            $payoutAmount = (float) ($contract->payout_amount > 0 ? $contract->payout_amount : ($contract->jumlah - $feeMarketplace));

            $notes = $contract->payout_notes ? $contract->payout_notes . " | [Pencairan: {$adminNote}]" : $adminNote;
            if ($payoutSlipUrl) {
                $notes .= " | Bukti Transfer Bank: " . $payoutSlipUrl;
            }

            $contract->update([
                'status_payout' => 'paid',
                'fee_marketplace' => $feeMarketplace,
                'payout_amount' => $payoutAmount,
                'payout_at' => now(),
                'payout_notes' => $notes,
            ]);

            return [
                'contract' => $contract,
                'payoutAmount' => $payoutAmount,
                'feeMarketplace' => $feeMarketplace,
            ];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contract = $txResult['contract'];
        $payoutAmount = $txResult['payoutAmount'];
        $feeMarketplace = $txResult['feeMarketplace'];

        $formattedAmount = 'Rp ' . number_format($payoutAmount, 0, ',', '.');
        $photoName = $contract->photographer->nama ?? 'Fotografer';

        // Dispatch Notification to Photographer
        if ($contract->photographer && $contract->photographer->id_user) {
            \App\Models\Notification::send(
                $contract->photographer->id_user,
                'Payout Dana Berhasil Dicairkan',
                "Dana Payout sebesar {$formattedAmount} untuk sesi KTRK-" . str_pad($contract->id, 5, '0', STR_PAD_LEFT) . " telah dicairkan ke rekening Anda.",
                'payout',
                url('/photographer/reports')
            );
        }

        // Record Activity Log
        \App\Models\ActivityLog::record(
            'payout_released',
            "Admin mencairkan dana payout sebesar {$formattedAmount} ke fotografer {$photoName} untuk sesi KTRK-" . str_pad($contract->id, 5, '0', STR_PAD_LEFT),
            $contract,
            ['payout_amount' => $payoutAmount, 'fee_marketplace' => $feeMarketplace]
        );

        return redirect()->back()->with('success', "Payout sebesar {$formattedAmount} berhasil dicairkan ke {$photoName}!");
    }

    /**
     * Process Refund Dana ke Klien.
     */
    public function processRefund(Request $request, $id)
    {
        $request->validate([
            'refund_notes' => 'nullable|string|max:500'
        ]);

        $notes = $request->input('refund_notes') ?: 'Refund dana disetujui Admin.';

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $notes) {
            $contract = Contract::with(['client.user', 'photographer.user', 'bookingDetail', 'cancellation', 'payments'])
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($contract->status_payout === 'paid') {
                return ['error' => 'Transaksi tidak dapat direfund karena dana sudah dicairkan ke fotografer.'];
            }

            if ($contract->status_payout === 'refunded') {
                return ['error' => 'Transaksi ini sudah direfund sebelumnya.'];
            }

            $hasPaid = $contract->payments->where('payment_status', 'completed')->isNotEmpty();
            if (!$hasPaid) {
                return ['error' => 'Transaksi tidak dapat direfund karena tidak ada pembayaran yang diterima dari klien.'];
            }

            if ($contract->status_contract !== 'cancelled') {
                return ['error' => 'Refund hanya dapat diproses untuk pesanan yang telah dibatalkan.'];
            }

            $contract->update([
                'status_payout' => 'refunded',
                'status_contract' => 'cancelled',
                'fee_marketplace' => 0,
                'payout_amount' => 0,
                'payout_notes' => $notes,
                'expired_at' => now(),
            ]);

            $contract->payments()->where('payment_status', 'pending')->update(['payment_status' => 'failed']);

            if ($contract->bookingDetail) {
                $contract->bookingDetail->update(['status_booking' => 'cancelled']);
            }

            $actualPaid = (float) $contract->payments->where('payment_status', 'completed')->sum('payment_amount');
            $refundAmount = $actualPaid > 0 ? $actualPaid : ($contract->payment_type === 'dp' && $contract->jumlah_dp > 0 ? (float) $contract->jumlah_dp : (float) $contract->jumlah);

            if ($contract->cancellation) {
                $contract->cancellation->update([
                    'refund_amount' => $refundAmount,
                    'alasan' => $contract->cancellation->alasan ? $contract->cancellation->alasan . " | Admin: {$notes}" : $notes,
                ]);
            } else {
                \App\Models\ContractCancellation::create([
                    'id_contract' => $contract->id,
                    'alasan' => $notes,
                    'dibatalkan_oleh' => 'admin',
                    'refund_amount' => $refundAmount,
                ]);
            }

            return [
                'contract' => $contract,
                'refundAmount' => $refundAmount,
            ];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contract = $txResult['contract'];
        $refundAmount = $txResult['refundAmount'];

        $clientName = $contract->client->nama ?? 'Klien';
        $formattedAmount = 'Rp ' . number_format($refundAmount, 0, ',', '.');

        // Kirim Notifikasi in-app ke Klien
        if ($contract->client && $contract->client->id_user) {
            \App\Models\Notification::send(
                $contract->client->id_user,
                'Pengembalian Dana Berhasil',
                "Dana sebesar {$formattedAmount} untuk sesi KTRK-" . str_pad($contract->id, 5, '0', STR_PAD_LEFT) . " telah disetujui untuk dikembalikan ke akun Anda. Catatan: {$notes}",
                'refund',
                url('/client/bookings')
            );
        }

        // Kirim Notifikasi in-app ke Fotografer
        if ($contract->photographer && $contract->photographer->id_user) {
            \App\Models\Notification::send(
                $contract->photographer->id_user,
                'Pembatalan dan Pengembalian Dana Sesi',
                "Sesi booking KTRK-" . str_pad($contract->id, 5, '0', STR_PAD_LEFT) . " telah dibatalkan dan pengembalian dana diproses ke klien. Catatan: {$notes}",
                'refund',
                url('/photographer/bookings')
            );
        }

        // Record Activity Log
        \App\Models\ActivityLog::record(
            'refund_processed',
            "Admin menyetujui pengembalian dana (refund) sebesar {$formattedAmount} ke klien {$clientName} untuk sesi KTRK-" . str_pad($contract->id, 5, '0', STR_PAD_LEFT),
            $contract,
            ['refund_amount' => $refundAmount, 'notes' => $notes]
        );

        return redirect()->back()->with('success', "Dana transaksi sebesar {$formattedAmount} berhasil direfund ke akun {$clientName}.");
    }

    /**
     * Verifikasi Pembayaran Kursus E-Learning dan Buka Akses Penuh.
     */
    public function verifyElearningPayment($id)
    {
        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $tx = \App\Models\ElearningTransaction::with(['user', 'elearning'])->lockForUpdate()->findOrFail($id);
            if ($tx->payment_status === 'completed') {
                return ['info' => 'Pembayaran kursus ini sudah diverifikasi sebelumnya.'];
            }

            $tx->update([
                'payment_status' => 'completed',
                'paid_at' => now(),
            ]);

            \App\Models\ELearningProgress::firstOrCreate(
                ['id_user' => $tx->id_user, 'id_elearning' => $tx->id_elearning],
                ['status' => 'sedang_belajar', 'progress_percentage' => 0]
            );

            return ['ok' => true, 'tx' => $tx];
        });

        if (isset($txResult['info'])) {
            return redirect()->back()->with('info', $txResult['info']);
        }

        $tx = $txResult['tx'];
        if ($tx->user && $tx->elearning) {
            \App\Models\Notification::send(
                $tx->id_user,
                'Pembayaran Kursus Dikonfirmasi',
                "Pembayaran kursus '{$tx->elearning->judul}' ({$tx->invoice_code}) telah diverifikasi Admin. Seluruh materi kini terbuka.",
                'course_enrolled',
                route('public.elearning.show', $tx->elearning->slug)
            );
        }

        \App\Models\ActivityLog::record(
            'elearning_payment_verified',
            "Admin memverifikasi pembayaran kursus E-Learning {$tx->invoice_code}",
            $tx->elearning ?? $tx
        );

        return redirect()->back()->with('success', "Pembayaran E-Learning {$tx->invoice_code} berhasil diverifikasi.");
    }

    /**
     * Tolak Bukti Pembayaran Kursus E-Learning.
     */
    public function rejectElearningPayment($id)
    {
        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            $tx = \App\Models\ElearningTransaction::with(['user', 'elearning'])->lockForUpdate()->findOrFail($id);
            if ($tx->payment_status === 'completed') {
                return ['error' => 'Transaksi yang sudah lunas tidak dapat ditolak.'];
            }

            $tx->update([
                'payment_status' => 'failed',
            ]);

            return ['ok' => true, 'tx' => $tx];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $tx = $txResult['tx'];
        if ($tx->user && $tx->elearning) {
            \App\Models\Notification::send(
                $tx->id_user,
                'Pembayaran Kursus Ditolak',
                "Bukti pembayaran untuk kursus '{$tx->elearning->judul}' ({$tx->invoice_code}) ditolak Admin. Silakan unggah ulang bukti pembayaran yang valid.",
                'course_payment_rejected',
                route('public.elearning.checkout', $tx->elearning->slug)
            );
        }

        return redirect()->back()->with('info', "Pembayaran E-Learning {$tx->invoice_code} ditandai gagal.");
    }
}