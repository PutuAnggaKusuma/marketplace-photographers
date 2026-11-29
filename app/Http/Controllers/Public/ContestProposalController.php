<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\PhotoContest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ContestProposalController extends Controller
{
    public const CONTEST_CATEGORIES = [
        'Landscape',
        'Street Photography',
        'Portrait',
        'Budaya',
        'Wildlife',
        'Arsitektur',
        'Jurnalistik',
        'Komersial',
    ];

    /**
     * Tampilkan formulir pengajuan lomba foto baru mandiri.
     */
    public function create()
    {
        $contestCategories = array_merge(self::CONTEST_CATEGORIES, ['Lainnya']);
        return view('public.contests.propose', compact('contestCategories'));
    }

    /**
     * Tampilkan formulir revisi pengajuan lomba milik user (jika ditolak atau masih pending review).
     */
    public function edit($id)
    {
        $contest = PhotoContest::where('user_id', Auth::id())->findOrFail($id);

        if (!in_array($contest->status, ['ditolak', 'pending_review'])) {
            return redirect()->route('public.contests.propose.history')
                ->with('error', 'Pengajuan lomba yang sudah tayang tidak dapat diedit lewat formulir pengajuan.');
        }

        $contestCategories = array_merge(self::CONTEST_CATEGORIES, ['Lainnya']);
        return view('public.contests.propose', compact('contest', 'contestCategories'));
    }

    /**
     * Simpan pengajuan lomba foto baru dengan status pending_review.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $validated = $this->validateProposalRequest($request);
        if ($validated instanceof \Illuminate\Http\RedirectResponse) {
            return $validated;
        }

        $adminRole = DB::table('role_admins')->first();
        $adminId = $adminRole ? $adminRole->id : null;

        $attributes = $this->buildProposalAttributes($request, $validated['finalKategori']);
        $attributes['id_admin'] = $adminId;
        $attributes['user_id'] = $user->id;
        $attributes['status'] = 'pending_review';
        $attributes['catatan_admin'] = null;
        $attributes['view_count'] = 0;

        $contest = PhotoContest::create($attributes);

        $this->notifyAdminsOfProposal($user, $contest, false);

        return redirect()->route('public.contests.propose.history')->with('success', 'Pengajuan event lomba foto berhasil dikirim dan menunggu verifikasi Tim Admin.');
    }

    /**
     * Simpan revisi pengajuan lomba yang ditolak/pending dan ajukan ulang ke Admin.
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $contest = PhotoContest::where('user_id', $user->id)->findOrFail($id);

        if (!in_array($contest->status, ['ditolak', 'pending_review'])) {
            return redirect()->route('public.contests.propose.history')
                ->with('error', 'Pengajuan lomba yang sudah disetujui tidak dapat diubah dari halaman ini.');
        }

        $validated = $this->validateProposalRequest($request);
        if ($validated instanceof \Illuminate\Http\RedirectResponse) {
            return $validated;
        }

        $attributes = $this->buildProposalAttributes($request, $validated['finalKategori'], $contest->banner_url);
        $attributes['status'] = 'pending_review';
        $attributes['catatan_admin'] = null;

        $contest->update($attributes);

        $this->notifyAdminsOfProposal($user, $contest, true);

        return redirect()->route('public.contests.propose.history')->with('success', 'Revisi pengajuan lomba berhasil dikirim ulang dan menunggu verifikasi Tim Admin.');
    }

    /**
     * Tampilkan riwayat lomba foto yang diajukan oleh pengguna yang sedang login.
     */
    public function myProposals()
    {
        $user = Auth::user();

        $proposals = PhotoContest::withCount(['submissions', 'registrations'])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('public.contests.my-proposals', compact('proposals'));
    }

    private function validateProposalRequest(Request $request)
    {
        $request->validate([
            'judul_lomba' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'kategori_custom' => 'nullable|required_if:kategori,Lainnya|string|min:3|max:100',
            'penyelenggara' => 'required|string|max:255',
            'hadiah' => 'required|string|max:100',
            'fee_type' => 'required|in:gratis,berbayar',
            'biaya_pendaftaran' => 'nullable|required_if:fee_type,berbayar|numeric|min:10000|max:50000000',
            'bank_name' => 'nullable|required_if:fee_type,berbayar|string|max:100',
            'bank_account_number' => 'nullable|required_if:fee_type,berbayar|string|max:50',
            'bank_account_holder' => 'nullable|required_if:fee_type,berbayar|string|max:100',
            'max_submissions' => 'required|integer|min:1|max:5',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after:start_date',
            'registration_start' => 'required|date|after_or_equal:start_date',
            'registration_end' => 'required|date|after:registration_start',
            'submission_start' => 'required|date|after:registration_end',
            'submission_end' => 'required|date|after:submission_start',
            'judging_start' => 'required|date|after:submission_end',
            'judging_end' => 'required|date|after:judging_start',
            'announcement_date' => 'required|date|after:judging_end|before_or_equal:end_date',
            'deskrpisi_lomba' => 'required|string|min:30',
            'syarat_ketentuan' => 'required|string|min:30',
            'banner_file' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'banner_url' => 'nullable|url',
        ], [
            'judul_lomba.required' => 'Judul lomba wajib diisi.',
            'kategori.required' => 'Pilih salah satu kategori lomba.',
            'kategori_custom.required_if' => 'Kategori lomba kustom wajib diisi.',
            'kategori_custom.min' => 'Kategori lomba kustom minimal 3 karakter.',
            'kategori_custom.max' => 'Kategori lomba kustom maksimal 100 karakter.',
            'penyelenggara.required' => 'Nama penyelenggara wajib diisi.',
            'hadiah.required' => 'Informasi total hadiah wajib dicantumkan.',
            'biaya_pendaftaran.required_if' => 'Nominal biaya pendaftaran wajib diisi.',
            'biaya_pendaftaran.min' => 'Biaya pendaftaran minimal Rp 10.000.',
            'bank_name.required_if' => 'Nama bank pencairan wajib diisi.',
            'bank_account_number.required_if' => 'Nomor rekening pencairan wajib diisi.',
            'bank_account_holder.required_if' => 'Nama pemilik rekening wajib diisi.',
            'max_submissions.required' => 'Batas maksimal karya wajib diisi.',
            'start_date.required' => 'Tanggal mulai event wajib diisi.',
            'start_date.after_or_equal' => 'Tanggal mulai event minimal hari ini.',
            'end_date.required' => 'Tanggal selesai event wajib diisi.',
            'end_date.after' => 'Tanggal selesai event harus setelah tanggal mulai event.',
            'registration_start.required' => 'Tanggal mulai pendaftaran wajib diisi.',
            'registration_start.after_or_equal' => 'Tanggal mulai pendaftaran minimal sama dengan tanggal mulai event.',
            'registration_end.required' => 'Tanggal tutup pendaftaran wajib diisi.',
            'registration_end.after' => 'Tanggal tutup pendaftaran harus setelah tanggal mulai pendaftaran.',
            'submission_start.required' => 'Tanggal mulai submisi karya wajib diisi.',
            'submission_start.after' => 'Tanggal mulai submisi harus setelah pendaftaran ditutup (tidak boleh beririsan).',
            'submission_end.required' => 'Tanggal batas akhir submisi wajib diisi.',
            'submission_end.after' => 'Tanggal batas akhir submisi harus setelah tanggal mulai submisi.',
            'judging_start.required' => 'Tanggal mulai penjurian wajib diisi.',
            'judging_start.after' => 'Tanggal mulai penjurian harus setelah submisi karya ditutup.',
            'judging_end.required' => 'Tanggal selesai penjurian wajib diisi.',
            'judging_end.after' => 'Tanggal selesai penjurian harus setelah tanggal mulai penjurian.',
            'announcement_date.required' => 'Tanggal pengumuman pemenang wajib diisi.',
            'announcement_date.after' => 'Tanggal pengumuman harus setelah penjurian selesai.',
            'announcement_date.before_or_equal' => 'Tanggal pengumuman tidak boleh melewati tanggal selesai event.',
            'deskrpisi_lomba.required' => 'Deskripsi konsep dan tema lomba wajib diisi.',
            'deskrpisi_lomba.min' => 'Deskripsi lomba minimal 30 karakter agar informatif.',
            'syarat_ketentuan.required' => 'Syarat dan ketentuan lomba wajib dicantumkan.',
            'syarat_ketentuan.min' => 'Syarat dan ketentuan minimal 30 karakter.',
            'banner_file.image' => 'File banner harus berupa gambar.',
            'banner_file.mimes' => 'Format file banner harus JPG, PNG, atau WEBP.',
            'banner_file.max' => 'Ukuran file banner maksimal 5 MB.',
        ]);

        $finalKategori = $request->kategori === 'Lainnya'
            ? trim((string) $request->kategori_custom)
            : $request->kategori;

        if ($request->kategori === 'Lainnya') {
            $reserved = array_map('mb_strtolower', array_merge(self::CONTEST_CATEGORIES, ['Lainnya']));
            if (in_array(mb_strtolower($finalKategori), $reserved, true)) {
                return back()
                    ->withErrors(['kategori_custom' => 'Kategori ini sudah tersedia di pilihan. Silakan pilih langsung dari daftar.'])
                    ->withInput();
            }
        }

        return ['finalKategori' => $finalKategori];
    }

    private function buildProposalAttributes(Request $request, string $finalKategori, ?string $existingBannerUrl = null): array
    {
        $bannerUrl = $request->filled('banner_url') ? $request->banner_url : $existingBannerUrl;
        if ($request->hasFile('banner_file')) {
            if ($existingBannerUrl && str_contains($existingBannerUrl, '/storage/contest_banners/')) {
                $oldPath = str_replace(asset('storage/'), '', $existingBannerUrl);
                Storage::disk('public')->delete(ltrim($oldPath, '/'));
            }
            $path = $request->file('banner_file')->store('contest_banners', 'public');
            $bannerUrl = asset('storage/' . $path);
        }

        $isPaid = $request->fee_type === 'berbayar';

        return [
            'judul_lomba' => $request->judul_lomba,
            'kategori' => $finalKategori,
            'penyelenggara' => $request->penyelenggara,
            'hadiah' => $request->hadiah,
            'biaya_pendaftaran' => $isPaid ? (float) $request->biaya_pendaftaran : 0,
            'bank_name' => $isPaid ? trim((string) $request->bank_name) : null,
            'bank_account_number' => $isPaid ? trim((string) $request->bank_account_number) : null,
            'bank_account_holder' => $isPaid ? trim((string) $request->bank_account_holder) : null,
            'payout_status' => $isPaid ? 'holding' : 'none',
            'max_submissions' => (int) $request->max_submissions,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'registration_start' => $request->registration_start,
            'registration_end' => $request->registration_end,
            'submission_start' => $request->submission_start,
            'submission_end' => $request->submission_end,
            'judging_start' => $request->judging_start,
            'judging_end' => $request->judging_end,
            'announcement_date' => $request->announcement_date,
            'banner_url' => $bannerUrl,
            'deskrpisi_lomba' => $request->deskrpisi_lomba,
            'syarat_ketentuan' => $request->syarat_ketentuan,
        ];
    }

    private function notifyAdminsOfProposal(User $user, PhotoContest $contest, bool $isRevision): void
    {
        $creatorName = $user->nama ?? $user->name ?? 'Pengguna';
        $admins = User::whereIn('role', ['admin', 'super_admin'])->get();
        $title = $isRevision ? 'Revisi Pengajuan Lomba Foto' : 'Pengajuan Lomba Foto Baru';
        $message = $isRevision
            ? "Pengguna {$creatorName} mengirim ulang revisi pengajuan lomba '{$contest->judul_lomba}'. Silakan review kembali."
            : "Pengguna {$creatorName} mengajukan event lomba baru: '{$contest->judul_lomba}'. Silakan review pengajuan ini.";

        foreach ($admins as $adm) {
            Notification::create([
                'id_user' => $adm->id,
                'type' => 'contest_proposal',
                'title' => $title,
                'message' => $message,
                'data' => [
                    'contest_id' => $contest->id,
                    'url' => route('admin.contests'),
                ],
                'is_read' => false,
            ]);
        }
    }
}
