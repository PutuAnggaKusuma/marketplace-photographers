<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Notification;
use App\Models\RoleClient;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Simpan Ulasan & Rating Baru dari Klien.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->guest(route('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $client = RoleClient::where('id_user', $user->id)->first();
        if (!$client) {
            return redirect()->back()->with('error', 'Hanya akun Klien yang dapat memberikan ulasan.');
        }

        $request->validate([
            'id_contract' => 'required|exists:contracts,id',
            'rating' => 'required|integer|min:1|max:5',
            'deskripsi_review' => 'required|string|min:5|max:1000',
        ], [
            'rating.required' => 'Silakan pilih bintang rating (1 - 5).',
            'deskripsi_review.required' => 'Tuliskan ulasan testimoni Anda.',
            'deskripsi_review.min' => 'Ulasan minimal 5 karakter.',
        ]);

        $txResult = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $client) {
            $contract = Contract::with(['bookingDetail', 'photographer'])
                ->where('id', $request->id_contract)
                ->lockForUpdate()
                ->firstOrFail();

            // Verifikasi kepemilikan kontrak
            if ((int) $contract->id_client !== (int) $client->id) {
                return ['error' => 'Anda tidak memiliki akses untuk mengulas pesanan ini.'];
            }

            // Verifikasi status selesai dan telah divalidasi klien (Rule #90)
            if ($contract->status_contract !== 'completed' || !$contract->is_validated_client) {
                return ['error' => 'Ulasan hanya dapat diberikan setelah Anda memeriksa dan menyetujui hasil foto.'];
            }

            // Check if already reviewed
            $existing = Testimonial::where('id_contract', $contract->id)
                ->lockForUpdate()
                ->first();
            if ($existing) {
                return ['error' => 'Anda sudah memberikan ulasan untuk pesanan ini.'];
            }

            Testimonial::create([
                'id_client' => $client->id,
                'id_photographer' => $contract->id_photographer,
                'id_contract' => $contract->id,
                'rating' => (int) $request->rating,
                'deskripsi_review' => trim($request->deskripsi_review),
            ]);

            return ['contract' => $contract];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        $contract = $txResult['contract'];

        // Kirim Notifikasi in-app ke Fotografer
        if ($contract->photographer && $contract->photographer->id_user) {
            Notification::create([
                'id_user' => $contract->photographer->id_user,
                'type' => 'new_review',
                'title' => 'Ulasan Baru Diterima',
                'message' => "Klien {$client->nama} memberikan ulasan ({$request->rating}/5 bintang) untuk sesi KTRK-" . str_pad($contract->id, 5, '0', STR_PAD_LEFT) . ".",
                'data' => [
                    'contract_id' => $contract->id,
                    'url' => route('photographer.bookings'),
                ],
                'is_read' => false,
            ]);
        }

        return redirect()->back()->with('success', 'Terima kasih! Ulasan dan rating Anda berhasil disimpan.');
    }

    /**
     * Perbarui Ulasan & Rating yang Sudah Ada.
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->guest(route('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $client = RoleClient::where('id_user', $user->id)->first();
        if (!$client) {
            return redirect()->back()->with('error', 'Hanya akun Klien yang dapat memperbarui ulasan.');
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'deskripsi_review' => 'required|string|min:5|max:1000',
        ], [
            'rating.required' => 'Silakan pilih bintang rating (1 - 5).',
            'deskripsi_review.required' => 'Tuliskan ulasan testimoni Anda.',
            'deskripsi_review.min' => 'Ulasan minimal 5 karakter.',
        ]);

        $testimonial = Testimonial::where('id', $id)
            ->where('id_client', $client->id)
            ->firstOrFail();

        $testimonial->update([
            'rating' => (int) $request->rating,
            'deskripsi_review' => trim($request->deskripsi_review),
        ]);

        return redirect()->back()->with('success', 'Ulasan dan rating Anda berhasil diperbarui.');
    }

    /**
     * Hapus Ulasan & Rating Klien.
     */
    public function destroy($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->guest(route('login'))->with('error', 'Silakan login terlebih dahulu.');
        }

        $client = RoleClient::where('id_user', $user->id)->first();
        if (!$client) {
            return redirect()->back()->with('error', 'Hanya akun Klien yang dapat menghapus ulasan.');
        }

        $testimonial = Testimonial::where('id', $id)
            ->where('id_client', $client->id)
            ->firstOrFail();

        $testimonial->delete();

        return redirect()->back()->with('success', 'Ulasan Anda berhasil dihapus.');
    }
}