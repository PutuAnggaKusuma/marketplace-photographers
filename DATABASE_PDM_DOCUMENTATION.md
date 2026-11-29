# Dokumentasi Physical Data Model (PDM) & Relasi Tabel (`db_marketplace_freelancers`)

Dokumen ini menjelaskan secara spesifik seluruh **48 tabel aktif** pada database `db_marketplace_freelancers`, meliputi nama tabel, daftar seluruh kolom (field asli dari migrasi final), tipe data, *Primary Key* (PK), *Foreign Key* (FK), *Unique Key* (UK), serta aturan relasi antar tabel.

Diagram visual interaktif bergaya Schema Designer tersedia pada berkas [DATABASE_PDM_DIAGRAM.html](file:///c:/Portofolio/LARAVEL/Marketplace%20Fotographers/marketplace_photographers/DATABASE_PDM_DIAGRAM.html).

---

## Ringkasan Daftar Tabel

| No | Nama Tabel | Jumlah Kolom | Jumlah Relasi FK | Deskripsi Singkat |
|---|---|---|---|---|
| 1 | `users` | 16 | 0 | Tabel induk seluruh pengguna sistem (Super Admin, Admin, Client, Fotografer) yang menyimpan kredensial login, role, status pembekuan, dan permintaan aktivasi. |
| 2 | `role_admins` | 9 | 1 | Profil detail untuk pengguna dengan role admin atau super_admin. |
| 3 | `role_clients` | 9 | 1 | Profil detail pelanggan (client) penyewa jasa fotografer. |
| 4 | `role_photographers` | 28 | 1 | Profil lengkap mitra fotografer termasuk domisili, rekening payout, status verifikasi profil (Tahap 1), dan status tayang etalase (Tahap 2). |
| 5 | `indonesia_provinces` | 6 | 0 | Data master 38 Provinsi Indonesia (package laravolt/indonesia). |
| 6 | `indonesia_cities` | 7 | 1 | Data master 514 Kabupaten/Kota Indonesia yang berelasi ke provinsi. |
| 7 | `indonesia_districts` | 7 | 1 | Data master Kecamatan Indonesia yang berelasi ke kota/kabupaten. |
| 8 | `indonesia_villages` | 7 | 1 | Data master Kelurahan/Desa Indonesia yang berelasi ke kecamatan. |
| 9 | `categories` | 8 | 0 | Master kategori spesialisasi fotografi (Wedding, Family, Graduation, dll.). |
| 10 | `photographer_categories` | 6 | 2 | Tabel pivot relasi many-to-many antara fotografer dan kategori spesialisasi. |
| 11 | `photographer_services` | 12 | 1 | Daftar paket layanan fotografi beserta tarif per jam, jeda spare time, dan opsi bypass 1 lokasi. |
| 12 | `service_details` | 7 | 1 | Rincian fitur/benefit yang termasuk dalam setiap paket layanan fotografer. |
| 13 | `photographer_portofolios` | 8 | 2 | Album karya portofolio fotografer yang terhubung ke kategori spesialisasi. |
| 14 | `portofolio_medias` | 6 | 1 | Berkas media/foto (minimal 4 foto per album) milik portofolio fotografer. |
| 15 | `photographer_availability` | 10 | 1 | Blokir jadwal manual (libur seharian atau tutup slot jam tertentu) oleh fotografer. |
| 16 | `photographer_working_hours` | 10 | 1 | Konfigurasi jam operasional mingguan (7 hari, Senin–Minggu) fotografer. |
| 17 | `photographer_faqs` | 8 | 1 | Daftar pertanyaan dan jawaban (FAQ) khusus yang dikelola fotografer. |
| 18 | `client_photographer_favorites` | 5 | 2 | Daftar fotografer favorit (bookmark) yang disimpan oleh client. |
| 19 | `contracts` | 19 | 2 | Tabel utama kontrak pemesanan jasa foto, menyimpan nilai transaksi, skema pembayaran (full/dp), biaya platform 10%, payout 90%, status kontrak, dan status escrow. |
| 20 | `contract_bookings` | 28 | 2 | Detail jadwal sesi pemotretan (tanggal, jam mulai/selesai, lokasi, koordinat peta, tautan galeri, serta pengajuan reschedule). |
| 21 | `contract_cancellations` | 7 | 1 | Catatan pembatalan kontrak beserta pihak pembatal, alasan, dan nominal refund. |
| 22 | `payments` | 12 | 1 | Catatan tagihan & transaksi pembayaran kontrak (transfer manual maupun Midtrans Snap, Full maupun DP & Pelunasan). |
| 23 | `payment_logs` | 6 | 1 | Log audit payload mentah dari webhook/callback payment gateway (Midtrans). |
| 24 | `testimonials` | 10 | 3 | Ulasan dan rating bintang dari client untuk fotografer setelah sesi selesai dan tervalidasi. |
| 25 | `photographer_client_reviews` | 11 | 3 | Penilaian balik dari fotografer terhadap performa client (ketepatan waktu, komunikasi, kerjasama). |
| 26 | `chat_bookings` | 6 | 2 | Thread/ruang percakapan real-time antara satu client dan satu fotografer. |
| 27 | `chat_custom_offers` | 18 | 4 | Penawaran khusus (custom offer) yang dikirim fotografer via chat untuk disetujui/ditolak client. |
| 28 | `chat_messages` | 16 | 3 | Pesan chat real-time (teks, lampiran gambar, balasan, status baca, edit, dan hapus). |
| 29 | `photo_contests` | 38 | 2 | Data event lomba foto (Official oleh Admin & Komunitas oleh Fotografer) termasuk jadwal tahapan, rekening penyelenggara, dan status payout. |
| 30 | `contest_medias` | 6 | 1 | Media banner/gambar pendukung lomba foto. |
| 31 | `contest_registrations` | 20 | 2 | Data pendaftaran peserta lomba foto beserta status pendaftaran dan status pembayaran biaya masuk. |
| 32 | `contest_participants` | 9 | 2 | Data partisipasi peserta pada skema lomba awal (submission karya peserta). |
| 33 | `contest_submissions` | 14 | 3 | Karya foto yang dikirimkan peserta terdaftar ke lomba beserta status penjurian, juara, atau diskualifikasi. |
| 34 | `elearnings` | 15 | 0 | Daftar kursus E-Learning fotografi (berbayar maupun gratis). |
| 35 | `elearning_modules` | 8 | 1 | Bab/modul kurikulum di dalam sebuah kursus E-Learning. |
| 36 | `elearning_lessons` | 15 | 2 | Materi pelajaran (video/teks/gambar) di dalam setiap modul E-Learning, termasuk opsi pratinjau gratis. |
| 37 | `elearning_transactions` | 12 | 2 | Transaksi pembelian kursus E-Learning beserta kode invoice, bukti transfer, dan status verifikasi. |
| 38 | `elearning_lesson_progress` | 8 | 3 | Pelacakan status penyelesaian per-lesson oleh masing-masing pengguna. |
| 39 | `e_learning_progress` | 9 | 2 | Rekapitulasi persentase progres belajar keseluruhan pengguna per kursus E-Learning. |
| 40 | `e_learning_materials` | 7 | 1 | Tabel materi E-Learning versi dasar (kompatibilitas skema awal). |
| 41 | `e_learning_medias` | 7 | 1 | Tabel media materi E-Learning versi dasar. |
| 42 | `forum_posts` | 10 | 1 | Postingan diskusi komunitas pada Forum beserta kategori, jumlah tayangan, dan jumlah suka. |
| 43 | `forum_post_medias` | 6 | 1 | Lampiran foto pada postingan Forum. |
| 44 | `forum_post_likes` | 5 | 2 | Tabel pivot pencatat user yang menyukai sebuah postingan Forum (anti-duplikasi like). |
| 45 | `forum_comments` | 11 | 3 | Komentar dan balasan bersarang (parent_id) pada postingan Forum. |
| 46 | `forum_comment_reports` | 8 | 2 | Laporan komentar tidak pantas dari pengguna untuk ditinjau Admin. |
| 47 | `activity_logs` | 9 | 1 | Jejak audit seluruh aktivitas penting sistem (booking, pembayaran, verifikasi, moderasi, auto-expire). |
| 48 | `notifications` | 11 | 1 | Notifikasi in-app untuk pengguna pada setiap perubahan status penting. |

---

## Tabel 1: `users`

Tabel induk seluruh pengguna sistem (Super Admin, Admin, Client, Fotografer) yang menyimpan kredensial login, role, status pembekuan, dan permintaan aktivasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `nama` | `varchar(255)` | Ya | `NULL` | - |
| 3 | `email` | `varchar(100)` | Tidak | `NULL` | **UK** |
| 4 | `email_verified_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `activation_requested_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `activation_request_note` | `text` | Ya | `NULL` | - |
| 7 | `password` | `varchar(255)` | Tidak | `NULL` | - |
| 8 | `role` | `enum('super_admin','admin','client','photographer')` | Tidak | `client` | - |
| 9 | `is_protected` | `tinyint(1)` | Tidak | `0` | - |
| 10 | `is_suspended` | `tinyint(1)` | Tidak | `0` | - |
| 11 | `suspension_reason` | `varchar(255)` | Ya | `NULL` | - |
| 12 | `last_seen_at` | `timestamp` | Ya | `NULL` | - |
| 13 | `remember_token` | `varchar(100)` | Ya | `NULL` | - |
| 14 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 15 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 16 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`users`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**: Tidak ada (tabel master/induk mandiri).

---

## Tabel 2: `role_admins`

Profil detail untuk pengguna dengan role admin atau super_admin.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 3 | `nama` | `varchar(255)` | Ya | `NULL` | - |
| 4 | `no_telepon` | `varchar(20)` | Ya | `NULL` | - |
| 5 | `alamat` | `text` | Ya | `NULL` | - |
| 6 | `foto` | `varchar(100)` | Ya | `NULL` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`role_admins`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `role_admins.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `role_admins`)**.

---

## Tabel 3: `role_clients`

Profil detail pelanggan (client) penyewa jasa fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 3 | `nama` | `varchar(255)` | Ya | `NULL` | - |
| 4 | `nomor_telepon` | `varchar(20)` | Ya | `NULL` | - |
| 5 | `alamat` | `text` | Ya | `NULL` | - |
| 6 | `foto` | `varchar(100)` | Ya | `NULL` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`role_clients`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `role_clients.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `role_clients`)**.

