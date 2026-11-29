<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'categories';

    protected $fillable = [
        'nama_kategori',
        'slug',
        'deskripsi',
        'icon_url',
    ];

    protected static function booted()
    {
        static::deleting(function ($category) {
            if (!$category->isForceDeleting()) {
                $category->nama_kategori = $category->nama_kategori . ' [deleted-' . $category->id . ']';
                $category->slug = $category->slug . '-deleted-' . $category->id;
                $category->saveQuietly();
            }
        });
    }

    public function photographers()
    {
        return $this->belongsToMany(RolePhotographer::class, 'photographer_categories', 'id_category', 'id_photographer');
    }

    public function portfolios()
    {
        return $this->hasMany(PhotographerPortfolio::class, 'id_kategori');
    }

    /**
     * Ambil daftar kategori terurut dinamis berdasarkan jumlah reservasi aktif/selesai,
     * dengan fallback jumlah fotografer terpublish terbanyak.
     */
    public static function popularOrdered(): Collection
    {
        $bookingCounts = DB::table('contracts')
            ->join('photographer_categories', 'contracts.id_photographer', '=', 'photographer_categories.id_photographer')
            ->whereNull('contracts.deleted_at')
            ->whereIn('contracts.status_contract', ['active', 'completed'])
            ->groupBy('photographer_categories.id_category')
            ->selectRaw('photographer_categories.id_category, COUNT(DISTINCT contracts.id) as total')
            ->pluck('total', 'id_category');

        $categories = static::withCount([
            'photographers as published_photographers_count' => fn($q) => $q->published(),
        ])->get();

        foreach ($categories as $cat) {
            $cat->setAttribute('bookings_count', (int) ($bookingCounts[$cat->id] ?? 0));
        }

        return $categories->sort(function ($a, $b) {
            $cmpBookings = ($b->bookings_count ?? 0) <=> ($a->bookings_count ?? 0);
            if ($cmpBookings !== 0) {
                return $cmpBookings;
            }
            $cmpPhotos = ($b->published_photographers_count ?? 0) <=> ($a->published_photographers_count ?? 0);
            if ($cmpPhotos !== 0) {
                return $cmpPhotos;
            }
            return $a->id <=> $b->id;
        })->values();
    }
}