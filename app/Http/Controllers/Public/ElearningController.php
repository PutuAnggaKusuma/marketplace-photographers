<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Elearning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ElearningController extends Controller
{
    /**
     * Tampilkan Overview Landing Akademi E-Learning.
     */
    public function index(Request $request)
    {
        // Overview preview: Take top 6 MOST READ courses (sorted by view_count DESC)
        $elearnings = Elearning::orderBy('view_count', 'desc')->take(6)->get();
        $categories = ['Pemula', 'Menengah', 'Mahir'];

        // Dynamic Aggregate Stats
        $totalCategories = 3;
        $totalViews = Elearning::sum('view_count');
        $totalCourses = Elearning::count();
        $heroCourses = Elearning::all();

        return view('public.elearning.index', compact(
            'elearnings', 
            'categories', 
            'totalCategories',
            'totalViews',
            'totalCourses',
            'heroCourses'
        ));
    }

    /**
     * Tampilkan Halaman Full Data Katalog E-Learning (Search, Filter & Pagination).
     */
    public function katalog(Request $request)
    {
        $selectedCategory = $request->query('category') ?: $request->query('level');
        $sort = $request->query('sort', 'latest');
        $search = $request->query('q');

        $query = Elearning::query();

        if ($selectedCategory && $selectedCategory !== 'all') {
            $query->where(function($q) use ($selectedCategory) {
                $q->where('level', $selectedCategory)
                  ->orWhere('kategori', $selectedCategory);
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('ringkasan', 'like', "%{$search}%")
                  ->orWhere('konten', 'like', "%{$search}%");
            });
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($sort === 'most_views') {
            $query->orderBy('view_count', 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) {
            $perPage = 10;
        }

        $elearnings = $query->paginate($perPage)->withQueryString();
        $categories = ['Pemula', 'Menengah', 'Mahir'];

        return view('public.elearning.katalog', compact(
            'elearnings', 
            'categories', 
            'selectedCategory', 
            'sort',
            'search'
        ));
    }

    public function show($slug, Request $request)
    {
        $course = Elearning::with(['modules.lessons', 'lessons'])->where('slug', $slug)->firstOrFail();

        $viewSessionKey = 'viewed_elearning_' . $course->id;
        if (!session()->has($viewSessionKey)) {
            $course->increment('view_count');
            session()->put($viewSessionKey, true);
        }

        $userId = Auth::id();
        $allLessons = $course->lessons()->orderBy('urutan', 'asc')->get();

        // Cari tahapan aktif berdasarkan request atau tahapan pertama
        $lessonId = $request->query('lesson');
        $currentLesson = null;

        if ($lessonId) {
            $currentLesson = $allLessons->firstWhere('id', (int) $lessonId);
        }

        if (!$currentLesson) {
            $currentLesson = $allLessons->first();
        }

        // List ID tahapan yang sudah diselesaikan oleh user
        $completedLessonIds = [];
        if ($userId) {
            $completedLessonIds = \App\Models\ElearningLessonProgress::where('id_user', $userId)
                ->where('id_elearning', $course->id)
                ->where('is_completed', true)
                ->pluck('id_lesson')
                ->toArray();
        }

        // Hitung persentase progress
        $totalLessons = $allLessons->count();
        $userProgressPercentage = $totalLessons > 0 
            ? min(100, (int) round((count($completedLessonIds) / $totalLessons) * 100))
            : 0;

        // Cari prev & next lesson
        $prevLesson = null;
        $nextLesson = null;
        if ($currentLesson && $allLessons->isNotEmpty()) {
            $currentIndex = $allLessons->search(fn($l) => $l->id === $currentLesson->id);
            if ($currentIndex !== false) {
                if ($currentIndex > 0) {
                    $prevLesson = $allLessons->get($currentIndex - 1);
                }
                if ($currentIndex < $allLessons->count() - 1) {
                    $nextLesson = $allLessons->get($currentIndex + 1);
                }
            }
        }

        $userProgress = $userId ? $course->getUserProgress() : null;

        // Cek status kepemilikan / pembelian kursus dari Database MySQL
        $isPurchased = false;
        $hasPendingPayment = false;
        if ($course->harga == 0 || !$course->is_premium) {
            $isPurchased = true;
        } elseif ($userId) {
            $isPurchased = \App\Models\ElearningTransaction::where('id_user', $userId)
                ->where('id_e_learning', $course->id)
                ->where('payment_status', 'completed')
                ->exists();

            if (!$isPurchased) {
                $hasPendingPayment = \App\Models\ElearningTransaction::where('id_user', $userId)
                    ->where('id_e_learning', $course->id)
                    ->where('payment_status', 'pending')
                    ->exists();
            }
        }

        // Tentukan apakah tahapan saat ini terkunci (harus bayar)
        $isCurrentLessonLocked = false;
        if ($currentLesson && !$currentLesson->is_free && !$isPurchased) {
            $isCurrentLessonLocked = true;
        }

        // Cari tahapan gratis pertama jika ada
        $firstFreeLesson = $allLessons->firstWhere('is_free', true);

        return response()
            ->view('public.elearning.show', compact(
                'course',
                'allLessons',
                'currentLesson',
                'completedLessonIds',
                'userProgressPercentage',
                'prevLesson',
                'nextLesson',
                'userProgress',
                'isPurchased',
                'hasPendingPayment',
                'isCurrentLessonLocked',
                'firstFreeLesson'
            ))
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /**
     * Toggle status penyelesaian tahapan materi spesifik (Coursera Step Completion).
     */
    public function toggleLessonProgress(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu untuk mencatat progress belajar Anda.',
            ], 401);
        }

        $lesson = \App\Models\ElearningLesson::with('elearning')->findOrFail($id);
        $course = $lesson->elearning;
        $userId = Auth::id();

        $isPurchased = ($course->harga == 0 || !$course->is_premium);
        if (!$isPurchased) {
            $isPurchased = \App\Models\ElearningTransaction::where('id_user', $userId)
                ->where('id_e_learning', $course->id)
                ->where('payment_status', 'completed')
                ->exists();
        }

        if (!$lesson->is_free && !$isPurchased) {
            return response()->json([
                'success' => false,
                'message' => 'Materi ini terkunci. Silakan selesaikan pembayaran kursus terlebih dahulu.',
            ], 403);
        }

        $lessonProgress = \App\Models\ElearningLessonProgress::firstOrNew([
            'id_user' => $userId,
            'id_elearning' => $course->id,
            'id_lesson' => $lesson->id,
        ]);

        $lessonProgress->is_completed = true;
        if (!$lessonProgress->completed_at) {
            $lessonProgress->completed_at = now();
        }
        $lessonProgress->save();
        $isCompleted = true;
        $message = 'Materi berhasil diselesaikan!';

        // Sinkronisasi ke tabel induk e_learning_progress
        $totalLessons = $course->lessons()->count();
        $completedLessonsCount = \App\Models\ElearningLessonProgress::where('id_user', $userId)
            ->where('id_elearning', $course->id)
            ->where('is_completed', true)
            ->count();

        $percentage = $totalLessons > 0 ? min(100, (int) round(($completedLessonsCount / $totalLessons) * 100)) : 100;

        $overallProgress = \App\Models\ELearningProgress::firstOrNew([
            'id_user' => $userId,
            'id_e_learning' => $course->id,
        ]);

        $wasAlreadyCompleted = ($overallProgress->status === 'selesai');
        $overallProgress->progress_percentage = $percentage;
        if ($percentage >= 100) {
            $overallProgress->status = 'selesai';
            if (!$overallProgress->completed_at) {
                $overallProgress->completed_at = now();
            }

            if (!$wasAlreadyCompleted) {
                \App\Models\Notification::create([
                    'id_user' => $userId,
                    'type' => 'elearning',
                    'title' => 'Selamat! Kursus Selesai',
                    'message' => 'Anda telah menyelesaikan seluruh modul pada kursus: ' . $course->judul,
                    'data' => [
                        'slug' => $course->slug,
                        'url' => route('public.elearning.show', $course->slug),
                    ],
                    'is_read' => false,
                ]);
            }
        } else {
            $overallProgress->status = $percentage > 0 ? 'sedang_belajar' : 'belum_mulai';
            $overallProgress->completed_at = null;
        }
        $overallProgress->save();

        return response()->json([
            'success' => true,
            'is_completed' => $isCompleted,
            'percentage' => $percentage,
            'completed_lessons_count' => $completedLessonsCount,
            'total_lessons' => $totalLessons,
            'message' => $message,
        ]);
    }

    /**
     * Halaman Pembayaran / Checkout Akses Kursus E-Learning.
     */
    public function checkout($slug)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))->with('warning', 'Silakan masuk ke akun Anda terlebih dahulu untuk melanjutkan proses checkout kursus.');
        }

        $course = Elearning::where('slug', $slug)
            ->with(['modules.lessons'])
            ->firstOrFail();

        // Jika gratis, langsung berikan akses
        if ($course->harga == 0 || !$course->is_premium) {
            \App\Models\ELearningProgress::firstOrCreate(
                ['id_user' => Auth::id(), 'id_e_learning' => $course->id],
                ['status' => 'sedang_belajar', 'progress_percentage' => 0]
            );
            return redirect()->route('public.elearning.show', $course->slug)->with('info', 'Kursus ini gratis dan langsung terbuka untuk Anda.');
        }

        // Cek apakah sudah pernah dibeli
        $alreadyPurchased = \App\Models\ElearningTransaction::where('id_user', Auth::id())
            ->where('id_e_learning', $course->id)
            ->where('payment_status', 'completed')
            ->exists();

        if ($alreadyPurchased) {
            return redirect()->route('public.elearning.show', $course->slug)->with('info', 'Anda sudah memiliki akses penuh ke kursus ini.');
        }

        $pendingTransaction = \App\Models\ElearningTransaction::where('id_user', Auth::id())
            ->where('id_e_learning', $course->id)
            ->where('payment_status', 'pending')
            ->latest()
            ->first();

        return view('public.elearning.checkout', compact('course', 'pendingTransaction'));
    }

    /**
     * Proses Konfirmasi Pembayaran Kursus E-Learning (Upload Bukti Transfer + Verifikasi Admin).
     */
    public function processCheckout(Request $request, $slug)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'))->with('warning', 'Silakan masuk ke akun Anda terlebih dahulu untuk menyelesaikan pembayaran.');
        }

        $user = Auth::user();
        $course = Elearning::where('slug', $slug)->firstOrFail();

        if ($course->harga == 0 || !$course->is_premium) {
            \App\Models\ELearningProgress::firstOrCreate(
                ['id_user' => $user->id, 'id_e_learning' => $course->id],
                ['status' => 'sedang_belajar', 'progress_percentage' => 0]
            );
            return redirect()->route('public.elearning.show', $course->slug)->with('info', 'Kursus ini gratis dan langsung terbuka untuk Anda.');
        }

        $request->validate([
            'payment_method' => 'nullable|in:qris,bank,ewallet',
            'bukti_transfer' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ], [
            'bukti_transfer.required' => 'Silakan unggah bukti pembayaran terlebih dahulu.',
            'bukti_transfer.image' => 'Bukti pembayaran harus berupa file gambar.',
            'bukti_transfer.mimes' => 'Format bukti pembayaran harus JPG, PNG, atau WEBP.',
            'bukti_transfer.max' => 'Ukuran file bukti pembayaran maksimal 5 MB.',
        ]);

        $path = $request->file('bukti_transfer')->store('elearning_payment_proofs', 'public');
        $buktiUrl = asset('storage/' . $path);
        $method = $request->input('payment_method', 'qris');
        $invoiceCode = 'INV-ELN-' . date('Ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(6));

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($course, $user, $invoiceCode, $method, $buktiUrl) {
            \App\Models\User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $completedTx = \App\Models\ElearningTransaction::where('id_user', $user->id)
                ->where('id_e_learning', $course->id)
                ->where('payment_status', 'completed')
                ->lockForUpdate()
                ->first();

            if ($completedTx) {
                return ['status' => 'already_completed'];
            }

            $pendingTx = \App\Models\ElearningTransaction::where('id_user', $user->id)
                ->where('id_e_learning', $course->id)
                ->where('payment_status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($pendingTx) {
                if ($pendingTx->bukti_transfer && str_contains($pendingTx->bukti_transfer, '/storage/elearning_payment_proofs/')) {
                    $oldPath = str_replace(asset('storage/'), '', $pendingTx->bukti_transfer);
                    \Illuminate\Support\Facades\Storage::disk('public')->delete(ltrim($oldPath, '/'));
                }
                $pendingTx->update([
                    'payment_method' => $method,
                    'bukti_transfer' => $buktiUrl,
                ]);
                return ['status' => 'updated_pending', 'tx' => $pendingTx];
            }

            $newTx = \App\Models\ElearningTransaction::create([
                'id_user' => $user->id,
                'id_e_learning' => $course->id,
                'invoice_code' => $invoiceCode,
                'nominal' => $course->harga ?: 0,
                'payment_method' => $method,
                'bukti_transfer' => $buktiUrl,
                'payment_status' => 'pending',
                'paid_at' => null,
            ]);

            return ['status' => 'created_pending', 'tx' => $newTx];
        });

        if ($txResult['status'] === 'already_completed') {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($path);
            return redirect()->route('public.elearning.show', $course->slug)->with('info', 'Anda sudah memiliki akses penuh ke kursus ini.');
        }

        $tx = $txResult['tx'];
        $formattedHarga = 'Rp ' . number_format($course->harga ?: 0, 0, ',', '.');

        if ($txResult['status'] === 'created_pending') {
            $adminStaff = \App\Models\User::whereIn('role', ['admin', 'super_admin'])->get();
            foreach ($adminStaff as $adm) {
                \App\Models\Notification::send(
                    $adm->id,
                    'Verifikasi Pembayaran E-Learning',
                    "Pengguna {$user->nama} mengunggah bukti bayar kursus '{$course->judul}' ({$formattedHarga}). Mohon verifikasi di panel Transaksi.",
                    'course_payment_pending',
                    route('admin.transactions')
                );
            }

            \App\Models\ActivityLog::record(
                'elearning_payment_uploaded',
                "Pengguna {$user->nama} mengunggah bukti pembayaran kursus '{$course->judul}' ({$tx->invoice_code}) seharga {$formattedHarga}",
                $course,
                ['nominal' => $course->harga, 'invoice_code' => $tx->invoice_code, 'method' => $method]
            );
        }

        return redirect()->route('public.elearning.checkout', $course->slug)->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi Admin.');
    }

    /**
     * Unduh & Tampilkan Sertifikat Kelulusan E-Learning Digital (Certificate of Completion).
     */
    public function certificate($slug)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $course = Elearning::with(['modules.lessons', 'lessons'])->where('slug', $slug)->firstOrFail();
        $user = Auth::user();

        // Validasi hak akses kepemilikan kursus berbayar berbasis record transaksi riil
        $isPurchased = ($course->harga == 0 || !$course->is_premium);
        if (!$isPurchased) {
            $isPurchased = \App\Models\ElearningTransaction::where('id_user', $user->id)
                ->where('id_e_learning', $course->id)
                ->where('payment_status', 'completed')
                ->exists();
        }

        if (!$isPurchased) {
            return redirect()->route('public.elearning.checkout', $course->slug)
                ->with('warning', 'Silakan selesaikan pembayaran kursus terlebih dahulu untuk mengakses sertifikat kelulusan.');
        }

        // Cek apakah progress user sudah 100%
        $totalLessons = $course->lessons()->count();
        if ($totalLessons === 0) {
            return redirect()->route('public.elearning.show', $course->slug)
                ->with('error', 'Kursus ini belum memiliki materi kurikulum yang dapat diselesaikan.');
        }

        $completedLessonsCount = \App\Models\ElearningLessonProgress::where('id_user', $user->id)
            ->where('id_elearning', $course->id)
            ->where('is_completed', true)
            ->count();

        $percentage = min(100, (int) round(($completedLessonsCount / $totalLessons) * 100));

        if ($percentage < 100) {
            return redirect()->route('public.elearning.show', $course->slug)
                ->with('error', 'Selesaikan seluruh materi kurikulum pembelajaran terlebih dahulu untuk menerbitkan sertifikat kelulusan.');
        }

        $overallProgress = \App\Models\ELearningProgress::where('id_user', $user->id)
            ->where('id_e_learning', $course->id)
            ->first();

        $completedAt = $overallProgress?->completed_at ? \Carbon\Carbon::parse($overallProgress->completed_at) : now();

        // Generate nomor seri kredensial sertifikat unik
        $credentialId = 'LM-CERT-' . strtoupper(substr(md5($user->id . '-' . $course->id . '-lensmatch-academy-cert'), 0, 8)) . '-' . $completedAt->format('Y');

        return view('public.elearning.certificate', compact(
            'course',
            'user',
            'completedAt',
            'credentialId',
            'percentage',
            'totalLessons'
        ));
    }

    /**
     * Tampilkan Dokumen Invoice Resmi Transaksi E-Learning Print/PDF Ready.
     */
    public function printInvoice(Request $request, $id)
    {
        $transaction = \App\Models\ElearningTransaction::with(['elearning', 'user'])->findOrFail($id);

        $user = auth()->user();
        $isAdmin = in_array($user->role, ['admin', 'super_admin']) || $user->roleAdmin()->exists();
        $isOwner = (int) $transaction->id_user === (int) $user->id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Akses ditolak! Anda tidak memiliki izin untuk melihat atau mencetak dokumen invoice ini.');
        }

        return view('public.elearning.invoice-print', compact('transaction'));
    }
}