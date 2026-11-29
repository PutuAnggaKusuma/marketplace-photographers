<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\RolePhotographer;
use App\Models\RoleClient;
use App\Models\PhotographerPortfolio;
use App\Models\Contract;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravolt\Indonesia\Models\City;
use Laravolt\Indonesia\Models\Province;

class PhotographerController extends Controller
{
    /**
     * Display Overview Landing Page of Photographers (Hero, Categories Grid, Featured Preview).
     */
    public function index(Request $request)
    {
        // Pure dynamic database categories with photos and descriptions
        $categories = Category::popularOrdered();
        
        // Top 4 fotografer pilihan bulan ini berdasarkan performa sesi & ulasan (dengan fallback rating/ulasan/sesi)
        $featuredPhotographers = RolePhotographer::featuredThisMonth()->with([
            'user', 'province', 'city', 'categories',
            'services' => function ($q) {
                $q->whereNotNull('tarif_harga')
                  ->where('tarif_harga', '>', 0)
                  ->whereNotNull('deskripsi_layanan')
                  ->where('deskripsi_layanan', '!=', '')
                  ->with('details');
            },
            'portfolios.medias', 'portfolios.category',
            'testimonials' => fn($q) => $q->where('is_hidden', false),
        ])
            ->take(4)
            ->get();

        $totalPhotographers = RolePhotographer::published()->count();
        $totalCategories = Category::count();
        $showcasePortfolios = PhotographerPortfolio::with(['medias', 'category', 'photographer.city', 'photographer.user'])
            ->whereHas('photographer', fn($q) => $q->published())
            ->has('medias')
            ->take(4)
            ->get();
        $avgRating = \App\Models\Testimonial::where('is_hidden', false)->count() > 0
            ? number_format(\App\Models\Testimonial::where('is_hidden', false)->avg('rating'), 1)
            : '-';
        $totalCompletedBookings = \App\Models\Contract::where('status_contract', 'completed')
            ->where('is_validated_client', true)
            ->count();

        return view('public.photographers.index', compact(
            'categories',
            'featuredPhotographers',
            'totalPhotographers',
            'totalCategories',
            'showcasePortfolios',
            'avgRating',
            'totalCompletedBookings'
        ));
    }