---

## Tabel 4: `role_photographers`

Profil lengkap mitra fotografer termasuk domisili, rekening payout, status verifikasi profil (Tahap 1), dan status tayang etalase (Tahap 2).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 3 | `nama` | `varchar(255)` | Ya | `NULL` | - |
| 4 | `nomor_telepon` | `varchar(20)` | Ya | `NULL` | - |
| 5 | `link_sosmed` | `varchar(255)` | Ya | `NULL` | - |
| 6 | `foto` | `varchar(100)` | Ya | `NULL` | - |
| 7 | `foto_sampul` | `varchar(255)` | Ya | `NULL` | - |
| 8 | `alamat` | `text` | Ya | `NULL` | - |
| 9 | `province_code` | `char(2)` | Ya | `NULL` | - |
| 10 | `city_code` | `char(4)` | Ya | `NULL` | - |
| 11 | `deskripsi_bio` | `text` | Ya | `NULL` | - |
| 12 | `nama_bank` | `varchar(50)` | Ya | `NULL` | - |
| 13 | `nomor_rekening` | `varchar(50)` | Ya | `NULL` | - |
| 14 | `atas_nama_rekening` | `varchar(100)` | Ya | `NULL` | - |
| 15 | `is_verified` | `tinyint(1)` | Tidak | `0` | - |
| 16 | `status_verifikasi` | `enum('menunggu','terverifikasi','ditolak')` | Tidak | `menunggu` | - |
| 17 | `catatan_penolakan` | `text` | Ya | `NULL` | - |
| 18 | `status_etalase` | `enum('belum_diajukan','menunggu','disetujui','ditolak')` | Tidak | `belum_diajukan` | - |
| 19 | `catatan_penolakan_etalase` | `text` | Ya | `NULL` | - |
| 20 | `jadwal_dikonfirmasi` | `tinyint(1)` | Tidak | `0` | - |
| 21 | `etalase_diajukan_at` | `timestamp` | Ya | `NULL` | - |
| 22 | `etalase_disetujui_at` | `timestamp` | Ya | `NULL` | - |
| 23 | `kategori_penghapusan` | `varchar(255)` | Ya | `NULL` | - |
| 24 | `alasan_penghapusan` | `text` | Ya | `NULL` | - |
| 25 | `is_onboarded` | `tinyint(1)` | Tidak | `0` | - |
| 26 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 27 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 28 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`role_photographers`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `role_photographers.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `role_photographers`)**.

---

## Tabel 5: `indonesia_provinces`

Data master 38 Provinsi Indonesia (package laravolt/indonesia).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `code` | `char(2)` | Tidak | `NULL` | **UK** |
| 3 | `name` | `varchar(255)` | Tidak | `NULL` | - |
| 4 | `meta` | `text` | Ya | `NULL` | - |
| 5 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`indonesia_provinces`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**: Tidak ada (tabel master/induk mandiri).

---

## Tabel 6: `indonesia_cities`

Data master 514 Kabupaten/Kota Indonesia yang berelasi ke provinsi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `code` | `char(4)` | Tidak | `NULL` | **UK** |
| 3 | `province_code` | `char(2)` | Tidak | `NULL` | **FK** -> `indonesia_provinces(code)` |
| 4 | `name` | `varchar(255)` | Tidak | `NULL` | - |
| 5 | `meta` | `text` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`indonesia_cities`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `indonesia_cities.province_code` merujuk ke **`indonesia_provinces.code`** (`ON DELETE RESTRICT`, `ON UPDATE CASCADE`) — relasi **1-to-Many (`1` di `indonesia_provinces` : `∞` di `indonesia_cities`)**.

---

## Tabel 7: `indonesia_districts`

Data master Kecamatan Indonesia yang berelasi ke kota/kabupaten.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `code` | `char(7)` | Tidak | `NULL` | **UK** |
| 3 | `city_code` | `char(4)` | Tidak | `NULL` | **FK** -> `indonesia_cities(code)` |
| 4 | `name` | `varchar(255)` | Tidak | `NULL` | - |
| 5 | `meta` | `text` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`indonesia_districts`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `indonesia_districts.city_code` merujuk ke **`indonesia_cities.code`** (`ON DELETE RESTRICT`, `ON UPDATE CASCADE`) — relasi **1-to-Many (`1` di `indonesia_cities` : `∞` di `indonesia_districts`)**.

---

## Tabel 8: `indonesia_villages`

Data master Kelurahan/Desa Indonesia yang berelasi ke kecamatan.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `code` | `char(10)` | Tidak | `NULL` | **UK** |
| 3 | `district_code` | `char(7)` | Tidak | `NULL` | **FK** -> `indonesia_districts(code)` |
| 4 | `name` | `varchar(255)` | Tidak | `NULL` | - |
| 5 | `meta` | `text` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`indonesia_villages`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `indonesia_villages.district_code` merujuk ke **`indonesia_districts.code`** (`ON DELETE RESTRICT`, `ON UPDATE CASCADE`) — relasi **1-to-Many (`1` di `indonesia_districts` : `∞` di `indonesia_villages`)**.

---

## Tabel 9: `categories`

Master kategori spesialisasi fotografi (Wedding, Family, Graduation, dll.).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `nama_kategori` | `varchar(100)` | Ya | `NULL` | **UK** |
| 3 | `slug` | `varchar(255)` | Ya | `NULL` | - |
| 4 | `deskripsi` | `text` | Ya | `NULL` | - |
| 5 | `icon_url` | `varchar(255)` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`categories`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**: Tidak ada (tabel master/induk mandiri).

---

## Tabel 10: `photographer_categories`

Tabel pivot relasi many-to-many antara fotografer dan kategori spesialisasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `id_category` | `bigint unsigned` | Ya | `NULL` | **FK** -> `categories(id)` |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_categories`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_categories.id_category` merujuk ke **`categories.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `categories` : `∞` di `photographer_categories`)**.
  - `photographer_categories.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_categories`)**.

