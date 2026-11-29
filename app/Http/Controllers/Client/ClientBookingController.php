<?php



namespace App\Http\Controllers\Client;



use App\Http\Controllers\Controller;

use App\Models\Contract;

use App\Models\RoleClient;
use App\Services\BookingScheduleService;
use Illuminate\Http\Request;



class ClientBookingController extends Controller

{

    /**

     * Display Client Reservations List.

     */

    public function index(Request $request)

    {

        $clientProfile = RoleClient::where('id_user', auth()->id())->first();



        // If no client profile exists yet, pick first client or create dummy for demo

        if (!$clientProfile) {

            $clientProfile = RoleClient::firstOrCreate(

                ['id_user' => auth()->id()],

                ['nama' => auth()->user()->nama ?? null]

            );

        }

        // Jalankan auto-expire untuk pesanan klien yang kadaluarsa (waktu habis / sesi terlewati)
        app(\App\Services\BookingExpirationService::class)->expireOutdatedBookings($clientProfile->id);



        $query = Contract::with([

            'photographer.user',

            'photographer.province',

            'photographer.city',

            'bookingDetail.service',

            'bookingDetail.province',

            'bookingDetail.city',

            'payments',

            'testimonial',

            'photographerClientReview'

        ])

        ->where('id_client', $clientProfile->id);



        $filterStatus = $request->query('status', 'all');

        if ($filterStatus && $filterStatus !== 'all') {
            if ($filterStatus === 'pending_confirmation' || $filterStatus === 'pending') {
                $query->whereNotIn('status_contract', ['cancelled'])
                      ->where(function ($q) {
                          $q->whereIn('status_contract', ['draft', 'pending'])
                            ->orWhere('is_validated_photographer', false);
                      })
                      ->whereHas('bookingDetail', fn($q) => $q->where('status_booking', 'pending'));
            } elseif ($filterStatus === 'pending_payment') {
                $query->whereNotIn('status_contract', ['cancelled'])
                      ->where(function ($q) {
                          $q->where('status_contract', 'pending_payment')
                            ->orWhere(function ($sub) {
                                $sub->where('is_validated_photographer', true)
                                    ->whereIn('status_contract', ['approved', 'pending_payment']);
                            });
                      });
            } elseif ($filterStatus === 'confirmed') {
                $query->where('status_contract', 'active')
                      ->whereHas('bookingDetail', fn($q) => $q->whereNull('hasil_foto_url'));
            } elseif ($filterStatus === 'pending_client') {
                $query->whereNotIn('status_contract', ['cancelled'])
                      ->where('is_validated_client', false)
                      ->whereHas('bookingDetail', fn($q) => $q->whereNotNull('hasil_foto_url')->where(function ($sub) {
                          $sub->whereNull('catatan_fotografer')
                              ->orWhere('catatan_fotografer', 'not like', 'Klien meminta revisi:%');
                      }));
            } elseif ($filterStatus === 'revision') {
                $query->whereNotIn('status_contract', ['cancelled'])
                      ->where('is_validated_client', false)
                      ->whereHas('bookingDetail', fn($q) => $q->whereNotNull('hasil_foto_url')->where('catatan_fotografer', 'like', 'Klien meminta revisi:%'));
            } elseif ($filterStatus === 'completed') {
                $query->where('status_contract', 'completed')
                      ->where('is_validated_client', true);
            } elseif ($filterStatus === 'cancelled') {
                $query->cancelledByUser();
            } elseif ($filterStatus === 'expired') {
                $query->expiredBySystem();
            }
        }



        $stats = [
            'all' => Contract::where('id_client', $clientProfile->id)->count(),
            'pending' => Contract::where('id_client', $clientProfile->id)
                ->whereNotIn('status_contract', ['cancelled'])
                ->whereHas('bookingDetail', fn($q) => $q->where('status_booking', 'pending'))->count(),
            'confirmed' => Contract::where('id_client', $clientProfile->id)
                ->whereNotIn('status_contract', ['cancelled'])
                ->whereHas('bookingDetail', fn($q) => $q->where('status_booking', 'confirmed'))->count(),
            'completed' => Contract::where('id_client', $clientProfile->id)
                ->whereNotIn('status_contract', ['cancelled'])
                ->whereHas('bookingDetail', fn($q) => $q->where('status_booking', 'completed'))->count(),
        ];



        $contracts = $query->latest()

            ->paginate((int) ($request->query('per_page') && in_array((int)$request->query('per_page'), [10, 20, 50, 100]) ? $request->query('per_page') : 10))

            ->withQueryString();



        // Pengingat Sesi Pintar H-1 & Hari-H untuk Klien

        $urgentSession = \App\Models\ContractBooking::whereHas('contract', function ($q) use ($clientProfile) {

                $q->where('id_client', $clientProfile->id)

                  ->whereNotIn('status_contract', ['cancelled', 'completed']);

            })

            ->upcomingUrgent()

            ->with(['contract.photographer.user', 'service'])

            ->first();

        if ($urgentSession && auth()->check()) {
            BookingScheduleService::dispatchUrgentSessionNotification($urgentSession, auth()->user(), 'client');
        }



        return view('client.bookings.index', compact('contracts', 'clientProfile', 'filterStatus', 'stats', 'urgentSession'));

    }