    /**
     * Display Full Catalog of Photographers with Filters (Location, Category, Price, Search).
     */
    public function katalog(Request $request)
    {
        $categories = Category::popularOrdered();
        $provinces = Province::orderBy('name', 'asc')->get();

        $selectedProvince = $request->input('province');
        $selectedCity = $request->input('city');
        $selectedCategory = $request->input('category');
        $searchKeyword = $request->input('q');
        $locationKeyword = $request->input('location');
        $priceMin = $request->input('price_min');
        $priceMax = $request->input('price_max');
        $ratingMin = $request->input('rating_min');
        $selectedSort = $request->input('sort', 'rekomendasi');

        $sortLabels = [
            'rekomendasi' => 'Rekomendasi',
            'rating' => 'Rating Tertinggi',
            'harga_terendah' => 'Harga Terendah',
            'harga_tertinggi' => 'Harga Tertinggi',
            'terpopuler' => 'Paling Banyak Dipesan',
            'terbaru' => 'Terbaru Bergabung',
        ];

        // Cities list based on selected province or default top cities
        $cities = collect();
        if ($selectedProvince) {
            $cities = City::where('province_code', $selectedProvince)->orderBy('name', 'asc')->get();
        }

        $query = RolePhotographer::published()->with([
            'user', 'province', 'city', 'categories',
            'services' => function ($q) {
                $q->whereNotNull('tarif_harga')
                  ->where('tarif_harga', '>', 0)
                  ->whereNotNull('deskripsi_layanan')
                  ->where('deskripsi_layanan', '!=', '')
                  ->with('details');
            },
            'portfolios.medias', 'portfolios.category',
            'testimonials' => fn($q) => $q->where('is_hidden', false),
        ]);

        // Subqueries for Real Sorting & Minimum Rating Filter (hanya ulasan klien aktif / tidak disembunyikan)
        $query->withAvg(['testimonials as testimonials_avg_rating' => fn($q) => $q->where('is_hidden', false)], 'rating')
              ->withCount(['testimonials as testimonials_count' => fn($q) => $q->where('is_hidden', false)])
              ->withCount(['contracts as contracts_count' => fn($q) => $q->whereIn('status_contract', ['active', 'completed'])])
              ->withCount(['contracts as completed_contracts_count' => fn($q) => $q->where('status_contract', 'completed')->where('is_validated_client', true)])
              ->withMin(['services' => function ($sq) {
                  $sq->whereNotNull('tarif_harga')
                     ->where('tarif_harga', '>', 0)
                     ->whereNotNull('deskripsi_layanan')
                     ->where('deskripsi_layanan', '!=', '');
              }], 'tarif_harga');

        // Strict Location Search from Beranda (Matches ONLY Location, Address, Province, or City)
        if ($locationKeyword) {
            $matchingProvinceCodes = Province::where('name', 'LIKE', '%' . $locationKeyword . '%')->pluck('code');
            $matchingCityCodes = City::where('name', 'LIKE', '%' . $locationKeyword . '%')->pluck('code');

            $query->where(function ($q) use ($locationKeyword, $matchingProvinceCodes, $matchingCityCodes) {
                $q->where('alamat', 'LIKE', '%' . $locationKeyword . '%');

                if ($matchingProvinceCodes->isNotEmpty()) {
                    $q->orWhereIn('province_code', $matchingProvinceCodes);
                }

                if ($matchingCityCodes->isNotEmpty()) {
                    $q->orWhereIn('city_code', $matchingCityCodes);
                }
            });
        }

        // Generic Catalog Keyword Search (Matches Name, Bio, or Address)
        if ($searchKeyword) {
            $query->where(function ($q) use ($searchKeyword) {
                $q->where('nama', 'LIKE', '%' . $searchKeyword . '%')
                  ->orWhere('deskripsi_bio', 'LIKE', '%' . $searchKeyword . '%')
                  ->orWhere('alamat', 'LIKE', '%' . $searchKeyword . '%');
            });
        }

        // Filter by Province
        if ($selectedProvince) {
            $query->where('province_code', $selectedProvince);
        }

        // Filter by City
        if ($selectedCity) {
            $query->where('city_code', $selectedCity);
        }

        // Filter by Category
        if ($selectedCategory) {
            $query->whereHas('categories', function ($q) use ($selectedCategory) {
                if (is_numeric($selectedCategory)) {
                    $q->where('categories.id', $selectedCategory);
                } else {
                    $q->where('categories.slug', $selectedCategory)
                      ->orWhere('categories.nama_kategori', 'LIKE', '%' . $selectedCategory . '%');
                }
            });
        }

        // Filter by Price Range (hanya layanan valid yang tarif > 0 dan deskripsi terisi)
        if ($priceMin || $priceMax) {
            $query->whereHas('services', function ($q) use ($priceMin, $priceMax) {
                $q->whereNotNull('tarif_harga')
                  ->where('tarif_harga', '>', 0)
                  ->whereNotNull('deskripsi_layanan')
                  ->where('deskripsi_layanan', '!=', '');
                if ($priceMin) {
                    $q->where('tarif_harga', '>=', $priceMin);
                }
                if ($priceMax) {
                    $q->where('tarif_harga', '<=', $priceMax);
                }
            });
        }

        // Filter by Minimum Rating
        if ($ratingMin) {
            $query->having('testimonials_avg_rating', '>=', (float) $ratingMin);
        }

        // Apply Sorting Clauses
        switch ($selectedSort) {
            case 'rating':
                $query->orderByRaw('testimonials_avg_rating IS NULL, testimonials_avg_rating DESC')
                      ->orderBy('testimonials_count', 'desc');
                break;
            case 'harga_terendah':
                $query->orderByRaw('services_min_tarif_harga IS NULL, services_min_tarif_harga ASC');
                break;
            case 'harga_tertinggi':
                $query->orderByRaw('services_min_tarif_harga IS NULL, services_min_tarif_harga DESC');
                break;
            case 'terpopuler':
                $query->orderBy('contracts_count', 'desc')
                      ->orderBy('testimonials_count', 'desc');
                break;
            case 'terbaru':
                $query->orderBy('created_at', 'desc');
                break;
            case 'rekomendasi':
            default:
                $query->orderBy('is_verified', 'desc')
                      ->orderByRaw('testimonials_avg_rating IS NULL, testimonials_avg_rating DESC')
                      ->orderBy('created_at', 'desc');
                break;
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 10;
        }

        $photographers = $query->paginate($perPage)->withQueryString();

        $favoritedIds = [];
        if (Auth::check()) {
            $clientProfile = RoleClient::where('id_user', Auth::id())->first();
            if ($clientProfile) {
                $favoritedIds = $clientProfile->favorites()->pluck('id_photographer')->toArray();
            }
        }

        return view('public.photographers.katalog', compact(
            'photographers',
            'categories',
            'provinces',
            'cities',
            'selectedProvince',
            'selectedCity',
            'selectedCategory',
            'searchKeyword',
            'locationKeyword',
            'priceMin',
            'priceMax',
            'ratingMin',
            'selectedSort',
            'sortLabels',
            'favoritedIds'
        ));
    }