---

## Tabel 11: `photographer_services`

Daftar paket layanan fotografi beserta tarif per jam, jeda spare time, dan opsi bypass 1 lokasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `nama_layanan` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `tarif_harga` | `varchar(100)` | Ya | `NULL` | - |
| 5 | `deskripsi_layanan` | `text` | Ya | `NULL` | - |
| 6 | `spare_time_enabled` | `tinyint(1)` | Tidak | `0` | - |
| 7 | `spare_before_minutes` | `smallint unsigned` | Tidak | `0` | - |
| 8 | `spare_after_minutes` | `smallint unsigned` | Tidak | `0` | - |
| 9 | `allow_same_location_bypass` | `tinyint(1)` | Tidak | `0` | - |
| 10 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 12 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_services`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_services.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_services`)**.

---

## Tabel 12: `service_details`

Rincian fitur/benefit yang termasuk dalam setiap paket layanan fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_p_service` | `bigint unsigned` | Ya | `NULL` | **FK** -> `photographer_services(id)` |
| 3 | `nama_fitur` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `tarif_harga` | `varchar(100)` | Ya | `NULL` | - |
| 5 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`service_details`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `service_details.id_p_service` merujuk ke **`photographer_services.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photographer_services` : `∞` di `service_details`)**.

---

## Tabel 13: `photographer_portofolios`

Album karya portofolio fotografer yang terhubung ke kategori spesialisasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `id_kategori` | `bigint unsigned` | Ya | `NULL` | **FK** -> `categories(id)` |
| 4 | `judul` | `varchar(100)` | Ya | `NULL` | - |
| 5 | `deskripsi` | `text` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_portofolios`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_portofolios.id_kategori` merujuk ke **`categories.id`** (`ON DELETE SET NULL`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `categories` : `∞` di `photographer_portofolios`)**.
  - `photographer_portofolios.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_portofolios`)**.

---

## Tabel 14: `portofolio_medias`

Berkas media/foto (minimal 4 foto per album) milik portofolio fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_portofolio` | `bigint unsigned` | Ya | `NULL` | **FK** -> `photographer_portofolios(id)` |
| 3 | `media` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`portofolio_medias`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `portofolio_medias.id_portofolio` merujuk ke **`photographer_portofolios.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photographer_portofolios` : `∞` di `portofolio_medias`)**.

---

## Tabel 15: `photographer_availability`

Blokir jadwal manual (libur seharian atau tutup slot jam tertentu) oleh fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `tanggal` | `date` | Ya | `NULL` | - |
| 4 | `jam_mulai` | `time` | Ya | `NULL` | - |
| 5 | `jam_selesai` | `time` | Ya | `NULL` | - |
| 6 | `status` | `enum('blocked')` | Tidak | `blocked` | - |
| 7 | `keterangan` | `text` | Ya | `NULL` | - |
| 8 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_availability`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_availability.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_availability`)**.

---

## Tabel 16: `photographer_working_hours`

Konfigurasi jam operasional mingguan (7 hari, Senin–Minggu) fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `day_of_week` | `tinyint` | Tidak | `NULL` | - |
| 4 | `day_name` | `varchar(20)` | Tidak | `NULL` | - |
| 5 | `is_open` | `tinyint(1)` | Tidak | `0` | - |
| 6 | `is_24_hours` | `tinyint(1)` | Tidak | `0` | - |
| 7 | `jam_buka` | `time` | Tidak | `08:00:00` | - |
| 8 | `jam_tutup` | `time` | Tidak | `17:00:00` | - |
| 9 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_working_hours`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_working_hours.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_working_hours`)**.

