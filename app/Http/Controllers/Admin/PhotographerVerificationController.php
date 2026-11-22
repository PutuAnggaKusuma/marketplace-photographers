<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Contract;
use App\Models\Notification;
use App\Models\PhotographerService;
use App\Models\RolePhotographer;
use App\Models\User;
use Illuminate\Http\Request;

class PhotographerVerificationController extends Controller
{
    /**
     * Tampilkan Halaman Manajemen & Verifikasi Mitra Fotografer.
     */
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $statusFilter = $request->query('status', 'all'); // all, pending, verified, rejected
        $categoryFilter = $request->query('category', 'all');
        $sort = $request->query('sort', 'latest');
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) $perPage = 10;

        $query = RolePhotographer::with([
            'user',
            'city',
            'province',
            'categories',
            'services',
            'portfolios.medias',
            'portfolios.category',
            'workingHours',
            'testimonials' => fn($q) => $q->where('is_hidden', false),
        ]);

        if (in_array($statusFilter, ['pending', 'menunggu'])) {
            $query->where('status_verifikasi', 'menunggu');
        } elseif ($statusFilter === 'pending_storefront') {
            $query->where('status_verifikasi', 'terverifikasi')
                  ->where('status_etalase', 'menunggu');
        } elseif ($statusFilter === 'setup_storefront') {
            $query->where('status_verifikasi', 'terverifikasi')
                  ->where('status_etalase', 'belum_diajukan');
        } elseif ($statusFilter === 'published') {
            $query->published();
        } elseif (in_array($statusFilter, ['verified', 'terverifikasi'])) {
            $query->where('status_verifikasi', 'terverifikasi');
        } elseif (in_array($statusFilter, ['rejected', 'ditolak'])) {
            $query->where(function ($q) {
                $q->where('status_verifikasi', 'ditolak')
                  ->orWhere('status_etalase', 'ditolak');
            });
        }

        if ($categoryFilter !== 'all') {
            $query->whereHas('categories', function($q) use ($categoryFilter) {
                $q->where('categories.id', $categoryFilter);
            });
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('deskripsi_bio', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('city', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($sort === 'name_asc') {
            $query->orderBy('nama', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $photographers = $query->paginate($perPage)->withQueryString();
        $categories = Category::all();

        // Metrik Ringkasan Status Pendaftaran & Tayang Etalase
        $totalStudios = RolePhotographer::count();
        $totalPublished = RolePhotographer::published()->count();
        $totalVerified = RolePhotographer::where('status_verifikasi', 'terverifikasi')->count();
        $totalPendingProfile = RolePhotographer::where('status_verifikasi', 'menunggu')->count();
        $totalPendingStorefront = RolePhotographer::where('status_verifikasi', 'terverifikasi')->where('status_etalase', 'menunggu')->count();
        $totalSetupStorefront = RolePhotographer::where('status_verifikasi', 'terverifikasi')->where('status_etalase', 'belum_diajukan')->count();
        $totalPending = $totalPendingProfile + $totalPendingStorefront;
        $totalRejected = RolePhotographer::where(function ($q) {
            $q->where('status_verifikasi', 'ditolak')
              ->orWhere('status_etalase', 'ditolak');
        })->count();

        return view('admin.photographers.index', compact(
            'photographers',
            'categories',
            'search',
            'statusFilter',
            'categoryFilter',
            'sort',
            'totalStudios',
            'totalPublished',
            'totalVerified',
            'totalPendingProfile',
            'totalPendingStorefront',
            'totalSetupStorefront',
            'totalPending',
            'totalRejected'
        ));
    }

    /**
     * Tampilkan Detail Audit & Verifikasi Registrasi Mitra Fotografer.
     */
    public function show($id)
    {
        $photographer = RolePhotographer::with([
            'user',
            'province',
            'city',
            'categories',
            'services.details',
            'portfolios.medias',
            'portfolios.category',
            'workingHours',
            'testimonials.client.user'
        ])->findOrFail($id);

        $missingFields = $photographer->getMissingProfileFields();
        $completionPercentage = $photographer->getProfileCompletionPercentage();
        $isComplete = $photographer->isProfileComplete();
        $storefrontChecklist = $photographer->getStorefrontChecklist();

        return view('admin.photographers.show', compact(
            'photographer',
            'missingFields',
            'completionPercentage',
            'isComplete',
            'storefrontChecklist'
        ));
    }

    /**
     * Setujui / Batalkan Verifikasi Fotografer.
     */
    public function toggleVerification(Request $request, $id)
    {
        $photographer = RolePhotographer::with(['user', 'categories'])->findOrFail($id);
        $wasVerified = ($photographer->status_verifikasi === 'terverifikasi');
        $newVerified = !$wasVerified;

        if ($newVerified && $photographer->status_verifikasi === 'ditolak') {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'profile'])
                ->with('error', 'Pendaftaran yang ditolak hanya dapat diverifikasi setelah fotografer memperbarui profil.');
        }

        if ($newVerified && !$photographer->isProfileComplete()) {
            $missingList = implode(', ', array_values($photographer->getMissingProfileFields()));
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'profile'])
                ->with('error', "Profil belum lengkap. Lengkapi terlebih dahulu: {$missingList}.");
        }

        $updatePayload = [
            'status_verifikasi' => $newVerified ? 'terverifikasi' : 'menunggu',
            'is_verified' => $newVerified,
            'catatan_penolakan' => null,
        ];
        if (!$newVerified) {
            $updatePayload['status_etalase'] = 'belum_diajukan';
        }
        $photographer->update($updatePayload);

        $statusText = $newVerified ? 'diverifikasi' : 'dibatalkan verifikasinya';

        ActivityLog::record(
            'photographer_verified',
            "Admin mengubah status verifikasi '{$photographer->nama}' menjadi: {$statusText}",
            $photographer,
            ['status_verifikasi' => $photographer->status_verifikasi]
        );

        // Notifikasi In-App ke Fotografer
        if ($photographer->id_user) {
            $notifTitle = $newVerified ? 'Profil Mitra Terverifikasi' : 'Status Verifikasi Dinonaktifkan';
            $notifMsg = $newVerified
                ? "Selamat! Profil akun '{$photographer->nama}' telah diverifikasi Admin. Silakan lengkapi paket layanan, portofolio, dan jadwal untuk pengajuan tayang etalase."
                : "Status verifikasi akun '{$photographer->nama}' telah dinonaktifkan oleh Admin.";

            Notification::send(
                $photographer->id_user,
                $notifTitle,
                $notifMsg,
                'photographer_verified',
                url('/photographer/dashboard')
            );
        }

        return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'profile'])
            ->with('success', "Status mitra '{$photographer->nama}' berhasil {$statusText}.");
    }

    /**
     * Setujui Penayangan Etalase Publik Fotografer (Tahap 2).
     */
    public function approveStorefront($id)
    {
        $photographer = RolePhotographer::findOrFail($id);

        if (!$photographer->isVerified() || !$photographer->isProfileComplete()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Profil fotografer harus lengkap dan terverifikasi Admin sebelum menyetujui tayang etalase.');
        }

        if ($photographer->isStorefrontApproved()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('info', "Etalase '{$photographer->nama}' sudah disetujui tayang.");
        }

        if ($photographer->isStorefrontRejected()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Etalase yang ditolak hanya dapat disetujui setelah fotografer mengajukan ulang tayang.');
        }

        if (!$photographer->isStorefrontPending()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Etalase hanya dapat disetujui setelah fotografer mengajukan tayang.');
        }

        $checklist = $photographer->getStorefrontChecklist();
        if (!$checklist['is_ready']) {
            $missingText = implode(', ', $checklist['missing_labels']);
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', "Syarat tayang etalase belum lengkap: {$missingText}.");
        }

        $photographer->update([
            'status_etalase' => 'disetujui',
            'catatan_penolakan_etalase' => null,
            'etalase_disetujui_at' => now(),
        ]);

        ActivityLog::record(
            'photographer_storefront_approved',
            "Admin menyetujui tayang etalase publik untuk '{$photographer->nama}'.",
            $photographer,
            ['status_etalase' => 'disetujui']
        );

        if ($photographer->id_user) {
            Notification::send(
                $photographer->id_user,
                'Etalase Tayang Disetujui',
                "Selamat! Etalase Anda '{$photographer->nama}' telah disetujui Admin dan kini resmi tayang di katalog publik LensMatch.",
                'storefront_approved',
                url('/photographer/dashboard')
            );
        }

        return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
            ->with('success', "Etalase '{$photographer->nama}' berhasil disetujui tayang di katalog publik.");
    }

    /**
     * Tolak Pengajuan Tayang Etalase Fotografer (Tahap 2) dengan Catatan.
     */
    public function rejectStorefront(Request $request, $id)
    {
        $photographer = RolePhotographer::findOrFail($id);

        if (!$photographer->isVerified()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Profil fotografer harus terverifikasi sebelum menolak etalase.');
        }

        if ($photographer->isStorefrontRejected()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Pengajuan etalase ini sudah ditolak.');
        }

        if (!in_array($photographer->status_etalase, ['menunggu', 'disetujui'], true)) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Etalase hanya dapat ditolak setelah fotografer mengajukan tayang.');
        }

        $request->validate([
            'catatan_penolakan_etalase' => 'required|string|min:5|max:1000',
        ], [
            'catatan_penolakan_etalase.required' => 'Catatan alasan penolakan etalase wajib diisi.',
            'catatan_penolakan_etalase.min' => 'Catatan alasan penolakan etalase minimal 5 karakter.',
        ]);

        $photographer->update([
            'status_etalase' => 'ditolak',
            'catatan_penolakan_etalase' => trim($request->catatan_penolakan_etalase),
        ]);

        ActivityLog::record(
            'photographer_storefront_rejected',
            "Admin menolak pengajuan tayang etalase '{$photographer->nama}'. Catatan: {$photographer->catatan_penolakan_etalase}",
            $photographer,
            ['catatan_penolakan_etalase' => $photographer->catatan_penolakan_etalase]
        );

        if ($photographer->id_user) {
            Notification::send(
                $photographer->id_user,
                'Pengajuan Etalase Ditolak',
                "Pengajuan tayang etalase Anda perlu diperbaiki. Catatan Admin: {$photographer->catatan_penolakan_etalase}",
                'storefront_rejected',
                url('/photographer/dashboard')
            );
        }

        return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
            ->with('active_tab', 'storefront')
            ->with('success', "Pengajuan etalase '{$photographer->nama}' ditolak dengan catatan.");
    }

    /**
     * Nonaktifkan Tayang Etalase Publik Fotografer (Tahap 2).
     */
    public function revokeStorefront($id)
    {
        $photographer = RolePhotographer::findOrFail($id);

        if (!$photographer->isStorefrontApproved()) {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
                ->with('active_tab', 'storefront')
                ->with('error', 'Hanya etalase yang sedang tayang yang dapat dibatalkan.');
        }

        $photographer->update([
            'status_etalase' => 'belum_diajukan',
        ]);

        ActivityLog::record(
            'photographer_storefront_revoked',
            "Admin menonaktifkan tayang etalase publik untuk '{$photographer->nama}'.",
            $photographer,
            ['status_etalase' => 'belum_diajukan']
        );

        if ($photographer->id_user) {
            Notification::send(
                $photographer->id_user,
                'Tayang Etalase Dinonaktifkan',
                "Penayangan etalase '{$photographer->nama}' di katalog publik dinonaktifkan sementara oleh Admin.",
                'storefront_revoked',
                url('/photographer/dashboard')
            );
        }

        return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'storefront'])
            ->with('active_tab', 'storefront')
            ->with('success', "Penayangan etalase '{$photographer->nama}' berhasil dinonaktifkan.");
    }

    /**
     * Tolak Pendaftaran Mitra dengan Catatan Perbaikan.
     */
    public function reject(Request $request, $id)
    {
        $photographer = RolePhotographer::findOrFail($id);

        if ($photographer->status_verifikasi === 'ditolak') {
            return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'profile'])
                ->with('error', 'Pendaftaran mitra ini sudah ditolak.');
        }

        $request->validate([
            'catatan_penolakan' => 'required|string|min:5|max:1000',
        ], [
            'catatan_penolakan.required' => 'Catatan alasan penolakan wajib diisi.',
            'catatan_penolakan.min' => 'Catatan alasan penolakan minimal 5 karakter.',
        ]);

        $photographer->update([
            'status_verifikasi' => 'ditolak',
            'status_etalase' => 'belum_diajukan',
            'is_verified' => false,
            'catatan_penolakan' => trim($request->catatan_penolakan),
        ]);

        ActivityLog::record(
            'photographer_rejected',
            "Admin menolak pendaftaran mitra '{$photographer->nama}'. Catatan: {$photographer->catatan_penolakan}",
            $photographer,
            ['catatan_penolakan' => $photographer->catatan_penolakan]
        );

        // Notifikasi In-App ke Fotografer
        if ($photographer->id_user) {
            Notification::send(
                $photographer->id_user,
                'Pendaftaran Mitra Ditolak',
                "Pendaftaran Anda belum dapat disetujui. Catatan: {$photographer->catatan_penolakan}. Silakan perbaiki data profil Anda.",
                'photographer_rejected',
                url('/photographer/profile')
            );
        }

        return redirect()->route('admin.photographers.show', ['id' => $id, 'tab' => 'profile'])
            ->with('success', "Pendaftaran mitra '{$photographer->nama}' berhasil ditolak dengan catatan.");
    }

    /**
     * Hapus Mitra Fotografer & Akun Terkait dengan Kategori & Alasan Pelanggaran.
     */
    public function destroy(Request $request, $id)
    {
        $request->validate([
            'kategori_penghapusan' => 'required|string|max:100',
            'alasan_penghapusan' => 'required|string|min:5|max:1000',
        ], [
            'kategori_penghapusan.required' => 'Kategori pelanggaran wajib dipilih.',
            'alasan_penghapusan.required' => 'Deskripsi alasan penghapusan wajib diisi.',
            'alasan_penghapusan.min' => 'Deskripsi alasan penghapusan minimal 5 karakter.',
        ]);

        $photographer = RolePhotographer::findOrFail($id);

        $hasActiveOrUnsettled = Contract::where('id_photographer', $photographer->id)
            ->where(function ($q) {
                $q->whereIn('status_contract', ['draft', 'approved', 'pending_payment', 'active'])
                  ->orWhereIn('status_payout', ['holding', 'ready']);
            })
            ->exists();

        if ($hasActiveOrUnsettled) {
            return redirect()->back()->with('error', "Fotografer '{$photographer->nama}' tidak dapat dihapus karena masih memiliki pesanan sesi aktif atau dana pembayaran yang belum diselesaikan (payout).");
        }

        $user = $photographer->user;

        $hasPaidHistory = Contract::where('id_photographer', $photographer->id)->where('status_payout', 'paid')->exists();
        $hasElearning = $user ? \App\Models\ElearningTransaction::where('id_user', $user->id)->exists() : false;
        $hasContest = $user ? \App\Models\ContestRegistration::where('id_user', $user->id)->exists() : false;

        if ($hasPaidHistory || $hasElearning || $hasContest) {
            return redirect()->back()->with('error', "Fotografer '{$photographer->nama}' tidak dapat dihapus karena memiliki riwayat transaksi finansial yang sah (payout sesi foto, kursus e-learning, atau pendaftaran lomba). Anda dapat menggunakan fitur 'Cabut Etalase' atau 'Bekukan Akun' untuk menonaktifkannya demi kepatuhan audit keuangan.");
        }

        // Simpan alasan sebelum soft delete
        $photographer->update([
            'kategori_penghapusan' => $request->kategori_penghapusan,
            'alasan_penghapusan' => trim($request->alasan_penghapusan),
        ]);

        ActivityLog::record(
            'photographer_deleted',
            "Admin menghapus fotografer '{$photographer->nama}' karena pelanggaran: [{$request->kategori_penghapusan}] - {$request->alasan_penghapusan}",
            $photographer,
            [
                'kategori_penghapusan' => $request->kategori_penghapusan,
                'alasan_penghapusan' => $request->alasan_penghapusan,
            ]
        );

        $photographer->delete();
        if ($user) {
            $user->delete();
        }

        return redirect()->route('admin.photographers')->with('success', "Fotografer '{$photographer->nama}' berhasil dihapus.");
    }
}