    /**

     * Display Client Invoices List.

     */

    public function invoices(Request $request)

    {

        $clientProfile = RoleClient::where('id_user', auth()->id())->first();



        if (!$clientProfile) {

            $clientProfile = RoleClient::firstOrCreate(

                ['id_user' => auth()->id()],

                ['nama' => auth()->user()->nama ?? null]

            );

        }

        // Jalankan auto-expire untuk pesanan klien yang kadaluarsa (waktu habis / sesi terlewati)
        app(\App\Services\BookingExpirationService::class)->expireOutdatedBookings($clientProfile->id);



        $query = Contract::with([

            'photographer.city',

            'bookingDetail.service',

            'payments'

        ])

        ->where('id_client', $clientProfile->id);



        $filterStatus = $request->query('status', 'all');

        if ($filterStatus && $filterStatus !== 'all') {
            if ($filterStatus === 'completed') {
                $query->where('status_contract', '!=', 'cancelled')
                      ->where(function ($q) {
                          $q->where('status_contract', 'completed')
                            ->orWhere(function ($sub) {
                                $sub->where('payment_type', 'full')
                                    ->whereHas('payments', fn($p) => $p->where('payment_status', 'completed'));
                            })
                            ->orWhere(function ($sub) {
                                $sub->where('payment_type', 'dp')
                                    ->where(function ($dpQ) {
                                        $dpQ->where('status_contract', 'completed')
                                            ->orWhereHas('payments', fn($p) => $p->where('contract_payment_type', 'full')->where('payment_status', 'completed'));
                                    });
                            });
                      });
            } elseif ($filterStatus === 'dp_paid') {
                $query->where('status_contract', '!=', 'cancelled')
                      ->where('status_contract', '!=', 'completed')
                      ->where('payment_type', 'dp')
                      ->whereHas('payments', fn($p) => $p->where('payment_status', 'completed'))
                      ->whereDoesntHave('payments', fn($p) => $p->where('contract_payment_type', 'full')->where('payment_status', 'completed'));
            } elseif ($filterStatus === 'pending') {
                $query->whereNotIn('status_contract', ['cancelled', 'completed'])
                      ->whereHas('payments', fn($p) => $p->where('payment_status', 'pending'));
            } elseif ($filterStatus === 'cancelled') {
                $query->cancelledByUser();
            } elseif ($filterStatus === 'expired') {
                $query->expiredBySystem();
            }
        }



        $allContracts = Contract::where('id_client', $clientProfile->id)->with('payments')->get();



        // Query Elearning Transactions for Current User

        $elearningQuery = \App\Models\ElearningTransaction::with('elearning')

            ->where('id_user', auth()->id());



        if ($filterStatus && $filterStatus !== 'all') {
            if ($filterStatus === 'completed') {
                $elearningQuery->where('payment_status', 'completed');
            } elseif ($filterStatus === 'pending') {
                $elearningQuery->where('payment_status', 'pending');
            } elseif (in_array($filterStatus, ['cancelled', 'expired', 'failed'])) {
                $elearningQuery->where('payment_status', 'failed');
            } else {
                $elearningQuery->whereRaw('1 = 0');
            }
        }



        $elearningTransactions = $elearningQuery->latest()->get();

        $allElearning = \App\Models\ElearningTransaction::where('id_user', auth()->id())->get();



        $elearningPaidCount = $allElearning->where('payment_status', 'completed')->count();

        $elearningPendingCount = $allElearning->where('payment_status', 'pending')->count();

        $elearningPaidAmount = $allElearning->where('payment_status', 'completed')->sum('nominal');



        // Query Paid Contests for Current User
        $contestBaseQuery = \App\Models\ContestRegistration::with('contest')
            ->where('id_user', auth()->id())
            ->whereHas('contest', function($q) {
                $q->withTrashed()->where('biaya_pendaftaran', '>', 0);
            });

        $contestQuery = clone $contestBaseQuery;
        if ($filterStatus && $filterStatus !== 'all') {
            if ($filterStatus === 'completed') {
                $contestQuery->where('status_pembayaran', 'lunas');
            } elseif ($filterStatus === 'pending') {
                $contestQuery->whereIn('status_pembayaran', ['menunggu_konfirmasi', 'menunggu_pembayaran']);
            } elseif (in_array($filterStatus, ['cancelled', 'expired', 'failed'])) {
                $contestQuery->where('status_pendaftaran', 'ditolak');
            } else {
                $contestQuery->whereRaw('1 = 0');
            }
        }

        $contestRegistrations = $contestQuery->latest()->get();
        $allContestRegistrations = $contestBaseQuery->latest()->get();

        $contestPaidCount = $allContestRegistrations->where('status_pembayaran', 'lunas')->count();

        $contestPendingCount = $allContestRegistrations->whereIn('status_pembayaran', ['menunggu_konfirmasi', 'menunggu_pembayaran'])->count();

        $contestPaidAmount = $allContestRegistrations->where('status_pembayaran', 'lunas')->sum(fn($r) => (float) ($r->contest->biaya_pendaftaran ?? 0));



        $contractPaidCount = $allContracts->where('status_contract', '!=', 'cancelled')->filter(function ($c) {
            if ($c->status_contract === 'completed') {
                return true;
            }
            if ($c->payment_type === 'dp') {
                return $c->payments->where('contract_payment_type', 'full')->where('payment_status', 'completed')->isNotEmpty();
            }
            return $c->payments->where('payment_status', 'completed')->isNotEmpty();
        })->count();

        $contractPendingCount = $allContracts->whereNotIn('status_contract', ['cancelled', 'completed'])
            ->filter(fn($c) => $c->payments->where('payment_status', 'pending')->isNotEmpty() || ($c->status_contract === 'pending_payment' && $c->payments->isEmpty()))
            ->count();

        $contractPaidAmount = $allContracts->sum(function ($c) {
            $paidPayments = $c->payments->where('payment_status', 'completed');
            if ($paidPayments->isNotEmpty()) {
                return (float) $paidPayments->sum('payment_amount');
            }
            if (in_array($c->status_contract, ['active', 'completed'])) {
                return (float) $c->jumlah;
            }
            return 0.0;
        });



        $stats = [

            'all' => $allContracts->count() + $allElearning->count() + $allContestRegistrations->count(),

            'completed' => $contractPaidCount + $elearningPaidCount + $contestPaidCount,

            'pending' => $contractPendingCount + $elearningPendingCount + $contestPendingCount,

            'paid_amount' => $contractPaidAmount + $elearningPaidAmount + $contestPaidAmount,

            'contracts_count' => $allContracts->count(),

            'elearning_count' => $allElearning->count(),

            'contest_count' => $allContestRegistrations->count(),

        ];



        $contracts = $query->latest()

            ->paginate((int) ($request->query('per_page') && in_array((int)$request->query('per_page'), [10, 20, 50, 100]) ? $request->query('per_page') : 10))

            ->withQueryString();



        return view('client.invoices.index', compact('contracts', 'elearningTransactions', 'contestRegistrations', 'clientProfile', 'filterStatus', 'stats'));

    }



