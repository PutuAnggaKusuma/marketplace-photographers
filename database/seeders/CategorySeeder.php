<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'nama_kategori' => 'Travel & Liburan',
                'slug'          => 'vacation-travel',
                'deskripsi'     => 'Dokumentasi perjalanan wisata, liburan keluarga, dan eksplorasi destinasi.',
                'icon_url'      => asset('images/beranda/travel-4.jpg'),
            ],
            [
                'nama_kategori' => 'Keluarga',
                'slug'          => 'family-gathering',
                'deskripsi'     => 'Sesi foto hangat bersama keluarga di rumah atau ruang terbuka.',
                'icon_url'      => asset('images/beranda/familiy-2.jpg'),
            ],
            [
                'nama_kategori' => 'Pernikahan & Prewedding',
                'slug'          => 'wedding-prewedding',
                'deskripsi'     => 'Dokumentasi akad, resepsi pernikahan, dan sesi prewedding.',
                'icon_url'      => asset('images/beranda/wedding-3.jpg'),
            ],
            [
                'nama_kategori' => 'Wisuda',
                'slug'          => 'graduation-wisuda',
                'deskripsi'     => 'Abadikan momen kelulusan bersama keluarga dan sahabat di kampus.',
                'icon_url'      => asset('images/beranda/graduation-5.jpg'),
            ],
            [
                'nama_kategori' => 'Bayi & Maternity',
                'slug'          => 'maternity-newborn',
                'deskripsi'     => 'Potret kehamilan dan momen awal buah hati secara lembut dan aman.',
                'icon_url'      => asset('images/beranda/born-1.jpg'),
            ],
            [
                'nama_kategori' => 'Acara & Konser',
                'slug'          => 'event-concert',
                'deskripsi'     => 'Liputan konser musik, seminar, peluncuran produk, dan acara perusahaan.',
                'icon_url'      => asset('images/cari-fotografers/concert-moments.jpg'),
            ],
            [
                'nama_kategori' => 'Produk & Kuliner',
                'slug'          => 'commercial-product',
                'deskripsi'     => 'Foto katalog produk komersial, makanan, dan kebutuhan promosi merek.',
                'icon_url'      => asset('images/cari-fotografers/food-main.jpg'),
            ],
            [
                'nama_kategori' => 'Potret Studio',
                'slug'          => 'studio-portrait',
                'deskripsi'     => 'Sesi potret personal, profil profesional, dan foto studio dengan tata cahaya terarah.',
                'icon_url'      => asset('images/e-learning/lighting-portrait.jpg'),
            ],
        ];

        foreach ($categories as $cat) {
            DB::table('categories')->updateOrInsert(
                ['slug' => $cat['slug']],
                [
                    'nama_kategori' => $cat['nama_kategori'],
                    'deskripsi'     => $cat['deskripsi'],
                    'icon_url'      => $cat['icon_url'],
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]
            );
        }
    }
}