---

## Tabel 17: `photographer_faqs`

Daftar pertanyaan dan jawaban (FAQ) khusus yang dikelola fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `pertanyaan` | `varchar(255)` | Tidak | `NULL` | - |
| 4 | `jawaban` | `text` | Tidak | `NULL` | - |
| 5 | `urutan` | `int` | Tidak | `0` | - |
| 6 | `is_active` | `tinyint(1)` | Tidak | `1` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_faqs`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_faqs.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_faqs`)**.

---

## Tabel 18: `client_photographer_favorites`

Daftar fotografer favorit (bookmark) yang disimpan oleh client.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_client` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_clients(id)` |
| 3 | `id_photographer` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_photographers(id)` |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`client_photographer_favorites`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `client_photographer_favorites.id_client` merujuk ke **`role_clients.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_clients` : `∞` di `client_photographer_favorites`)**.
  - `client_photographer_favorites.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `client_photographer_favorites`)**.

---

## Tabel 19: `contracts`

Tabel utama kontrak pemesanan jasa foto, menyimpan nilai transaksi, skema pembayaran (full/dp), biaya platform 10%, payout 90%, status kontrak, dan status escrow.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_client` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_clients(id)` |
| 3 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 4 | `jumlah` | `varchar(100)` | Ya | `NULL` | - |
| 5 | `payment_type` | `enum('full','dp')` | Ya | `NULL` | - |
| 6 | `jumlah_dp` | `varchar(100)` | Ya | `NULL` | - |
| 7 | `fee_marketplace` | `decimal(12,2)` | Tidak | `0.00` | - |
| 8 | `payout_amount` | `decimal(12,2)` | Tidak | `0.00` | - |
| 9 | `status_payout` | `enum('holding','ready','paid','refunded')` | Ya | `NULL` | - |
| 10 | `payout_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `payout_requested_at` | `timestamp` | Ya | `NULL` | - |
| 12 | `payout_notes` | `text` | Ya | `NULL` | - |
| 13 | `is_validated_photographer` | `tinyint(1)` | Tidak | `0` | - |
| 14 | `is_validated_client` | `tinyint(1)` | Tidak | `0` | - |
| 15 | `expired_at` | `timestamp` | Ya | `NULL` | - |
| 16 | `status_contract` | `enum('draft','approved','pending_payment','active','completed','cancelled')` | Ya | `NULL` | - |
| 17 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 18 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 19 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contracts`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contracts.id_client` merujuk ke **`role_clients.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_clients` : `∞` di `contracts`)**.
  - `contracts.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `contracts`)**.

---

## Tabel 20: `contract_bookings`

Detail jadwal sesi pemotretan (tanggal, jam mulai/selesai, lokasi, koordinat peta, tautan galeri, serta pengajuan reschedule).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_contract` | `bigint unsigned` | Ya | `NULL` | **FK** -> `contracts(id)` |
| 3 | `id_service` | `bigint unsigned` | Ya | `NULL` | **FK** -> `photographer_services(id)` |
| 4 | `booking_date` | `date` | Ya | `NULL` | - |
| 5 | `booking_end_date` | `date` | Ya | `NULL` | - |
| 6 | `jam_mulai` | `time` | Ya | `NULL` | - |
| 7 | `jam_selesai` | `time` | Ya | `NULL` | - |
| 8 | `lokasi` | `varchar(500)` | Ya | `NULL` | - |
| 9 | `latitude` | `decimal(10,7)` | Ya | `NULL` | - |
| 10 | `longitude` | `decimal(10,7)` | Ya | `NULL` | - |
| 11 | `province_code` | `char(2)` | Ya | `NULL` | - |
| 12 | `city_code` | `char(4)` | Ya | `NULL` | - |
| 13 | `catatan_khusus` | `text` | Ya | `NULL` | - |
| 14 | `hasil_foto_url` | `text` | Ya | `NULL` | - |
| 15 | `catatan_fotografer` | `text` | Ya | `NULL` | - |
| 16 | `durasi` | `varchar(100)` | Ya | `NULL` | - |
| 17 | `spare_before_minutes` | `smallint unsigned` | Tidak | `0` | - |
| 18 | `spare_after_minutes` | `smallint unsigned` | Tidak | `0` | - |
| 19 | `allow_same_location_bypass` | `tinyint(1)` | Tidak | `0` | - |
| 20 | `reschedule_by` | `enum('client','photographer')` | Ya | `NULL` | - |
| 21 | `reschedule_date` | `date` | Ya | `NULL` | - |
| 22 | `reschedule_time` | `time` | Ya | `NULL` | - |
| 23 | `reschedule_reason` | `text` | Ya | `NULL` | - |
| 24 | `reschedule_status` | `enum('none','pending','accepted','rejected')` | Tidak | `none` | - |
| 25 | `status_booking` | `enum('pending','confirmed','completed','cancelled')` | Tidak | `pending` | - |
| 26 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 27 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 28 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contract_bookings`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contract_bookings.id_contract` merujuk ke **`contracts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contracts` : `∞` di `contract_bookings`)**.
  - `contract_bookings.id_service` merujuk ke **`photographer_services.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photographer_services` : `∞` di `contract_bookings`)**.

---

## Tabel 21: `contract_cancellations`

Catatan pembatalan kontrak beserta pihak pembatal, alasan, dan nominal refund.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_contract` | `bigint unsigned` | Ya | `NULL` | **FK** -> `contracts(id)` |
| 3 | `alasan` | `text` | Ya | `NULL` | - |
| 4 | `dibatalkan_oleh` | `enum('client','photographer','admin')` | Ya | `NULL` | - |
| 5 | `refund_amount` | `varchar(100)` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contract_cancellations`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contract_cancellations.id_contract` merujuk ke **`contracts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contracts` : `∞` di `contract_cancellations`)**.

---

## Tabel 22: `payments`