    /**
     * Display Detail Page of a Photographer.
     */
    public function show($id)
    {
        $photographer = RolePhotographer::with([
            'user',
            'province',
            'city',
            'categories',
            'services' => function ($q) {
                $q->whereNotNull('tarif_harga')
                  ->where('tarif_harga', '>', 0)
                  ->whereNotNull('deskripsi_layanan')
                  ->where('deskripsi_layanan', '!=', '')
                  ->with('details');
            },
            'portfolios.medias',
            'portfolios.category',
            'availabilities',
            'faqs' => function ($q) {
                $q->where('is_active', true)->orderBy('urutan', 'asc');
            },
            'testimonials' => function ($q) {
                $q->where('is_hidden', false)->with('client.user');
            }
        ])->findOrFail($id);

        if (!$photographer->isPublishedToCatalog() && (!Auth::check() || (Auth::id() !== $photographer->id_user && !in_array(Auth::user()->role, ['admin', 'super_admin'])))) {
            abort(404, 'Etalase fotografer ini belum aktif di katalog publik.');
        }

        $testimonials = $photographer->visibleTestimonials()->with('client.user')->orderBy('created_at', 'desc')->get();
        $totalReviews = $testimonials->count();
        $avgRating = $totalReviews > 0 ? number_format($testimonials->avg('rating'), 1) : '-';
        $completedSessionsCount = $photographer->contracts()
            ->where('status_contract', 'completed')
            ->where('is_validated_client', true)
            ->count();

        $starCounts = [
            5 => $testimonials->where('rating', 5)->count(),
            4 => $testimonials->where('rating', 4)->count(),
            3 => $testimonials->where('rating', 3)->count(),
            2 => $testimonials->where('rating', 2)->count(),
            1 => $testimonials->where('rating', 1)->count(),
        ];
        $starDistribution = $starCounts;

        // Real-Time Calendar Availability Data (Blocked & Booked Dates)
        $tzLabel = \App\Services\BookingScheduleService::getTimezoneLabel();
        $blockedDates = $photographer->availabilities
            ->where('tanggal', '>=', date('Y-m-d'))
            ->mapWithKeys(function ($item) use ($tzLabel) {
                $timeInfo = ($item->jam_mulai && $item->jam_selesai && ($item->jam_mulai != '00:00:00' || $item->jam_selesai != '23:59:59'))
                    ? substr($item->jam_mulai, 0, 5) . ' - ' . substr($item->jam_selesai, 0, 5) . ' ' . $tzLabel
                    : 'Seharian Penuh';
                return [$item->tanggal => [
                    'keterangan' => $item->keterangan ?: 'Libur / Tidak Menerima Sesi',
                    'time_info' => $timeInfo,
                    'is_all_day' => (!$item->jam_mulai || !$item->jam_selesai || ($item->jam_mulai == '00:00:00' && $item->jam_selesai == '23:59:59')),
                ]];
            })
            ->toArray();

        // Tambahkan hari libur rutin mingguan dari jam kerja (is_open = false)
        $closedDays = \App\Models\PhotographerWorkingHour::where('id_photographer', $photographer->id)
            ->where('is_open', false)
            ->pluck('day_name', 'day_of_week')
            ->toArray();

        if (!empty($closedDays)) {
            $startDate = \Carbon\Carbon::today();
            $endDate = \Carbon\Carbon::today()->addDays(90);
            $period = \Carbon\CarbonPeriod::create($startDate, $endDate);
            foreach ($period as $dt) {
                $dow = (int) $dt->dayOfWeekIso;
                if (isset($closedDays[$dow])) {
                    $dateKey = $dt->format('Y-m-d');
                    if (!isset($blockedDates[$dateKey])) {
                        $blockedDates[$dateKey] = [
                            'keterangan' => 'Libur Rutin (' . $closedDays[$dow] . ')',
                            'time_info' => 'Seharian Penuh',
                            'is_all_day' => true,
                        ];
                    }
                }
            }
        }

        $contractBookings = \App\Models\ContractBooking::whereHas('contract', function ($q) use ($photographer) {
            $q->where('id_photographer', $photographer->id)
              ->whereIn('status_contract', ['active', 'approved', 'pending_payment']);
        })->whereRaw('COALESCE(booking_end_date, booking_date) >= ?', [date('Y-m-d')])
          ->with(['service'])
          ->get();

        $bookedDates = [];
        foreach ($contractBookings as $b) {
            $serviceName = $b->service?->nama_layanan ?? ($b->is_multi_day ? 'Booking Custom Multi-Hari' : 'Sesi Foto Terjadwal');
            $jamMulai = substr($b->jam_mulai ?: '08:00', 0, 5);
            $jamSelesai = substr($b->jam_selesai ?: '17:00', 0, 5);
            $durasiHours = $b->effective_duration_hours;
            $durasi = $b->is_multi_day ? ($b->day_count . ' Hari') : ($durasiHours . ' Jam');

            $period = \Carbon\CarbonPeriod::create(
                max(date('Y-m-d'), $b->booking_date),
                $b->effective_end_date
            );

            foreach ($period as $dt) {
                $d = $dt->format('Y-m-d');
                if (!isset($bookedDates[$d])) {
                    $bookedDates[$d] = [];
                }
                $bookedDates[$d][] = [
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => $jamSelesai,
                    'durasi' => $durasi,
                    'service_name' => $serviceName,
                    'time_formatted' => $b->is_multi_day
                        ? "Multi-Hari ({$b->date_range_label}, {$jamMulai} - {$jamSelesai} {$tzLabel})"
                        : "{$jamMulai} - {$jamSelesai} {$tzLabel}",
                ];
            }
        }

        $isFavorited = false;
        if (Auth::check()) {
            $clientProfile = RoleClient::where('id_user', Auth::id())->first();
            if ($clientProfile) {
                $isFavorited = $clientProfile->favorites()->where('id_photographer', $photographer->id)->exists();
            }
        }

        // Ambil daftar Tanya Jawab Fotografer dari database dan Ketentuan Sistem dari config terpusat (Opsi A)
        $faqs = $photographer->faqs()->where('is_active', true)->orderBy('urutan', 'asc')->get();
        $systemFaqs = config('lensmatch_faqs.profile_system_faqs', []);

        return view('public.photographers.show', compact(
            'photographer', 
            'testimonials', 
            'totalReviews', 
            'avgRating', 
            'completedSessionsCount',
            'starCounts',
            'starDistribution',
            'blockedDates',
            'bookedDates',
            'isFavorited',
            'faqs',
            'systemFaqs'
        ));
    }

    /**
     * AJAX Endpoint: Get Cities by Province Code.
     */
    public function getCities($provinceCode)
    {
        $cities = City::where('province_code', $provinceCode)
            ->orderBy('name', 'asc')
            ->get(['code', 'name', 'meta']);

        return response()->json($cities);
    }
}