    /**

     * Display Client Photo Galleries (Completed Sessions).

     */

    public function galleries(Request $request)

    {

        $clientProfile = RoleClient::where('id_user', auth()->id())->first();



        if (!$clientProfile) {

            $clientProfile = RoleClient::firstOrCreate(

                ['id_user' => auth()->id()],

                ['nama' => auth()->user()->nama ?? null]

            );

        }

        // Jalankan auto-expire untuk pesanan klien yang kadaluarsa (waktu habis / sesi terlewati)
        app(\App\Services\BookingExpirationService::class)->expireOutdatedBookings($clientProfile->id);



        $baseQuery = Contract::where('id_client', $clientProfile->id)
            ->where('status_contract', '!=', 'cancelled')
            ->whereHas('bookingDetail', function ($q) {
                $q->whereNotNull('hasil_foto_url');
            });

        // 4 Ringkasan Metrik Riil Database (Rule #64)
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'pending_client' => (clone $baseQuery)->where('is_validated_client', false)->count(),
            'completed' => (clone $baseQuery)->where('is_validated_client', true)->count(),
            'unreviewed' => (clone $baseQuery)->doesntHave('testimonial')->count(),
            'reviewed' => (clone $baseQuery)->has('testimonial')->count(),
        ];

        $filterStatus = $request->query('status', 'all');
        $searchQuery = trim($request->query('q', ''));