Catatan tagihan & transaksi pembayaran kontrak (transfer manual maupun Midtrans Snap, Full maupun DP & Pelunasan).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_contract` | `bigint unsigned` | Ya | `NULL` | **FK** -> `contracts(id)` |
| 3 | `payment_amount` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `payment_status` | `enum('pending','completed','failed')` | Ya | `NULL` | - |
| 5 | `contract_payment_type` | `enum('dp','full')` | Ya | `NULL` | - |
| 6 | `payment_link` | `varchar(255)` | Ya | `NULL` | - |
| 7 | `bukti_transfer` | `varchar(255)` | Ya | `NULL` | - |
| 8 | `payment_type` | `enum('payment gateway','transfer')` | Ya | `NULL` | - |
| 9 | `external_id` | `varchar(255)` | Ya | `NULL` | - |
| 10 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 12 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`payments`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `payments.id_contract` merujuk ke **`contracts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contracts` : `∞` di `payments`)**.

---

## Tabel 23: `payment_logs`

Log audit payload mentah dari webhook/callback payment gateway (Midtrans).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_payment` | `bigint unsigned` | Ya | `NULL` | **FK** -> `payments(id)` |
| 3 | `provider` | `enum('midtrans','xendit','manual')` | Ya | `NULL` | - |
| 4 | `event_type` | `varchar(100)` | Ya | `NULL` | - |
| 5 | `raw_response` | `json` | Ya | `NULL` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`payment_logs`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `payment_logs.id_payment` merujuk ke **`payments.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `payments` : `∞` di `payment_logs`)**.

---

## Tabel 24: `testimonials`

Ulasan dan rating bintang dari client untuk fotografer setelah sesi selesai dan tervalidasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_client` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_clients(id)` |
| 3 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 4 | `id_contract` | `bigint unsigned` | Ya | `NULL` | **FK** -> `contracts(id)` |
| 5 | `deskripsi_review` | `text` | Ya | `NULL` | - |
| 6 | `rating` | `tinyint` | Ya | `NULL` | - |
| 7 | `is_hidden` | `tinyint(1)` | Tidak | `0` | - |
| 8 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`testimonials`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `testimonials.id_client` merujuk ke **`role_clients.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_clients` : `∞` di `testimonials`)**.
  - `testimonials.id_contract` merujuk ke **`contracts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contracts` : `∞` di `testimonials`)**.
  - `testimonials.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `testimonials`)**.

---

## Tabel 25: `photographer_client_reviews`

Penilaian balik dari fotografer terhadap performa client (ketepatan waktu, komunikasi, kerjasama).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_contract` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `contracts(id)` |
| 3 | `id_photographer` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_photographers(id)` |
| 4 | `id_client` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_clients(id)` |
| 5 | `rating` | `tinyint unsigned` | Tidak | `5` | - |
| 6 | `ulasan` | `text` | Ya | `NULL` | - |
| 7 | `ketepatan_waktu` | `tinyint unsigned` | Tidak | `5` | - |
| 8 | `komunikasi` | `tinyint unsigned` | Tidak | `5` | - |
| 9 | `kerjasama` | `tinyint unsigned` | Tidak | `5` | - |
| 10 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photographer_client_reviews`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photographer_client_reviews.id_client` merujuk ke **`role_clients.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_clients` : `∞` di `photographer_client_reviews`)**.
  - `photographer_client_reviews.id_contract` merujuk ke **`contracts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contracts` : `∞` di `photographer_client_reviews`)**.
  - `photographer_client_reviews.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `photographer_client_reviews`)**.

---

## Tabel 26: `chat_bookings`

