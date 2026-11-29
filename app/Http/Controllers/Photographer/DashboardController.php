<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Contract;
use App\Models\ContractBooking;
use App\Models\Notification;
use App\Models\PhotographerAvailability;
use App\Models\PhotographerPortfolio;
use App\Models\PhotographerService;
use App\Models\RolePhotographer;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\BookingScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravolt\Indonesia\Models\Province;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $photographer = RolePhotographer::firstOrCreate(
            ['id_user' => $user->id],
            ['nama' => $user->nama]
        );
        $photographerId = $photographer->id;

        // 1. Actionable Operational Queues (100% Dynamic from Database)
        // Queue 1: Order Booking Baru Perlu Dikonfirmasi
        $pendingBookingsCount = Contract::where('id_photographer', $photographerId)
            ->where('status_contract', '!=', 'cancelled')
            ->whereHas('bookingDetail', function ($q) {
                $q->where('status_booking', 'pending');
            })
            ->count();

        // Queue 2: Galeri Hasil Foto Perlu Diunggah (Sesi Aktif yang jadwalnya sudah tiba dan foto belum diunggah)
        $today = date('Y-m-d');
        $needGalleryUploadCount = Contract::where('id_photographer', $photographerId)
            ->where('status_contract', 'active')
            ->whereHas('bookingDetail', function ($q) use ($today) {
                $q->whereDate('booking_date', '<=', $today)
                  ->where(function ($sub) {
                      $sub->whereNull('hasil_foto_url')
                          ->orWhere('hasil_foto_url', '');
                  });
            })
            ->count();

        // Queue 3: Payout Siap Dicairkan (Ready)
        $readyPayoutCount = Contract::where('id_photographer', $photographerId)
            ->where('status_payout', 'ready')
            ->count();

        // 2. 4 Core Financial & System Metric Cards (100% Dynamic from Database)
        // Card 1: Total Omzet Bersih Fotografer (90% Payout yang telah dicairkan)
        $totalNetRevenue = Contract::where('id_photographer', $photographerId)
            ->where('status_payout', 'paid')
            ->get()
            ->sum(fn($c) => $c->net_payout_amount);

        // Card 2: Total Order Booking Masuk & Selesai (Tervalidasi Klien)
        $totalBookingsCount = Contract::where('id_photographer', $photographerId)->count();
        $completedBookingsCount = Contract::where('id_photographer', $photographerId)
            ->where('status_contract', 'completed')
            ->where('is_validated_client', true)
            ->count();

        // Card 3: Rating & Kepuasan Klien (Hanya Ulasan Klien Aktif / Tidak Disembunyikan)
        $testimonials = Testimonial::where('id_photographer', $photographerId)
            ->where('is_hidden', false)
            ->get();
        $totalReviews = $testimonials->count();
        $avgRating = $totalReviews > 0 ? round($testimonials->avg('rating'), 1) : 0;

        // Metrik Kecepatan Respon terhadap Klien (Chat + Ketepatan Konfirmasi Booking)
        $responseStats = $photographer->getClientResponseStats();

        // Card 4: Katalog & Portofolio Aktif
        $totalServices = PhotographerService::where('id_photographer', $photographerId)->count();
        $totalPortfolios = PhotographerPortfolio::where('id_photographer', $photographerId)->count();

        // 3. Monthly Net Revenue Chart (12 Months - 100% Dynamic Real Data)
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlyRevenue = array_fill(0, 12, 0);
        $settledContracts = Contract::where('id_photographer', $photographerId)
            ->where('status_contract', '!=', 'cancelled')
            ->with('payments')
            ->get()
            ->filter(fn($c) => 
                $c->payments->where('payment_status', 'completed')->isNotEmpty() || 
                (in_array($c->status_contract, ['active', 'completed']) && $c->status_payout !== null)
            );

        foreach ($settledContracts as $c) {
            if ($c->created_at && $c->created_at->format('Y') == date('Y')) {
                $mIdx = (int) $c->created_at->format('n') - 1;
                $net = $c->actual_escrow_holding;
                $monthlyRevenue[$mIdx] += ($net / 1000000); // dalam juta rupiah
            }
        }

        $totalYearRevenue = array_sum($monthlyRevenue);
        $avgMonthlyRevenue = round($totalYearRevenue / 12, 1);
        $maxMonthlyRevenue = round(max($monthlyRevenue), 1);
        $totalAccumulatedRevenue = round($totalYearRevenue, 1);

        // 4. Distribution of Services Share / Demand (100% Dynamic from actual booking count per service)
        $services = PhotographerService::where('id_photographer', $photographerId)->get();
        $serviceStats = [];
        $palette = ['bg-amber-400', 'bg-blue-500', 'bg-emerald-500', 'bg-purple-500', 'bg-rose-500'];
        
        $totalBookingsForShare = 0;
        $srvBookingCounts = [];
        foreach ($services as $srv) {
            $cnt = ContractBooking::where('id_service', $srv->id)
                ->whereHas('contract', fn($q) => $q->where('status_contract', '!=', 'cancelled'))
                ->count();
            $srvBookingCounts[$srv->id] = $cnt;
            $totalBookingsForShare += $cnt;
        }

        foreach ($services as $srv) {
            $cnt = $srvBookingCounts[$srv->id] ?? 0;
            // Jika belum ada booking, share murni 0% (Rule #94 & #104: Zero Fake Fallback)
            $share = $totalBookingsForShare > 0 ? round(($cnt / $totalBookingsForShare) * 100) : 0;
            $serviceStats[] = [
                'name' => $srv->nama_layanan,
                'price' => $srv->tarif_harga,
                'share' => $share,
                'count' => $cnt,
            ];
        }

        // Urutkan paket berdasarkan jumlah pesanan terbanyak
        usort($serviceStats, fn($a, $b) => $b['count'] <=> $a['count']);
        foreach ($serviceStats as $idx => &$srvStat) {
            $srvStat['color'] = $palette[$idx % count($palette)];
        }
        unset($srvStat);

        // 5. Recent Booking Contracts (100% Dynamic)
        $recentBookings = Contract::where('id_photographer', $photographerId)
            ->with(['client.user', 'bookingDetail.service', 'payments', 'cancellation'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        // 6. Upcoming Schedules Timeline (100% Dynamic)
        $upcomingSchedules = ContractBooking::whereHas('contract', function ($q) use ($photographerId) {
                $q->where('id_photographer', $photographerId);
            })
            ->with(['contract.client', 'service'])
            ->where('booking_date', '>=', date('Y-m-d'))
            ->orderBy('booking_date', 'asc')
            ->take(4)
            ->get();

        $manualBlockedDays = PhotographerAvailability::where('id_photographer', $photographerId)
            ->where('tanggal', '>=', date('Y-m-d'))
            ->orderBy('tanggal', 'asc')
            ->take(3)
            ->get();

        // Pengingat Sesi Pintar H-1 & Hari-H untuk Fotografer
        $urgentSession = ContractBooking::whereHas('contract', function ($q) use ($photographerId) {
                $q->where('id_photographer', $photographerId)
                  ->whereNotIn('status_contract', ['cancelled', 'completed']);
            })
            ->upcomingUrgent()
            ->with(['contract.client.user', 'service'])
            ->first();

        if ($urgentSession && auth()->check()) {
            BookingScheduleService::dispatchUrgentSessionNotification($urgentSession, auth()->user(), 'photographer');
        }

        // Data pendukung Onboarding Wizard & Checklist Etalase Tahap 2
        $onboardingCategories = Category::all();
        $onboardingProvinces = Province::orderBy('name', 'asc')->get();
        $storefrontChecklist = $photographer->getStorefrontChecklist();

        return view('photographer.dashboard', compact(
            'photographer',
            'storefrontChecklist',
            'onboardingCategories',
            'onboardingProvinces',
            'urgentSession',
            'pendingBookingsCount',
            'needGalleryUploadCount',
            'readyPayoutCount',
            'totalNetRevenue',
            'totalBookingsCount',
            'completedBookingsCount',
            'avgRating',
            'totalReviews',
            'responseStats',
            'totalServices',
            'totalPortfolios',
            'months',
            'monthlyRevenue',
            'avgMonthlyRevenue',
            'maxMonthlyRevenue',
            'totalAccumulatedRevenue',
            'serviceStats',
            'recentBookings',
            'upcomingSchedules',
            'manualBlockedDays'
        ));
    }

    /**
     * Ajukan Review Tayang Etalase ke Admin (Tahap 2).
     */
    public function submitStorefront(Request $request)
    {
        $user = Auth::user();
        $photographer = RolePhotographer::where('id_user', $user->id)->firstOrFail();

        if (!$photographer->isFeatureUnlocked()) {
            return redirect()->back()->with('error', 'Profil fotografer harus lengkap dan diverifikasi Admin terlebih dahulu.');
        }

        if ($photographer->isStorefrontApproved() && $photographer->isStorefrontComplete()) {
            return redirect()->back()->with('info', 'Etalase Anda sudah disetujui dan tayang di katalog publik.');
        }

        $checklist = $photographer->getStorefrontChecklist();
        if (!$checklist['is_ready']) {
            $missingText = implode(', ', $checklist['missing_labels']);
            return redirect()->back()->with('error', "Lengkapi persyaratan etalase terlebih dahulu: {$missingText}.");
        }

        $photographer->update([
            'status_etalase' => 'menunggu',
            'catatan_penolakan_etalase' => null,
            'etalase_diajukan_at' => now(),
        ]);

        ActivityLog::record(
            'photographer_storefront_submitted',
            "Fotografer '{$photographer->nama}' mengajukan review tayang etalase ke Admin.",
            $photographer,
            ['status_etalase' => 'menunggu']
        );

        $admins = User::whereIn('role', ['super_admin', 'admin'])->get();
        foreach ($admins as $admin) {
            Notification::send(
                $admin->id,
                'Pengajuan Review Etalase Fotografer',
                "Fotografer '{$photographer->nama}' telah melengkapi paket layanan, portofolio, dan jadwal serta mengajukan review tayang etalase.",
                'storefront_submitted',
                route('admin.photographers.show', ['id' => $photographer->id, 'tab' => 'storefront'])
            );
        }

        return redirect()->back()->with('success', 'Pengajuan tayang etalase berhasil dikirim ke Admin.');
    }
}