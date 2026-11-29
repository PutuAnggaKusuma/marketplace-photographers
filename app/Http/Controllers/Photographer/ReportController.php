<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\RolePhotographer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Tampilkan Halaman Laporan Keuangan & Statistik Studio.
     */
        public function index(Request $request)
    {
        $user = Auth::user();
        $photographer = RolePhotographer::firstOrCreate(
            ['id_user' => $user->id],
            ['nama' => $user->nama]
        );

        $statusFilter = $request->query('status', 'all');
        $sort = $request->query('sort', 'latest');
        $selectedYear = $request->query('year', date('Y'));

        $query = Contract::where('id_photographer', $photographer->id)
            ->with(['client.user', 'bookingDetail.service', 'payments']);

        if ($statusFilter === 'paid') {
            $query->where('status_payout', 'paid');
        } elseif ($statusFilter === 'holding') {
            $query->whereIn('status_payout', ['holding', 'ready'])->where('status_contract', '!=', 'cancelled');
        } else {
            $query->where(function ($q) {
                $q->whereIn('status_contract', ['active', 'completed'])
                  ->orWhere(function ($sub) {
                      $sub->whereIn('status_payout', ['holding', 'ready', 'paid'])
                          ->where('status_contract', '!=', 'cancelled');
                  });
            });
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($sort === 'highest') {
            $query->orderBy('jumlah', 'desc');
        } elseif ($sort === 'lowest') {
            $query->orderBy('jumlah', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) $perPage = 10;
        $contracts = $query->paginate($perPage)->withQueryString();

        // 4 Summary Metrics
        $allContracts = Contract::where('id_photographer', $photographer->id)->with('payments')->get();
        $settledContracts = $allContracts->where('status_contract', '!=', 'cancelled')->filter(fn($c) => 
            $c->payments->where('payment_status', 'completed')->isNotEmpty() || 
            (in_array($c->status_contract, ['active', 'completed']) && $c->status_payout !== null)
        );

        $totalNetIncome = $allContracts->where('status_payout', 'paid')->sum(fn($c) => $c->net_payout_amount);
        $totalEscrowPending = $allContracts->whereIn('status_payout', ['holding', 'ready'])
            ->where('status_contract', '!=', 'cancelled')
            ->filter(fn($c) => $c->payments->where('payment_status', 'completed')->isNotEmpty())
            ->sum(fn($c) => $c->actual_escrow_holding);
        $completedCount = $allContracts->where('status_contract', 'completed')->count();
        $paidCount = $allContracts->where('status_payout', 'paid')->count();
        $avgRevenuePerSession = $paidCount > 0 ? ($totalNetIncome / $paidCount) : 0;
        $totalMarketplaceFee = $settledContracts->sum(function ($c) {
            $paid = $c->actual_paid_amount > 0 ? (float) $c->actual_paid_amount : (float) $c->jumlah;
            if ($c->payment_type === 'dp' && $paid < (float) $c->jumlah) {
                return $paid * 0.10;
            }
            return (float) ($c->fee_marketplace > 0 ? $c->fee_marketplace : ($paid * 0.10));
        });

        // Monthly Revenue Calculation for Chart (Current Year)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyRevenue = array_fill(1, 12, 0);
        $monthlyBookings = array_fill(1, 12, 0);

        foreach ($settledContracts as $c) {
            if ($c->created_at && $c->created_at->format('Y') == $selectedYear) {
                $m = (int) $c->created_at->format('n');
                $monthlyRevenue[$m] += $c->actual_escrow_holding;
                $monthlyBookings[$m] += 1;
            }
        }

        $maxMonthlyRevenue = max(array_values($monthlyRevenue)) ?: 1;

        return view('photographer.reports.index', compact(
            'photographer',
            'contracts',
            'allContracts',
            'statusFilter',
            'sort',
            'selectedYear',
            'totalNetIncome',
            'totalEscrowPending',
            'completedCount',
            'avgRevenuePerSession',
            'totalMarketplaceFee',
            'months',
            'monthlyRevenue',
            'monthlyBookings',
            'maxMonthlyRevenue'
        ));
    }

    public function export(Request $request)
    {
        $user = Auth::user();
        $photographer = RolePhotographer::firstOrCreate(
            ['id_user' => $user->id],
            ['nama' => $user->nama]
        );

        $selectedYear = (int) $request->query('year', date('Y'));

        $contracts = Contract::where('id_photographer', $photographer->id)
            ->whereNotIn('status_contract', ['cancelled'])
            ->whereYear('created_at', $selectedYear)
            ->with(['client.user', 'bookingDetail.service', 'payments'])
            ->orderBy('created_at', 'desc')
            ->get();

        $settledContracts = $contracts->filter(fn($c) => 
            $c->payments->where('payment_status', 'completed')->isNotEmpty() || 
            (in_array($c->status_contract, ['active', 'completed']) && $c->status_payout !== null)
        );

        $totalNetIncome = $contracts->where('status_payout', 'paid')->sum(fn($c) => $c->net_payout_amount);
        $totalEscrowPending = $contracts->whereIn('status_payout', ['holding', 'ready'])
            ->filter(fn($c) => $c->payments->where('payment_status', 'completed')->isNotEmpty())
            ->sum(fn($c) => $c->actual_escrow_holding);
        $totalMarketplaceFee = $settledContracts->sum(function ($c) {
            $paid = $c->actual_paid_amount > 0 ? (float) $c->actual_paid_amount : (float) $c->jumlah;
            if ($c->payment_type === 'dp' && $paid < (float) $c->jumlah) {
                return $paid * 0.10;
            }
            return (float) ($c->fee_marketplace > 0 ? $c->fee_marketplace : ($paid * 0.10));
        });
        $totalGrossVolume = $settledContracts->sum(fn($c) => $c->actual_paid_amount > 0 ? $c->actual_paid_amount : $c->jumlah);

        return view('photographer.reports.export', compact(
            'photographer',
            'contracts',
            'selectedYear',
            'totalGrossVolume',
            'totalNetIncome',
            'totalEscrowPending',
            'totalMarketplaceFee'
        ));
    }

    /**
     * Ajukan Pencairan Dana Payout (90%) ke Rekening Fotografer.
     */
    public function requestPayout(Request $request, $id)
    {
        $user = Auth::user();
        $photographer = RolePhotographer::firstOrCreate(
            ['id_user' => $user->id],
            ['nama' => $user->nama]
        );

        if (empty($photographer->nama_bank) || empty($photographer->nomor_rekening) || empty($photographer->atas_nama_rekening)) {
            return redirect()->route('photographer.profile')
                ->with('warning', 'Silakan lengkapi informasi Rekening Bank (Nama Bank, Nomor Rekening, Atas Nama) di profil Anda sebelum mengajukan pencairan payout.');
        }

        $txResult = DB::transaction(function () use ($id, $photographer) {
            $contract = Contract::where('id_photographer', $photographer->id)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($contract->status_payout !== 'ready') {
                return ['type' => 'error', 'message' => 'Status pesanan belum siap dicairkan atau dana telah diproses sebelumnya.'];
            }

            if ($contract->payout_requested_at !== null) {
                return ['type' => 'info', 'message' => 'Pencairan dana untuk pesanan ini sudah diajukan dan sedang menunggu verifikasi Admin.'];
            }

            $feeRate = 0.10;
            $feeMarketplace = $contract->jumlah * $feeRate;
            $netPayout = $contract->jumlah - $feeMarketplace;

            $contract->update([
                'payout_requested_at' => now(),
                'fee_marketplace' => $feeMarketplace,
                'payout_amount' => $netPayout,
                'payout_notes' => "Diajukan oleh Fotografer pada " . now()->format('d M Y, H:i') . " " . \App\Services\BookingScheduleService::getTimezoneLabel() . " ke {$photographer->nama_bank} ({$photographer->nomor_rekening}) a.n {$photographer->atas_nama_rekening}.",
            ]);

            return [
                'ok' => true,
                'contract' => $contract,
                'netPayout' => $netPayout,
            ];
        });

        if (empty($txResult['ok'])) {
            return redirect()->back()->with($txResult['type'], $txResult['message']);
        }

        $contract = $txResult['contract'];
        $netPayout = $txResult['netPayout'];
        $formattedAmount = 'Rp ' . number_format($netPayout, 0, ',', '.');
        $contractCode = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);

        // Notifikasi ke seluruh Admin & Super Admin
        $admins = \App\Models\User::whereIn('role', ['super_admin', 'admin'])->get();
        foreach ($admins as $adm) {
            \App\Models\Notification::send(
                $adm->id,
                'Pengajuan Pencairan Payout Baru',
                "Fotografer {$photographer->nama} mengajukan pencairan payout sebesar {$formattedAmount} untuk sesi {$contractCode}.",
                'payout_request',
                route('admin.transactions', ['search' => $contractCode])
            );
        }

        // Catat ke Activity Log
        \App\Models\ActivityLog::record(
            'payout_requested',
            "Fotografer {$photographer->nama} mengajukan pencairan dana payout sebesar {$formattedAmount} untuk sesi {$contractCode}",
            $contract,
            [
                'payout_amount' => $netPayout,
                'bank_name' => $photographer->nama_bank,
                'bank_account' => $photographer->nomor_rekening,
                'bank_holder' => $photographer->atas_nama_rekening,
            ]
        );

        return redirect()->back()->with('success', "Permintaan pencairan payout sebesar {$formattedAmount} berhasil diajukan ke Admin.");
    }
}