Thread/ruang percakapan real-time antara satu client dan satu fotografer.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photographer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_photographers(id)` |
| 3 | `id_client` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_clients(id)` |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`chat_bookings`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `chat_bookings.id_client` merujuk ke **`role_clients.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_clients` : `∞` di `chat_bookings`)**.
  - `chat_bookings.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `chat_bookings`)**.

---

## Tabel 27: `chat_custom_offers`

Penawaran khusus (custom offer) yang dikirim fotografer via chat untuk disetujui/ditolak client.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_chat_booking` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `chat_bookings(id)` |
| 3 | `id_photographer` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_photographers(id)` |
| 4 | `id_client` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `role_clients(id)` |
| 5 | `judul_penawaran` | `varchar(255)` | Tidak | `NULL` | - |
| 6 | `deskripsi` | `text` | Ya | `NULL` | - |
| 7 | `booking_date` | `date` | Ya | `NULL` | - |
| 8 | `booking_end_date` | `date` | Ya | `NULL` | - |
| 9 | `booking_time` | `time` | Ya | `NULL` | - |
| 10 | `jam_selesai` | `time` | Ya | `NULL` | - |
| 11 | `durasi_jam` | `int` | Tidak | `2` | - |
| 12 | `lokasi` | `varchar(500)` | Ya | `NULL` | - |
| 13 | `harga` | `decimal(14,2)` | Tidak | `NULL` | - |
| 14 | `status` | `enum('pending','accepted','rejected','expired')` | Tidak | `pending` | - |
| 15 | `id_contract` | `bigint unsigned` | Ya | `NULL` | **FK** -> `contracts(id)` |
| 16 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 17 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 18 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`chat_custom_offers`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `chat_custom_offers.id_chat_booking` merujuk ke **`chat_bookings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `chat_bookings` : `∞` di `chat_custom_offers`)**.
  - `chat_custom_offers.id_client` merujuk ke **`role_clients.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_clients` : `∞` di `chat_custom_offers`)**.
  - `chat_custom_offers.id_contract` merujuk ke **`contracts.id`** (`ON DELETE SET NULL`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contracts` : `∞` di `chat_custom_offers`)**.
  - `chat_custom_offers.id_photographer` merujuk ke **`role_photographers.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_photographers` : `∞` di `chat_custom_offers`)**.

---

## Tabel 28: `chat_messages`

Pesan chat real-time (teks, lampiran gambar, balasan, status baca, edit, dan hapus).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_chat_booking` | `bigint unsigned` | Ya | `NULL` | **FK** -> `chat_bookings(id)` |
| 3 | `id_sender` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 4 | `reply_to_id` | `bigint unsigned` | Ya | `NULL` | - |
| 5 | `id_custom_offer` | `bigint unsigned` | Ya | `NULL` | **FK** -> `chat_custom_offers(id)` |
| 6 | `message` | `text` | Ya | `NULL` | - |
| 7 | `attachment_url` | `varchar(255)` | Ya | `NULL` | - |
| 8 | `attachment_type` | `varchar(255)` | Ya | `NULL` | - |
| 9 | `is_read` | `tinyint(1)` | Tidak | `0` | - |
| 10 | `is_edited` | `tinyint(1)` | Tidak | `0` | - |
| 11 | `edited_at` | `timestamp` | Ya | `NULL` | - |
| 12 | `deleted_for_all` | `tinyint(1)` | Tidak | `0` | - |
| 13 | `deleted_by_users` | `json` | Ya | `NULL` | - |
| 14 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 15 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 16 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`chat_messages`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `chat_messages.id_chat_booking` merujuk ke **`chat_bookings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `chat_bookings` : `∞` di `chat_messages`)**.
  - `chat_messages.id_custom_offer` merujuk ke **`chat_custom_offers.id`** (`ON DELETE SET NULL`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `chat_custom_offers` : `∞` di `chat_messages`)**.
  - `chat_messages.id_sender` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `chat_messages`)**.

---

## Tabel 29: `photo_contests`

Data event lomba foto (Official oleh Admin & Komunitas oleh Fotografer) termasuk jadwal tahapan, rekening penyelenggara, dan status payout.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_admin` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_admins(id)` |
| 3 | `user_id` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 4 | `judul_lomba` | `varchar(255)` | Ya | `NULL` | - |
| 5 | `kategori` | `varchar(255)` | Tidak | `Umum` | - |
| 6 | `deskrpisi_lomba` | `text` | Ya | `NULL` | - |
| 7 | `syarat_ketentuan` | `text` | Ya | `NULL` | - |
| 8 | `catatan_admin` | `text` | Ya | `NULL` | - |
| 9 | `admin_intervention_note` | `text` | Ya | `NULL` | - |
| 10 | `start_date` | `date` | Ya | `NULL` | - |
| 11 | `end_date` | `date` | Ya | `NULL` | - |
| 12 | `hadiah` | `varchar(100)` | Ya | `NULL` | - |
| 13 | `biaya_pendaftaran` | `decimal(12,2)` | Tidak | `0.00` | - |
| 14 | `bank_name` | `varchar(255)` | Ya | `NULL` | - |
| 15 | `bank_account_number` | `varchar(255)` | Ya | `NULL` | - |
| 16 | `bank_account_holder` | `varchar(255)` | Ya | `NULL` | - |
| 17 | `payout_status` | `varchar(30)` | Tidak | `none` | - |
| 18 | `platform_fee_amount` | `decimal(12,2)` | Tidak | `0.00` | - |
| 19 | `payout_amount` | `decimal(12,2)` | Tidak | `0.00` | - |
| 20 | `payout_proof_url` | `varchar(255)` | Ya | `NULL` | - |
| 21 | `payout_note` | `text` | Ya | `NULL` | - |
| 22 | `payout_at` | `timestamp` | Ya | `NULL` | - |
| 23 | `max_submissions` | `int` | Tidak | `1` | - |
| 24 | `allow_link` | `tinyint(1)` | Tidak | `0` | - |
| 25 | `registration_start` | `datetime` | Ya | `NULL` | - |
| 26 | `registration_end` | `datetime` | Ya | `NULL` | - |
| 27 | `submission_start` | `datetime` | Ya | `NULL` | - |
| 28 | `submission_end` | `datetime` | Ya | `NULL` | - |
| 29 | `judging_start` | `datetime` | Ya | `NULL` | - |
| 30 | `judging_end` | `datetime` | Ya | `NULL` | - |
| 31 | `announcement_date` | `datetime` | Ya | `NULL` | - |
| 32 | `status` | `enum('pending_review','buka','ditutup','selesai','ditolak')` | Tidak | `pending_review` | - |
| 33 | `view_count` | `int` | Tidak | `0` | - |
| 34 | `penyelenggara` | `varchar(255)` | Ya | `NULL` | - |
| 35 | `banner_url` | `varchar(255)` | Ya | `NULL` | - |
| 36 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 37 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 38 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`photo_contests`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `photo_contests.id_admin` merujuk ke **`role_admins.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_admins` : `∞` di `photo_contests`)**.
  - `photo_contests.user_id` merujuk ke **`users.id`** (`ON DELETE SET NULL`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `photo_contests`)**.

---

## Tabel 30: `contest_medias`

Media banner/gambar pendukung lomba foto.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photo_contest` | `bigint unsigned` | Ya | `NULL` | **FK** -> `photo_contests(id)` |
| 3 | `foto` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contest_medias`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contest_medias.id_photo_contest` merujuk ke **`photo_contests.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photo_contests` : `∞` di `contest_medias`)**.

---

## Tabel 31: `contest_registrations`

Data pendaftaran peserta lomba foto beserta status pendaftaran dan status pembayaran biaya masuk.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_contest` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `photo_contests(id)` |
| 3 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 4 | `nama_lengkap` | `varchar(255)` | Tidak | `NULL` | - |
| 5 | `email` | `varchar(255)` | Tidak | `NULL` | - |
| 6 | `no_wa` | `varchar(255)` | Tidak | `NULL` | - |
| 7 | `asal_kota` | `varchar(255)` | Ya | `NULL` | - |
| 8 | `instansi` | `varchar(255)` | Ya | `NULL` | - |
| 9 | `bio_singkat` | `text` | Ya | `NULL` | - |
| 10 | `motivasi` | `text` | Ya | `NULL` | - |
| 11 | `cv_portfolio_file` | `varchar(255)` | Ya | `NULL` | - |
| 12 | `portfolio_link` | `varchar(255)` | Ya | `NULL` | - |
| 13 | `status_pendaftaran` | `enum('menunggu_verifikasi','disetujui','ditolak')` | Tidak | `menunggu_verifikasi` | - |
| 14 | `status_pembayaran` | `enum('gratis','menunggu_pembayaran','menunggu_konfirmasi','lunas')` | Tidak | `gratis` | - |
| 15 | `bukti_transfer` | `varchar(255)` | Ya | `NULL` | - |
| 16 | `waktu_batas_pembayaran` | `datetime` | Ya | `NULL` | - |
| 17 | `catatan_admin` | `text` | Ya | `NULL` | - |
| 18 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 19 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 20 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contest_registrations`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contest_registrations.id_contest` merujuk ke **`photo_contests.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photo_contests` : `∞` di `contest_registrations`)**.
  - `contest_registrations.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `contest_registrations`)**.

---

## Tabel 32: `contest_participants`

Data partisipasi peserta pada skema lomba awal (submission karya peserta).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_photo_contest` | `bigint unsigned` | Ya | `NULL` | **FK** -> `photo_contests(id)` |
| 3 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 4 | `media` | `varchar(100)` | Ya | `NULL` | - |
| 5 | `deskripsi` | `text` | Ya | `NULL` | - |
| 6 | `status` | `enum('pending','lolos','ditolak')` | Tidak | `pending` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contest_participants`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contest_participants.id_photo_contest` merujuk ke **`photo_contests.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photo_contests` : `∞` di `contest_participants`)**.
  - `contest_participants.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `contest_participants`)**.

---

## Tabel 33: `contest_submissions`

