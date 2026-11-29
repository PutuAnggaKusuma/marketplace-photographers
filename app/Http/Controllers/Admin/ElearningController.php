<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Elearning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ElearningController extends Controller
{
    /**
     * Tampilkan Tabel Pengelolaan Materi E-Learning Admin.
     */
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $sort = $request->query('sort', 'latest');

        $query = Elearning::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('kategori', 'like', "%{$search}%")
                  ->orWhere('ringkasan', 'like', "%{$search}%")
                  ->orWhere('konten', 'like', "%{$search}%");
            });
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($sort === 'title_asc') {
            $query->orderBy('judul', 'asc');
        } elseif ($sort === 'title_desc') {
            $query->orderBy('judul', 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) $perPage = 10;
        
        $materials = $query->paginate($perPage)->withQueryString();

        return view('admin.elearning.index', compact('materials', 'search', 'sort'));
    }

    /**
     * Tampilkan Halaman Form Tambah Materi E-Learning Baru.
     */
    public function create()
    {
        return view('admin.elearning.create');
    }

    /**
     * Simpan Materi E-Learning Baru.
     */
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|string|max:255',
            'level' => 'required|in:Pemula,Menengah,Mahir',
            'is_premium' => 'nullable|in:0,1',
            'harga' => 'nullable|required_if:is_premium,1|numeric|min:1000',
            'video_url' => 'nullable|url|max:500',
            'konten' => 'required|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ], [
            'judul.required' => 'Judul materi wajib diisi.',
            'level.required' => 'Tingkat kesulitan materi wajib dipilih.',
            'level.in' => 'Pilihan tingkat kesulitan tidak valid.',
            'harga.required_if' => 'Harga kursus premium wajib diisi.',
            'harga.min' => 'Harga kursus premium minimal Rp 1.000.',
            'konten.required' => 'Isi modul pembelajaran wajib diisi.',
            'thumbnail.image' => 'File thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Format thumbnail harus JPG, PNG, atau WEBP.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 10 MB.',
        ]);

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('elearning_thumbnails', 'public');
        }

        $slug = Str::slug($request->judul) . '-' . time();
        $ringkasan = Str::limit(strip_tags($request->konten), 180);
        $isPremium = $request->input('is_premium') == '1';
        $harga = $isPremium ? (int) $request->input('harga', 0) : 0;
        $level = $request->input('level', 'Pemula');

        Elearning::create([
            'judul' => $request->judul,
            'slug' => $slug,
            'kategori' => $level,
            'level' => $level,
            'durasi' => '15 Menit',
            'harga' => $harga,
            'is_premium' => $isPremium,
            'thumbnail_url' => $thumbnailPath ? asset('storage/' . $thumbnailPath) : null,
            'ringkasan' => $ringkasan,
            'konten' => $request->konten,
            'view_count' => 0,
        ]);

        return redirect()->route('admin.elearning')->with('success', 'Materi E-Learning baru berhasil dipublikasikan!');
    }

    /**
     * Tampilkan Halaman Form Edit Materi E-Learning.
     */
    public function edit($id)
    {
        $material = Elearning::findOrFail($id);
        return view('admin.elearning.edit', compact('material'));
    }

    /**
     * Perbarui Materi E-Learning.
     */
    public function update(Request $request, $id)
    {
        $material = Elearning::findOrFail($id);

        $request->validate([
            'judul' => 'required|string|max:255',
            'level' => 'required|in:Pemula,Menengah,Mahir',
            'is_premium' => 'nullable|in:0,1',
            'harga' => 'nullable|required_if:is_premium,1|numeric|min:1000',
            'video_url' => 'nullable|url|max:500',
            'konten' => 'required|string',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
        ], [
            'judul.required' => 'Judul materi wajib diisi.',
            'level.required' => 'Tingkat kesulitan materi wajib dipilih.',
            'level.in' => 'Pilihan tingkat kesulitan tidak valid.',
            'harga.required_if' => 'Harga kursus premium wajib diisi.',
            'harga.min' => 'Harga kursus premium minimal Rp 1.000.',
            'konten.required' => 'Isi modul pembelajaran wajib diisi.',
            'thumbnail.image' => 'File thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Format thumbnail harus JPG, PNG, atau WEBP.',
            'thumbnail.max' => 'Ukuran thumbnail maksimal 10 MB.',
        ]);

        $thumbnailUrl = $material->thumbnail_url;
        if ($request->hasFile('thumbnail')) {
            if ($material->thumbnail_url && str_contains($material->thumbnail_url, '/storage/elearning_thumbnails/')) {
                $oldThumb = str_replace(asset('storage/'), '', $material->thumbnail_url);
                Storage::disk('public')->delete(ltrim($oldThumb, '/'));
            }
            $thumbnailPath = $request->file('thumbnail')->store('elearning_thumbnails', 'public');
            $thumbnailUrl = asset('storage/' . $thumbnailPath);
        }

        $ringkasan = Str::limit(strip_tags($request->konten), 180);
        $isPremium = $request->input('is_premium') == '1';
        $harga = $isPremium ? (int) $request->input('harga', 0) : 0;
        $level = $request->input('level', $material->level ?? 'Pemula');

        $material->update([
            'judul' => $request->judul,
            'kategori' => $level,
            'level' => $level,
            'harga' => $harga,
            'is_premium' => $isPremium,
            'thumbnail_url' => $thumbnailUrl,
            'ringkasan' => $ringkasan,
            'konten' => $request->konten,
        ]);

        return redirect()->route('admin.elearning')->with('success', 'Materi E-Learning berhasil diperbarui!');
    }

    /**
     * Hapus Materi E-Learning.
     */
    public function destroy($id)
    {
        $material = Elearning::findOrFail($id);

        $hasActiveEnrollments = \App\Models\ElearningTransaction::where('id_e_learning', $material->id)
            ->whereIn('payment_status', ['completed', 'pending'])
            ->exists();

        if ($hasActiveEnrollments) {
            return redirect()->back()->with('error', 'Materi e-learning tidak dapat dihapus karena masih memiliki transaksi aktif atau siswa terdaftar.');
        }

        // Hapus thumbnail dari storage jika tersimpan lokal
        if ($material->thumbnail_url && str_contains($material->thumbnail_url, '/storage/elearning_thumbnails/')) {
            $oldThumb = str_replace(asset('storage/'), '', $material->thumbnail_url);
            \Illuminate\Support\Facades\Storage::disk('public')->delete(ltrim($oldThumb, '/'));
        }

        // Hapus berkas media tahapan (lesson) yang diunggah jika ada
        foreach ($material->lessons as $lesson) {
            if ($lesson->media_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($lesson->media_path)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($lesson->media_path);
            }
        }

        \App\Models\ElearningLessonProgress::where('id_elearning', $material->id)->delete();
        $material->lessons()->delete();
        $material->modules()->delete();
        $material->delete();

        return redirect()->route('admin.elearning')->with('success', 'Materi E-Learning berhasil dihapus.');
    }

    /**
     * Halaman Kelola Kurikulum, Topik & Tahapan Belajar E-Learning.
     */
    public function curriculum($id)
    {
        $course = Elearning::with(['modules.lessons', 'lessons'])->findOrFail($id);
        return view('admin.elearning.curriculum', compact('course'));
    }

    /**
     * Simpan Topik/Modul Baru.
     */
    public function storeModule(Request $request, $id)
    {
        $course = Elearning::findOrFail($id);

        $request->validate([
            'judul_modul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'urutan' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('elearning_modules', 'urutan')->where('id_elearning', $course->id),
            ],
        ], [
            'judul_modul.required' => 'Judul modul wajib diisi.',
            'urutan.unique' => 'Nomor urutan modul ini sudah digunakan pada kurikulum.',
        ]);

        $maxOrder = $course->modules()->max('urutan') ?? 0;

        \App\Models\ElearningModule::create([
            'id_elearning' => $course->id,
            'judul_modul' => $request->judul_modul,
            'deskripsi' => $request->deskripsi,
            'urutan' => $request->urutan ?: ($maxOrder + 1),
        ]);

        return redirect()->route('admin.elearning.curriculum', $course->id)->with('success', 'Topik modul baru berhasil ditambahkan!');
    }

    /**
     * Perbarui Topik/Modul.
     */
    public function updateModule(Request $request, $id)
    {
        $module = \App\Models\ElearningModule::findOrFail($id);

        $request->validate([
            'judul_modul' => 'required|string|max:255',
            'deskripsi' => 'nullable|string',
            'urutan' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('elearning_modules', 'urutan')->where('id_elearning', $module->id_elearning)->ignore($module->id),
            ],
        ], [
            'judul_modul.required' => 'Judul modul wajib diisi.',
            'urutan.unique' => 'Nomor urutan modul ini sudah digunakan pada kurikulum.',
        ]);

        $module->update([
            'judul_modul' => $request->judul_modul,
            'deskripsi' => $request->deskripsi,
            'urutan' => $request->urutan ?? $module->urutan,
        ]);

        return redirect()->route('admin.elearning.curriculum', $module->id_elearning)->with('success', 'Topik modul berhasil diperbarui.');
    }

    /**
     * Hapus Topik/Modul.
     */
    public function destroyModule($id)
    {
        $module = \App\Models\ElearningModule::findOrFail($id);
        $courseId = $module->id_elearning;

        // Lepas asosiasi modul dari seluruh materi anak agar tidak meninggalkan data tanpa induk
        $module->lessons()->update(['id_module' => null]);
        $module->delete();

        return redirect()->route('admin.elearning.curriculum', $courseId)->with('success', 'Topik modul berhasil dihapus.');
    }

    /**
     * Simpan Tahapan Belajar (Lesson) Baru.
     */
    public function storeLesson(Request $request, $id)
    {
        $course = Elearning::findOrFail($id);

        $request->validate([
            'id_module' => 'nullable|exists:elearning_modules,id',
            'judul' => 'required|string|max:255',
            'tipe' => 'required|in:video,reading,audio,foto',
            'konten' => 'nullable|string',
            'media_url' => 'nullable|string|max:1000',
            'durasi_menit' => 'nullable|integer|min:1',
            'urutan' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('elearning_lessons', 'urutan')->where('id_elearning', $course->id),
            ],
            'is_free' => 'nullable|in:0,1',
            'media_file' => 'nullable|file|max:51200', // max 50MB
        ], [
            'judul.required' => 'Judul tahapan materi wajib diisi.',
            'urutan.unique' => 'Nomor urutan tahapan ini sudah digunakan pada kurikulum.',
            'media_file.file' => 'File media tidak valid.',
            'media_file.max' => 'Ukuran file media maksimal 50 MB.',
        ]);

        $mediaPath = null;
        $mediaType = 'url';

        if ($request->hasFile('media_file')) {
            $mediaPath = $request->file('media_file')->store('elearning_media', 'public');
            $mediaType = 'upload';
        } elseif ($request->media_url) {
            if (str_contains($request->media_url, 'youtube.com') || str_contains($request->media_url, 'youtu.be')) {
                $mediaType = 'youtube';
            } else {
                $mediaType = 'external';
            }
        }

        $maxOrder = $course->lessons()->max('urutan') ?? 0;

        \App\Models\ElearningLesson::create([
            'id_elearning' => $course->id,
            'id_module' => $request->id_module ?: null,
            'judul' => $request->judul,
            'tipe' => $request->tipe,
            'konten' => $request->konten,
            'media_type' => $mediaType,
            'media_url' => $request->media_url,
            'media_path' => $mediaPath,
            'durasi_menit' => $request->durasi_menit ?? 5,
            'urutan' => $request->urutan ?: ($maxOrder + 1),
            'is_free' => $request->has('is_free') ? (bool) $request->is_free : true,
        ]);

        $this->recalculateCourseProgress($course->id);

        return redirect()->route('admin.elearning.curriculum', $course->id)->with('success', 'Tahapan materi belajar baru berhasil ditambahkan!');
    }

    /**
     * Perbarui Tahapan Belajar (Lesson).
     */
    public function updateLesson(Request $request, $id)
    {
        $lesson = \App\Models\ElearningLesson::findOrFail($id);

        $request->validate([
            'id_module' => 'nullable|exists:elearning_modules,id',
            'judul' => 'required|string|max:255',
            'tipe' => 'required|in:video,reading,audio,foto',
            'konten' => 'nullable|string',
            'media_url' => 'nullable|string|max:1000',
            'durasi_menit' => 'nullable|integer|min:1',
            'urutan' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('elearning_lessons', 'urutan')->where('id_elearning', $lesson->id_elearning)->ignore($lesson->id),
            ],
            'is_free' => 'nullable|in:0,1',
            'media_file' => 'nullable|file|max:51200',
        ], [
            'judul.required' => 'Judul tahapan materi wajib diisi.',
            'urutan.unique' => 'Nomor urutan tahapan ini sudah digunakan pada kurikulum.',
            'media_file.file' => 'File media tidak valid.',
            'media_file.max' => 'Ukuran file media maksimal 50 MB.',
        ]);

        $mediaPath = $lesson->media_path;
        $mediaType = $lesson->media_type;

        if ($request->hasFile('media_file')) {
            if ($lesson->media_path && Storage::disk('public')->exists($lesson->media_path)) {
                Storage::disk('public')->delete($lesson->media_path);
            }
            $mediaPath = $request->file('media_file')->store('elearning_media', 'public');
            $mediaType = 'upload';
        } elseif ($request->media_url) {
            if ($lesson->media_path && Storage::disk('public')->exists($lesson->media_path)) {
                Storage::disk('public')->delete($lesson->media_path);
            }
            $mediaPath = null;
            if (str_contains($request->media_url, 'youtube.com') || str_contains($request->media_url, 'youtu.be')) {
                $mediaType = 'youtube';
            } else {
                $mediaType = 'external';
            }
        }

        $lesson->update([
            'id_module' => $request->id_module ?: $lesson->id_module,
            'judul' => $request->judul,
            'tipe' => $request->tipe,
            'konten' => $request->konten,
            'media_type' => $mediaType,
            'media_url' => $request->media_url,
            'media_path' => $mediaPath,
            'durasi_menit' => $request->durasi_menit ?? $lesson->durasi_menit,
            'urutan' => $request->urutan ?? $lesson->urutan,
            'is_free' => $request->has('is_free') ? (bool) $request->is_free : $lesson->is_free,
        ]);

        return redirect()->route('admin.elearning.curriculum', $lesson->id_elearning)->with('success', 'Tahapan materi berhasil diperbarui.');
    }

    /**
     * Hapus Tahapan Belajar (Lesson).
     */
    public function destroyLesson($id)
    {
        $lesson = \App\Models\ElearningLesson::findOrFail($id);
        $courseId = $lesson->id_elearning;

        if ($lesson->media_path && Storage::disk('public')->exists($lesson->media_path)) {
            Storage::disk('public')->delete($lesson->media_path);
        }

        $lesson->progresses()->delete();
        $lesson->delete();

        $this->recalculateCourseProgress($courseId);

        return redirect()->route('admin.elearning.curriculum', $courseId)->with('success', 'Tahapan materi berhasil dihapus.');
    }

    /**
     * Sinkronkan ulang persentase dan status kelulusan seluruh siswa terdaftar saat kurikulum berubah.
     */
    private function recalculateCourseProgress(int $courseId): void
    {
        $totalLessons = \App\Models\ElearningLesson::where('id_elearning', $courseId)->count();
        $progressRows = \App\Models\ELearningProgress::where('id_elearning', $courseId)->get();

        foreach ($progressRows as $row) {
            if ($totalLessons === 0) {
                $row->update([
                    'progress_percentage' => 0,
                    'status' => 'sedang_belajar',
                    'completed_at' => null,
                ]);
                continue;
            }

            $completedCount = \App\Models\ElearningLessonProgress::where('id_user', $row->id_user)
                ->where('id_elearning', $courseId)
                ->where('is_completed', true)
                ->count();

            $percentage = min(100, (int) round(($completedCount / $totalLessons) * 100));
            $isCompleted = $percentage >= 100;

            $row->update([
                'progress_percentage' => $percentage,
                'status' => $isCompleted ? 'selesai' : 'sedang_belajar',
                'completed_at' => $isCompleted ? ($row->completed_at ?? now()) : null,
            ]);
        }
    }

    /**
     * Toggle Cepat Status Free Preview vs Berbayar.
     */
    public function toggleLessonFree(Request $request, $id)
    {
        $lesson = \App\Models\ElearningLesson::findOrFail($id);
        $lesson->is_free = !$lesson->is_free;
        $lesson->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_free' => $lesson->is_free,
                'message' => 'Status akses tahapan berhasil diperbarui menjadi ' . ($lesson->is_free ? 'Gratis (Free Preview)' : 'Berbayar (Locked)'),
            ]);
        }

        return redirect()->back()->with('success', 'Status akses tahapan berhasil diubah.');
    }
}