        $query = Contract::with([
            'photographer.user',
            'bookingDetail.service',
            'payments',
            'testimonial',
            'photographerClientReview'
        ])
        ->where('id_client', $clientProfile->id)
        ->where('status_contract', '!=', 'cancelled')
        ->whereHas('bookingDetail', function ($q) {
            $q->whereNotNull('hasil_foto_url');
        });

        // Filter Status Logic
        if ($filterStatus && $filterStatus !== 'all') {
            if ($filterStatus === 'pending') {
                $query->where('is_validated_client', false)
                      ->whereHas('bookingDetail', function ($b) {
                          $b->where(function ($sub) {
                              $sub->whereNull('catatan_fotografer')
                                  ->orWhere('catatan_fotografer', 'not like', 'Klien meminta revisi:%');
                          });
                      });
            } elseif ($filterStatus === 'revision') {
                $query->where('is_validated_client', false)
                      ->whereHas('bookingDetail', function ($b) {
                          $b->where('catatan_fotografer', 'like', 'Klien meminta revisi:%');
                      });
            } elseif ($filterStatus === 'completed') {
                $query->where('is_validated_client', true);
            } elseif ($filterStatus === 'unreviewed') {
                $query->doesntHave('testimonial');
            } elseif ($filterStatus === 'reviewed') {
                $query->has('testimonial');
            }
        }

        // Server-side Search Filter
        if ($searchQuery !== '') {
            $query->where(function ($q) use ($searchQuery) {
                $q->whereHas('photographer', function ($p) use ($searchQuery) {
                    $p->where('nama', 'like', "%{$searchQuery}%");
                })
                ->orWhereHas('bookingDetail.service', function ($s) use ($searchQuery) {
                    $s->where('nama_layanan', 'like', "%{$searchQuery}%");
                })
                ->orWhereHas('bookingDetail', function ($b) use ($searchQuery) {
                    $b->where('lokasi', 'like', "%{$searchQuery}%")
                      ->orWhere('catatan_fotografer', 'like', "%{$searchQuery}%");
                });
            });
        }

        $contracts = $query->latest()
            ->paginate((int) ($request->query('per_page') && in_array((int)$request->query('per_page'), [10, 20, 50, 100]) ? $request->query('per_page') : 10))
            ->withQueryString();