Karya foto yang dikirimkan peserta terdaftar ke lomba beserta status penjurian, juara, atau diskualifikasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_contest` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `photo_contests(id)` |
| 3 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 4 | `id_registration` | `bigint unsigned` | Ya | `NULL` | **FK** -> `contest_registrations(id)` |
| 5 | `judul_karya` | `varchar(255)` | Tidak | `NULL` | - |
| 6 | `deskripsi_karya` | `text` | Ya | `NULL` | - |
| 7 | `image_url` | `varchar(255)` | Ya | `NULL` | - |
| 8 | `media_link` | `text` | Ya | `NULL` | - |
| 9 | `status_submission` | `enum('pending','verified','winner_1','winner_2','winner_3','rejected','disqualified')` | Tidak | `verified` | - |
| 10 | `catatan_juri` | `text` | Ya | `NULL` | - |
| 11 | `disqualification_reason` | `text` | Ya | `NULL` | - |
| 12 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 13 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 14 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`contest_submissions`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `contest_submissions.id_contest` merujuk ke **`photo_contests.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `photo_contests` : `∞` di `contest_submissions`)**.
  - `contest_submissions.id_registration` merujuk ke **`contest_registrations.id`** (`ON DELETE SET NULL`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `contest_registrations` : `∞` di `contest_submissions`)**.
  - `contest_submissions.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `contest_submissions`)**.

---

## Tabel 34: `elearnings`

Daftar kursus E-Learning fotografi (berbayar maupun gratis).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `judul` | `varchar(255)` | Tidak | `NULL` | - |
| 3 | `slug` | `varchar(255)` | Tidak | `NULL` | **UK** |
| 4 | `kategori` | `varchar(255)` | Tidak | `Teknik Fotografi` | - |
| 5 | `level` | `enum('Pemula','Menengah','Mahir')` | Tidak | `Pemula` | - |
| 6 | `durasi` | `varchar(255)` | Tidak | `30 Menit` | - |
| 7 | `harga` | `bigint unsigned` | Tidak | `0` | - |
| 8 | `is_premium` | `tinyint(1)` | Tidak | `0` | - |
| 9 | `thumbnail_url` | `varchar(255)` | Ya | `NULL` | - |
| 10 | `ringkasan` | `text` | Ya | `NULL` | - |
| 11 | `konten` | `longtext` | Ya | `NULL` | - |
| 12 | `view_count` | `int` | Tidak | `0` | - |
| 13 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 14 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 15 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`elearnings`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**: Tidak ada (tabel master/induk mandiri).

---

## Tabel 35: `elearning_modules`

Bab/modul kurikulum di dalam sebuah kursus E-Learning.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_elearning` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `elearnings(id)` |
| 3 | `judul_modul` | `varchar(255)` | Tidak | `NULL` | - |
| 4 | `deskripsi` | `text` | Ya | `NULL` | - |
| 5 | `urutan` | `int` | Tidak | `1` | - |
| 6 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`elearning_modules`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `elearning_modules.id_elearning` merujuk ke **`elearnings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearnings` : `∞` di `elearning_modules`)**.

---

## Tabel 36: `elearning_lessons`

Materi pelajaran (video/teks/gambar) di dalam setiap modul E-Learning, termasuk opsi pratinjau gratis.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_elearning` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `elearnings(id)` |
| 3 | `id_module` | `bigint unsigned` | Ya | `NULL` | **FK** -> `elearning_modules(id)` |
| 4 | `judul` | `varchar(255)` | Tidak | `NULL` | - |
| 5 | `tipe` | `varchar(50)` | Tidak | `reading` | - |
| 6 | `konten` | `longtext` | Ya | `NULL` | - |
| 7 | `media_type` | `varchar(50)` | Ya | `NULL` | - |
| 8 | `media_url` | `varchar(1000)` | Ya | `NULL` | - |
| 9 | `media_path` | `varchar(255)` | Ya | `NULL` | - |
| 10 | `durasi_menit` | `int` | Tidak | `5` | - |
| 11 | `urutan` | `int` | Tidak | `1` | - |
| 12 | `is_free` | `tinyint(1)` | Tidak | `1` | - |
| 13 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 14 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 15 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`elearning_lessons`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `elearning_lessons.id_elearning` merujuk ke **`elearnings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearnings` : `∞` di `elearning_lessons`)**.
  - `elearning_lessons.id_module` merujuk ke **`elearning_modules.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearning_modules` : `∞` di `elearning_lessons`)**.

---

## Tabel 37: `elearning_transactions`

Transaksi pembelian kursus E-Learning beserta kode invoice, bukti transfer, dan status verifikasi.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 3 | `id_e_learning` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `elearnings(id)` |
| 4 | `invoice_code` | `varchar(100)` | Tidak | `NULL` | **UK** |
| 5 | `nominal` | `decimal(12,2)` | Tidak | `0.00` | - |
| 6 | `payment_method` | `enum('qris','bank','ewallet')` | Tidak | `qris` | - |
| 7 | `bukti_transfer` | `varchar(255)` | Ya | `NULL` | - |
| 8 | `payment_status` | `enum('pending','completed','failed')` | Tidak | `completed` | - |
| 9 | `paid_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 12 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`elearning_transactions`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `elearning_transactions.id_e_learning` merujuk ke **`elearnings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearnings` : `∞` di `elearning_transactions`)**.
  - `elearning_transactions.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `elearning_transactions`)**.

---

## Tabel 38: `elearning_lesson_progress`

Pelacakan status penyelesaian per-lesson oleh masing-masing pengguna.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 3 | `id_elearning` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `elearnings(id)` |
| 4 | `id_lesson` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `elearning_lessons(id)` |
| 5 | `is_completed` | `tinyint(1)` | Tidak | `1` | - |
| 6 | `completed_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`elearning_lesson_progress`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `elearning_lesson_progress.id_elearning` merujuk ke **`elearnings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearnings` : `∞` di `elearning_lesson_progress`)**.
  - `elearning_lesson_progress.id_lesson` merujuk ke **`elearning_lessons.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearning_lessons` : `∞` di `elearning_lesson_progress`)**.
  - `elearning_lesson_progress.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `elearning_lesson_progress`)**.

---

## Tabel 39: `e_learning_progress`

Rekapitulasi persentase progres belajar keseluruhan pengguna per kursus E-Learning.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 3 | `id_e_learning` | `bigint unsigned` | Ya | `NULL` | **FK** -> `elearnings(id)` |
| 4 | `status` | `enum('belum_mulai','sedang_belajar','selesai')` | Tidak | `belum_mulai` | - |
| 5 | `progress_percentage` | `tinyint unsigned` | Tidak | `0` | - |
| 6 | `completed_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`e_learning_progress`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `e_learning_progress.id_e_learning` merujuk ke **`elearnings.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `elearnings` : `∞` di `e_learning_progress`)**.
  - `e_learning_progress.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `e_learning_progress`)**.

