<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Tampilkan Dashboard Moderasi Ulasan & Rating Admin.
     */
    public function index(Request $request)
    {
        $search = $request->query('search', '');
        $ratingFilter = $request->query('rating', 'all');
        $statusFilter = $request->query('status', 'all');
        $sort = $request->query('sort', 'latest');

        $query = Testimonial::with(['client.user', 'photographer.user']);

        if ($ratingFilter && $ratingFilter !== 'all') {
            if ($ratingFilter === '5') {
                $query->where('rating', 5);
            } elseif ($ratingFilter === '4') {
                $query->where('rating', 4);
            } elseif ($ratingFilter === 'low') {
                $query->where('rating', '<=', 3);
            }
        }

        if ($statusFilter === 'published') {
            $query->where('is_hidden', false);
        } elseif ($statusFilter === 'hidden') {
            $query->where('is_hidden', true);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('deskripsi_review', 'like', "%{$search}%")
                  ->orWhereHas('client', function ($cq) use ($search) {
                      $cq->where('nama', 'like', "%{$search}%");
                  })
                  ->orWhereHas('photographer', function ($pq) use ($search) {
                      $pq->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($sort === 'oldest') {
            $query->orderBy('created_at', 'asc');
        } elseif ($sort === 'highest_rating') {
            $query->orderBy('rating', 'desc')->orderBy('created_at', 'desc');
        } elseif ($sort === 'lowest_rating') {
            $query->orderBy('rating', 'asc')->orderBy('created_at', 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 20, 50, 100])) $perPage = 10;
        $reviews = $query->paginate($perPage)->withQueryString();

        $totalReviews = Testimonial::count();
        $avgRating = $totalReviews > 0 ? number_format(Testimonial::avg('rating'), 1) : '-';
        $fiveStarReviews = Testimonial::where('rating', 5)->count();
        $hiddenReviews = Testimonial::where('is_hidden', true)->count();

        return view('admin.reviews.index', compact(
            'reviews', 'search', 'ratingFilter', 'statusFilter', 'sort',
            'totalReviews', 'avgRating', 'fiveStarReviews', 'hiddenReviews'
        ));
    }

    /**
     * Toggle Status Sembunyikan / Publikasikan Ulasan.
     */
    public function toggleHide(Request $request, $id)
    {
        $review = Testimonial::findOrFail($id);
        $newStatus = !$review->is_hidden;
        $review->update(['is_hidden' => $newStatus]);

        $statusText = $newStatus ? 'disembunyikan dari publikasi' : 'dipublikasikan kembali';

        return redirect()->back()->with('success', "Status ulasan berhasil {$statusText}.");
    }

    /**
     * Hapus Ulasan Testimoni Spam.
     */
    public function destroy($id)
    {
        $review = Testimonial::findOrFail($id);
        $review->delete();

        return redirect()->back()->with('success', 'Ulasan testimoni berhasil dihapus.');
    }
}