        return view('client.galleries.index', compact('contracts', 'clientProfile', 'stats', 'filterStatus', 'searchQuery'));

    }



    /**

     * Batalkan Reservasi oleh Klien dengan Alasan Pembatalan.

     */

    public function cancelBooking(Request $request, $id)

    {

        $request->validate([

            'alasan' => 'required|string|max:1000',

        ]);



        $clientProfile = RoleClient::where('id_user', auth()->id())->firstOrFail();

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id, $clientProfile) {
            $contract = Contract::with(['photographer.user', 'bookingDetail', 'payments'])
                ->where('id_client', $clientProfile->id)
                ->where('id', $id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($contract->status_contract, ['completed', 'cancelled'])) {
                return ['error' => 'Pesanan yang sudah selesai atau sudah dibatalkan tidak dapat diubah.'];
            }

            // Cek apakah pembayaran sudah dilakukan (escrow aktif)
            $payment = $contract->payments->where('payment_status', 'completed')->first();
            $isPaid = $payment !== null || in_array($contract->status_payout, ['holding', 'ready']);

            // Validasi Kebijakan Pembatalan untuk pesanan terkonfirmasi/lunas: Maksimal 24 jam sebelum jadwal sesi foto
            if ($isPaid && $contract->bookingDetail && $contract->bookingDetail->booking_date) {
                $tz = \App\Services\BookingScheduleService::getTimezone();
                $nowTz = \Carbon\Carbon::now($tz);
                $timeStr = $contract->bookingDetail->jam_mulai ?? $contract->bookingDetail->booking_time ?? '00:00:00';
                $sessionTime = null;
                try {
                    $sessionTime = \Carbon\Carbon::parse($contract->bookingDetail->booking_date . ' ' . $timeStr, $tz);
                } catch (\Exception $e) {}

                if ($sessionTime && ($sessionTime->lte($nowTz) || $nowTz->diffInHours($sessionTime, false) < 24)) {
                    return ['error' => 'Pembatalan mandiri hanya dapat diajukan maksimal 24 jam sebelum jadwal sesi pemotretan. Silakan hubungi fotografer atau admin untuk bantuan lebih lanjut.'];
                }
            }

            // Update Contract status
            $contractUpdates = ['status_contract' => 'cancelled'];
            if ($isPaid) {
                $contractUpdates['status_payout'] = 'holding';
                $contractUpdates['payout_notes'] = 'Dibatalkan oleh Klien (Menunggu refund Admin): ' . $request->alasan;
            } else {
                $contractUpdates['status_payout'] = null;
                $contractUpdates['expired_at'] = now();
                $contract->payments()->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
            }
            $contract->update($contractUpdates);

            // Update Booking detail
            if ($contract->bookingDetail) {
                $contract->bookingDetail->update(['status_booking' => 'cancelled']);
            }

            // Hitung nominal riil yang sudah dibayarkan klien untuk pencatatan refund
            $actualPaid = (float) $contract->payments->where('payment_status', 'completed')->sum('payment_amount');
            $refundAmount = $actualPaid > 0 ? $actualPaid : ($contract->payment_type === 'dp' && $contract->jumlah_dp > 0 ? (float) $contract->jumlah_dp : (float) $contract->jumlah);

            // Simpan ke tabel contract_cancellations
            \App\Models\ContractCancellation::create([
                'id_contract' => $contract->id,
                'alasan' => $request->alasan,
                'dibatalkan_oleh' => 'client',
                'refund_amount' => $isPaid ? $refundAmount : 0,
            ]);

            return [
                'contract' => $contract,
                'isPaid' => $isPaid,
                'refundAmount' => $refundAmount,
            ];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contract = $txResult['contract'];
        $isPaid = $txResult['isPaid'];
        $refundAmount = $txResult['refundAmount'];



        $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);



        // Notifikasi ke Fotografer

        if ($contract->photographer && $contract->photographer->id_user) {

            \App\Models\Notification::send(

                $contract->photographer->id_user,

                'Reservasi Dibatalkan oleh Klien',

                "Klien {$clientProfile->nama} telah membatalkan reservasi sesi {$code}. Alasan: {$request->alasan}",

                'booking_cancelled',

                url('/photographer/bookings')

            );

        }



        // Notifikasi ke Klien
        \App\Models\Notification::send(
            auth()->id(),
            'Pembatalan Reservasi Berhasil',
            "Pengajuan pembatalan untuk pesanan {$code} telah diproses." . ($isPaid ? " Pengembalian dana (refund) sebesar Rp " . number_format($refundAmount, 0, ',', '.') . " sedang ditinjau oleh Admin." : ""),
            'booking_cancelled',
            url('/client/bookings')
        );

        // Notifikasi ke Admin jika pesanan yang dibatalkan membutuhkan peninjauan refund
        if ($isPaid) {
            $admins = \App\Models\User::whereIn('role', ['super_admin', 'admin'])->get();
            $formattedRefund = 'Rp ' . number_format($refundAmount, 0, ',', '.');
            foreach ($admins as $adm) {
                \App\Models\Notification::send(
                    $adm->id,
                    'Pengajuan Refund Pembatalan Sesi',
                    "Klien {$clientProfile->nama} membatalkan pesanan lunas {$code}. Menunggu peninjauan refund sebesar {$formattedRefund}.",
                    'refund_request',
                    route('admin.transactions', ['search' => $code])
                );
            }
        }

        // Record Activity Log
        \App\Models\ActivityLog::record(
            'booking_cancelled',
            "Klien {$clientProfile->nama} membatalkan reservasi sesi {$code}. Alasan: {$request->alasan}",
            $contract,
            ['alasan' => $request->alasan, 'refund_amount' => $isPaid ? $refundAmount : 0]
        );



        return redirect()->back()->with('success', 'Reservasi sesi foto berhasil dibatalkan.');

    }



    /**

     * Konfirmasi Terima Hasil Foto & Selesaikan Pesanan oleh Klien.

     */

    public function confirmGallery(Request $request, $id)

    {

        $clientProfile = RoleClient::where('id_user', auth()->id())->firstOrFail();

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clientProfile) {
            $contract = Contract::with(['photographer.user', 'bookingDetail', 'payments'])
                ->where('id_client', $clientProfile->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($contract->status_contract === 'cancelled') {
                return ['redirect' => 'back', 'type' => 'error', 'message' => 'Pesanan sesi foto yang telah dibatalkan tidak dapat dikonfirmasi.'];
            }

            if ($contract->status_contract === 'completed' && $contract->is_validated_client) {
                return ['redirect' => 'back', 'type' => 'info', 'message' => 'Pesanan sesi foto ini sudah dikonfirmasi selesai sebelumnya.'];
            }

            if (!$contract->bookingDetail || empty($contract->bookingDetail->hasil_foto_url)) {
                return ['redirect' => 'back', 'type' => 'error', 'message' => 'Fotografer belum mengunggah galeri hasil foto.'];
            }

            // Validasi Pelunasan: Jika tipe DP, pelunasan 70% wajib lunas sebelum konfirmasi selesai
            if ($contract->payment_type === 'dp') {
                $fullPayment = $contract->payments->where('contract_payment_type', 'full')->first();
                $isFullPaid = $fullPayment && $fullPayment->payment_status === 'completed';
                if (!$isFullPaid) {
                    return [
                        'redirect' => 'invoice',
                        'contract_id' => $contract->id,
                        'type' => 'warning',
                        'message' => 'Silakan selesaikan pelunasan sisa pembayaran terlebih dahulu sebelum mengonfirmasi hasil foto.',
                    ];
                }
            } else {
                $hasPaid = $contract->payments->where('payment_status', 'completed')->isNotEmpty();
                if (!$hasPaid) {
                    return [
                        'redirect' => 'invoice',
                        'contract_id' => $contract->id,
                        'type' => 'error',
                        'message' => 'Pembayaran untuk pesanan ini belum diselesaikan.',
                    ];
                }
            }

            $contract->update([
                'is_validated_client' => true,
                'status_contract' => 'completed',
                'status_payout' => 'ready',
            ]);

            if ($contract->bookingDetail) {
                $contract->bookingDetail->update(['status_booking' => 'completed']);
            }

            return ['ok' => true, 'contract' => $contract];
        });

        if (empty($txResult['ok'])) {
            if (($txResult['redirect'] ?? '') === 'invoice') {
                return redirect()->route('booking.invoice', $txResult['contract_id'])
                    ->with($txResult['type'], $txResult['message']);
            }
            return redirect()->back()->with($txResult['type'], $txResult['message']);
        }

        $contract = $txResult['contract'];



        $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);



        // Notifikasi ke Fotografer

        if ($contract->photographer && $contract->photographer->id_user) {

            \App\Models\Notification::send(

                $contract->photographer->id_user,

                'Hasil Foto Dikonfirmasi Klien',

                "Klien {$clientProfile->nama} telah memeriksa dan mengonfirmasi penerimaan hasil foto sesi {$code}. Dana hasil pemotretan Anda kini siap dicairkan.",

                'gallery_confirmed',

                url('/photographer/reports')

            );

        }



        // Record Activity Log

        \App\Models\ActivityLog::record(

            'gallery_accepted_by_client',

            "Klien {$clientProfile->nama} menerima & menyelesaikan pesanan sesi {$code}",

            $contract

        );



        return redirect()->back()->with('success', 'Terima kasih! Pesanan sesi pemotretan telah selesai dikonfirmasi. Silakan berikan ulasan dan rating untuk fotografer.')

            ->with('open_review_modal', true)

            ->with('review_contract_id', $contract->id);

    }



    /**

     * Ajukan Permintaan Revisi Hasil Foto oleh Klien.

     */

    public function requestRevision(Request $request, $id)

    {

        $request->validate([

            'catatan_revisi' => 'required|string|max:1000',

        ], [

            'catatan_revisi.required' => 'Wajib mengisi rincian permintaan revisi yang diinginkan.',

        ]);



        $clientProfile = RoleClient::where('id_user', auth()->id())->firstOrFail();

        $contract = Contract::with(['photographer.user', 'bookingDetail'])

            ->where('id_client', $clientProfile->id)

            ->findOrFail($id);

        if (empty($contract->bookingDetail?->hasil_foto_url)) {
            return redirect()->back()->with('error', 'Revisi hanya dapat diajukan setelah fotografer mengunggah hasil foto.');
        }

        if ($contract->status_contract === 'completed' && $contract->is_validated_client) {
            return redirect()->back()->with('error', 'Sesi foto yang telah dikonfirmasi selesai tidak dapat diajukan revisi.');
        }

        if ($contract->status_contract === 'cancelled') {
            return redirect()->back()->with('error', 'Sesi foto yang telah dibatalkan tidak dapat diajukan revisi.');
        }

        $contract->update([
            'status_contract' => 'active',
            'is_validated_client' => false,
            'status_payout' => 'holding',
            'payout_notes' => 'Permintaan revisi diajukan Klien: ' . $request->catatan_revisi,
        ]);

        if ($contract->bookingDetail) {
            $contract->bookingDetail->update([
                'status_booking' => 'confirmed',
                'catatan_fotografer' => 'Klien meminta revisi: ' . $request->catatan_revisi
            ]);
        }



        $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);



        // Notifikasi ke Fotografer

        if ($contract->photographer && $contract->photographer->id_user) {

            \App\Models\Notification::send(

                $contract->photographer->id_user,

                'Permintaan Revisi Hasil Foto',

                "Klien {$clientProfile->nama} mengajukan permintaan revisi untuk sesi {$code}. Catatan: {$request->catatan_revisi}",

                'revision_requested',

                url('/photographer/bookings')

            );

        }



        // Record Activity Log

        \App\Models\ActivityLog::record(

            'revision_requested_by_client',

            "Klien {$clientProfile->nama} meminta revisi untuk sesi {$code}: {$request->catatan_revisi}",

            $contract,

            ['catatan_revisi' => $request->catatan_revisi]

        );



        return redirect()->back()->with('success', 'Permintaan revisi berhasil dikirimkan ke fotografer mitra.');

    }



    /**

     * Ajukan Permintaan Jadwal Ulang Sesi Foto oleh Klien.

     */

    public function requestReschedule(Request $request, $id)

    {

        $request->validate([

            'reschedule_date' => 'required|date|after_or_equal:today',

            'reschedule_time' => 'required',

            'reschedule_reason' => 'required|string|max:1000',

        ], [

            'reschedule_date.required' => 'Tanggal jadwal baru wajib diisi.',

            'reschedule_date.after_or_equal' => 'Tanggal jadwal baru minimal hari ini.',

            'reschedule_time.required' => 'Jam mulai baru wajib dipilih.',

            'reschedule_reason.required' => 'Alasan perubahan jadwal wajib diisi.',

        ]);



        $clientProfile = RoleClient::where('id_user', auth()->id())->firstOrFail();

        $contract = Contract::with(['photographer.user', 'bookingDetail'])

            ->where('id_client', $clientProfile->id)

            ->findOrFail($id);



        if (in_array($contract->status_contract, ['completed', 'cancelled'])) {

            return redirect()->back()->with('error', 'Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah jadwalnya.');

        }



        $newDate = $request->input('reschedule_date');

        $newTime = substr($request->input('reschedule_time'), 0, 5);

        $rescheduleCheck = BookingScheduleService::validateReschedule($contract, $newDate, $newTime);
        if ($rescheduleCheck['error'] !== null) {
            return redirect()->back()->with('error', $rescheduleCheck['error']);
        }

        $contract->bookingDetail->update([

            'reschedule_by' => 'client',

            'reschedule_date' => $newDate,

            'reschedule_time' => $newTime,

            'reschedule_reason' => $request->input('reschedule_reason'),

            'reschedule_status' => 'pending',

        ]);



        $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);



        $tzLabel = \App\Services\BookingScheduleService::getTimezoneLabel();

        // Notifikasi ke Fotografer

        if ($contract->photographer && $contract->photographer->id_user) {

            $formattedDate = \Carbon\Carbon::parse($newDate)->translatedFormat('d M Y');

            \App\Models\Notification::send(

                $contract->photographer->id_user,

                'Pengajuan Jadwal Ulang Sesi',

                "Klien {$clientProfile->nama} mengajukan perubahan jadwal sesi {$code} ke tanggal {$formattedDate} jam {$newTime} {$tzLabel}. Alasan: {$request->reschedule_reason}",

                'booking_reschedule',

                url('/photographer/bookings')

            );

        }



        \App\Models\ActivityLog::record(

            'reschedule_requested_by_client',

            "Klien {$clientProfile->nama} mengajukan jadwal ulang sesi {$code} ke {$newDate} jam {$newTime} {$tzLabel}. Alasan: {$request->reschedule_reason}",

            $contract,

            ['reschedule_date' => $newDate, 'reschedule_time' => $newTime, 'reason' => $request->reschedule_reason]

        );



        return redirect()->back()->with('success', 'Pengajuan jadwal ulang berhasil dikirimkan ke fotografer mitra. Menunggu konfirmasi persetujuan.');

    }



    /**

     * Tanggapi Pengajuan Jadwal Ulang dari Fotografer oleh Klien.

     */

    public function respondReschedule(Request $request, $id)

    {

        $request->validate([

            'action' => 'required|in:accept,reject',

        ]);



        $clientProfile = RoleClient::where('id_user', auth()->id())->firstOrFail();

        $code = 'KTRK-' . str_pad($id, 5, '0', STR_PAD_LEFT);
        $action = $request->input('action');

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($id, $clientProfile, $action) {
            $contract = Contract::with(['photographer.user', 'bookingDetail'])
                ->where('id_client', $clientProfile->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($contract->id_photographer) {
                \App\Models\RolePhotographer::where('id', $contract->id_photographer)->lockForUpdate()->first();
            }

            $booking = $contract->bookingDetail;
            if (!$booking || $booking->reschedule_status !== 'pending' || $booking->reschedule_by !== 'photographer') {
                return ['redirect' => 'back', 'type' => 'error', 'message' => 'Tidak ada pengajuan jadwal ulang yang perlu ditanggapi.'];
            }

            if ($action === 'accept') {
                $newDate = $booking->reschedule_date;
                $newTime = substr((string) $booking->reschedule_time, 0, 5);

                $rescheduleCheck = BookingScheduleService::validateReschedule($contract, $newDate, $newTime);
                if ($rescheduleCheck['error'] !== null) {
                    return ['redirect' => 'back', 'type' => 'error', 'message' => $rescheduleCheck['error']];
                }

                $booking->update([
                    'booking_date' => $newDate,
                    'booking_end_date' => $rescheduleCheck['new_end_date'],
                    'jam_mulai' => $rescheduleCheck['new_start_time'],
                    'jam_selesai' => $rescheduleCheck['new_end_time'],
                    'reschedule_status' => 'accepted',
                ]);

                $contract->refresh();

                if (in_array($contract->status_contract, ['pending_payment', 'draft', 'approved'])) {
                    $contract->update([
                        'expired_at' => $contract->calculatePaymentDeadline(),
                    ]);
                }

                return ['ok' => true, 'action' => 'accept', 'contract' => $contract, 'newDate' => $newDate, 'newTime' => $newTime];
            }

            $booking->update([
                'reschedule_status' => 'rejected',
            ]);

            return ['ok' => true, 'action' => 'reject', 'contract' => $contract];
        });

        if (empty($txResult['ok'])) {
            return redirect()->back()->with($txResult['type'], $txResult['message']);
        }

        $contract = $txResult['contract'];

        if ($txResult['action'] === 'accept') {
            $newDate = $txResult['newDate'];
            $newTime = $txResult['newTime'];
            $tzLabel = \App\Services\BookingScheduleService::getTimezoneLabel();

            if ($contract->photographer && $contract->photographer->id_user) {
                $formattedDate = \Carbon\Carbon::parse($newDate)->translatedFormat('d M Y');
                \App\Models\Notification::send(
                    $contract->photographer->id_user,
                    'Jadwal Ulang Disetujui Klien',
                    "Klien {$clientProfile->nama} menyetujui pengajuan jadwal baru sesi {$code} pada tanggal {$formattedDate} jam {$newTime} {$tzLabel}.",
                    'booking_reschedule_accepted',
                    url('/photographer/bookings')
                );
            }

            \App\Models\ActivityLog::record(
                'reschedule_accepted_by_client',
                "Klien {$clientProfile->nama} menyetujui perubahan jadwal sesi {$code} menjadi {$newDate} jam {$newTime} {$tzLabel}",
                $contract
            );

            return redirect()->back()->with('success', 'Jadwal baru berhasil disetujui! Jadwal pemotretan telah diperbaharui.');
        }

        app(\App\Services\BookingExpirationService::class)->checkAndExpireSingle($contract);

        if ($contract->photographer && $contract->photographer->id_user) {
            \App\Models\Notification::send(
                $contract->photographer->id_user,
                'Pengajuan Jadwal Ulang Ditolak Klien',
                "Klien {$clientProfile->nama} tidak dapat menyetujui perubahan jadwal untuk sesi {$code}. Jadwal sesi foto tetap mengacu pada tanggal sebelumnya.",
                'booking_reschedule_rejected',
                url('/photographer/bookings')
            );
        }

        \App\Models\ActivityLog::record(
            'reschedule_rejected_by_client',
            "Klien {$clientProfile->nama} menolak perubahan jadwal sesi {$code}",
            $contract
        );

        return redirect()->back()->with('info', 'Pengajuan jadwal ulang telah ditolak. Jadwal sesi foto tetap mengacu pada tanggal awal.');

    }

}