---

## Tabel 40: `e_learning_materials`

Tabel materi E-Learning versi dasar (kompatibilitas skema awal).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_admin` | `bigint unsigned` | Ya | `NULL` | **FK** -> `role_admins(id)` |
| 3 | `judul` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `deskripsi` | `text` | Ya | `NULL` | - |
| 5 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`e_learning_materials`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `e_learning_materials.id_admin` merujuk ke **`role_admins.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `role_admins` : `∞` di `e_learning_materials`)**.

---

## Tabel 41: `e_learning_medias`

Tabel media materi E-Learning versi dasar.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_e_learning` | `bigint unsigned` | Ya | `NULL` | **FK** -> `e_learning_materials(id)` |
| 3 | `foto` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `video` | `varchar(255)` | Ya | `NULL` | - |
| 5 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 7 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`e_learning_medias`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `e_learning_medias.id_e_learning` merujuk ke **`e_learning_materials.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `e_learning_materials` : `∞` di `e_learning_medias`)**.

---

## Tabel 42: `forum_posts`

Postingan diskusi komunitas pada Forum beserta kategori, jumlah tayangan, dan jumlah suka.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 3 | `judul` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `deskripsi` | `text` | Ya | `NULL` | - |
| 5 | `kategori` | `varchar(50)` | Tidak | `lainnya` | - |
| 6 | `views` | `bigint unsigned` | Tidak | `0` | - |
| 7 | `likes` | `bigint unsigned` | Tidak | `0` | - |
| 8 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`forum_posts`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `forum_posts.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `forum_posts`)**.

---

## Tabel 43: `forum_post_medias`

Lampiran foto pada postingan Forum.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_forum_post` | `bigint unsigned` | Ya | `NULL` | **FK** -> `forum_posts(id)` |
| 3 | `foto` | `varchar(255)` | Ya | `NULL` | - |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 6 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`forum_post_medias`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `forum_post_medias.id_forum_post` merujuk ke **`forum_posts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `forum_posts` : `∞` di `forum_post_medias`)**.

---

## Tabel 44: `forum_post_likes`

Tabel pivot pencatat user yang menyukai sebuah postingan Forum (anti-duplikasi like).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_forum_post` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `forum_posts(id)` |
| 3 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 4 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 5 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`forum_post_likes`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `forum_post_likes.id_forum_post` merujuk ke **`forum_posts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `forum_posts` : `∞` di `forum_post_likes`)**.
  - `forum_post_likes.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `forum_post_likes`)**.

---

## Tabel 45: `forum_comments`

Komentar dan balasan bersarang (parent_id) pada postingan Forum.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_forum_post` | `bigint unsigned` | Ya | `NULL` | **FK** -> `forum_posts(id)` |
| 3 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 4 | `parent_id` | `bigint unsigned` | Ya | `NULL` | **FK** -> `forum_comments(id)` |
| 5 | `comment` | `text` | Ya | `NULL` | - |
| 6 | `is_hidden` | `tinyint(1)` | Tidak | `0` | - |
| 7 | `likes` | `bigint unsigned` | Tidak | `0` | - |
| 8 | `dislikes` | `bigint unsigned` | Tidak | `0` | - |
| 9 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`forum_comments`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `forum_comments.id_forum_post` merujuk ke **`forum_posts.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `forum_posts` : `∞` di `forum_comments`)**.
  - `forum_comments.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `forum_comments`)**.
  - `forum_comments.parent_id` merujuk ke **`forum_comments.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `forum_comments` : `∞` di `forum_comments`)**.

---

## Tabel 46: `forum_comment_reports`

Laporan komentar tidak pantas dari pengguna untuk ditinjau Admin.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_comment` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `forum_comments(id)` |
| 3 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 4 | `kategori` | `varchar(50)` | Tidak | `spam` | - |
| 5 | `alasan` | `text` | Ya | `NULL` | - |
| 6 | `status` | `enum('pending','reviewed','dismissed')` | Tidak | `pending` | - |
| 7 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 8 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`forum_comment_reports`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `forum_comment_reports.id_comment` merujuk ke **`forum_comments.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `forum_comments` : `∞` di `forum_comment_reports`)**.
  - `forum_comment_reports.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `forum_comment_reports`)**.

---

## Tabel 47: `activity_logs`

Jejak audit seluruh aktivitas penting sistem (booking, pembayaran, verifikasi, moderasi, auto-expire).

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Ya | `NULL` | **FK** -> `users(id)` |
| 3 | `log_name` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `description` | `text` | Ya | `NULL` | - |
| 5 | `subject_type` | `varchar(100)` | Ya | `NULL` | - |
| 6 | `subject_id` | `bigint unsigned` | Ya | `NULL` | - |
| 7 | `properties` | `json` | Ya | `NULL` | - |
| 8 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 9 | `updated_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`activity_logs`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `activity_logs.id_user` merujuk ke **`users.id`** (`ON DELETE SET NULL`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `activity_logs`)**.

---

## Tabel 48: `notifications`

Notifikasi in-app untuk pengguna pada setiap perubahan status penting.

| No | Nama Field | Tipe Data | Nullable | Default | Key |
|---|---|---|---|---|---|
| 1 | `id` | `bigint unsigned` | Tidak | `AUTO_INCREMENT` | **PK** |
| 2 | `id_user` | `bigint unsigned` | Tidak | `NULL` | **FK** -> `users(id)` |
| 3 | `title` | `varchar(100)` | Ya | `NULL` | - |
| 4 | `message` | `text` | Ya | `NULL` | - |
| 5 | `type` | `varchar(50)` | Tidak | `system` | - |
| 6 | `is_read` | `tinyint(1)` | Tidak | `0` | - |
| 7 | `data` | `json` | Ya | `NULL` | - |
| 8 | `link` | `varchar(255)` | Ya | `NULL` | - |
| 9 | `created_at` | `timestamp` | Ya | `NULL` | - |
| 10 | `updated_at` | `timestamp` | Ya | `NULL` | - |
| 11 | `deleted_at` | `timestamp` | Ya | `NULL` | - |

**Penjelasan Kunci & Relasi (`notifications`)**:
- **Primary Key (PK)**: `id`
- **Foreign Key (FK)**:
  - `notifications.id_user` merujuk ke **`users.id`** (`ON DELETE CASCADE`, `ON UPDATE NO ACTION`) — relasi **1-to-Many (`1` di `users` : `∞` di `notifications`)**.

---

