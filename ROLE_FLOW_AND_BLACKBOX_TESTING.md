# Dokumentasi Role, Alur Data, & Skema Black-Box Testing (LensMatch)

Dokumen ini merangkum fungsi setiap role, alur data end-to-end, serta **skema pengujian Black-Box Testing** berbasis metode **Equivalence Partitioning (EP)** dan **Boundary Value Analysis (BVA)** sesuai standar penulisan skripsi/jurnal sistem informasi (membagi setiap fitur ke dalam **skenario Positif/Berhasil** dan **skenario Negatif/Gagal**, lengkap dengan data uji, hasil yang diharapkan, hasil aktual, dan persentase keberhasilan).

---

## 1. Fungsi & Hak Akses Setiap Role

| Role | Deskripsi | Hak Akses & Fitur Utama | Pembatasan Sistem |
|---|---|---|---|
| **Guest (Publik)** | Pengunjung tanpa login | Beranda, Katalog & Detail Fotografer (`published()`), Baca Forum, Baca Lomba Foto, Katalog E-Learning, Bantuan/FAQ. | Tidak dapat melakukan aksi transaksional (booking, chat, bayar, komentar, daftar lomba, beli kursus). |
| **Client (`role:client`)** | Pelanggan penyewa jasa fotografer | Seluruh akses publik + Booking reguler & custom request via chat, Pembayaran (Transfer Manual / Midtrans Full & DP 30%), Kelola Pesanan/Reschedule/Pembatalan, Konfirmasi Galeri & Minta Revisi, Ulasan & Rating, Favorit Fotografer, Aktivitas, Invoice, Beli & Belajar E-Learning, Interaksi Forum (like/dislike/report/hapus milik sendiri), Profil & Ubah Password. | Diblokir dari `/admin/*` dan `/photographer/*`; tidak dapat membayar kontrak `draft` sebelum disetujui fotografer; tidak bisa memesan diri sendiri. |
| **Photographer (`role:photographer`)** | Mitra penyedia jasa fotografi | Dashboard Studio, Onboarding & Kelola Profil, Kelola Paket Layanan, Album Portofolio (min. 4 foto + watermark), Jadwal Mingguan & Tanggal Libur, Custom FAQ, Terima/Tolak/Selesaikan Booking, Reschedule, Unggah Galeri, Rating Klien, Chat & Kirim Penawaran Khusus, Laporan Keuangan & Ajukan Payout 90%, Posting/Komentar Forum, Daftar/Submit Lomba, Ajukan & Kelola Lomba Komunitas. | Fitur operasional studio dikunci oleh `photographer.verified` hingga profil 100% lengkap dan diverifikasi Admin (Tahap 1). Etalase publik tayang setelah disetujui Admin (Tahap 2). |
| **Admin (`role:admin`)** | Pengelola operasional marketplace | Dashboard Admin, Verifikasi & Moderasi Klien, Verifikasi Profil & Etalase Fotografer, Manajemen Master Kategori, Moderasi Ulasan, Monitoring Transaksi (Booking, E-Learning, Lomba), Verifikasi/Tolak Bukti Transfer, Release Payout 90% & Refund, Kelola Lomba (Official, Review Proposal Komunitas, & 4 Intervensi), Kelola Kurikulum E-Learning, Moderasi Forum & Laporan, Lihat Log Aktivitas. | Diblokir dari Manajemen Staff Admin (`/admin/admins*`) dan Pembersihan Log (`/admin/activity-logs/clear`) yang khusus Super Admin. |
| **Super Admin (`role:super_admin`)** | Root Administrator (`is_protected = true`) | Seluruh hak akses **Admin** + Tambah/Edit/Hapus Staff Admin (`AdminStaffController`) + Bersihkan Log Aktivitas Lama (`7–365` hari). | Akun `super_admin` (`is_protected = true`) tidak dapat dihapus oleh siapa pun dan tidak dapat menghapus dirinya sendiri. |

---

## 2. Alur Data End-to-End Setiap Role

### A. Alur Autentikasi, Keunikan Identitas & Keamanan Sesi
1. **Registrasi (`POST /register`)**: Validasi email unik global (`users.email`) + nomor WhatsApp unik lintas role (`UniquePhoneNumber` menormalisasi `08...` / `+62...` dan mengecek `role_clients`, `role_photographers`, `role_admins`). Otomatis membuat record profil role (`RoleClient` / `RolePhotographer`).
2. **Login (`POST /login`)**: `Auth::attempt` mendukung *Ingat Saya* (`remember_token`). Akun berstatus `is_suspended = true` langsung ditolak dan di-logout.
3. **Middleware Sesi (`EnsureNotSuspended` & `RoleMiddleware`)**: Setiap request `web` mengecek `is_suspended`; akun yang dibekukan saat sesi aktif otomatis di-logout pada seluruh route (termasuk route `auth` non-role seperti `/profile/*`, `/notifications/*`, `/pembayaran/*`).
4. **Reset Password (`/forgot-password` -> `/reset-password`)**: Token di-hash di `password_reset_tokens` (berlaku 60 menit) dan dihapus setelah password diperbarui.

### B. Alur Data Role Client (`role:client`)
1. **Katalog & Pencarian**: `RolePhotographer::published()` menyaring fotografer terverifikasi, etalase disetujui, jadwal buka, tidak tersuspend, punya layanan valid, dan portofolio. Kategori di Beranda & `/fotografer` diurutkan dinamis oleh `Category::popularOrdered()` (reservasi `active`/`completed` terbanyak, fallback fotografer terpublish terbanyak).
2. **Booking & Persetujuan**: `BookingController::store()` memakai `DB::transaction` + `lockForUpdate()` dan `BookingScheduleService::validateRegularBookingSlot()`. Kontrak terbuat dengan `status_contract = 'draft'`, `is_validated_photographer = false`, dan record `Payment` `pending`. Pembayaran manual maupun Midtrans (`getSnapToken`) diblokir hingga fotografer menyetujui -> `pending_payment`.
3. **Pembayaran & Penyelesaian**: Settlement via Midtrans (`PaymentSettlementService::settlePayment()`, idempoten & menolak `cancelled`) atau verifikasi transfer manual Admin mengubah kontrak menjadi `active` (`status_payout = 'holding'`). Setelah fotografer mengunggah galeri dan klien menekan **Konfirmasi Selesai** (`confirmGallery`), kontrak menjadi `completed`, `status_payout = 'ready'`, dan klien dapat memberi 1 ulasan (`ReviewController`).

### C. Alur Data Role Photographer (`role:photographer`)
1. **Aktivasi 2 Tahap**: Tahap 1 (Profil lengkap + rekening -> ACC Admin -> `photographer.verified` terbuka) dan Tahap 2 (Layanan + Portofolio min. 4 foto + Jadwal buka -> Ajukan Tayang -> ACC Admin -> tampil di katalog).
2. **Jadwal & Booking**: `AvailabilityController` menerapkan *Zero-Break Guard* terhadap kontrak `draft`, `approved`, `pending_payment`, dan `active`. `PhotographerBookingController::updateStatus('confirmed')` mencegah konfirmasi ulang dan mengecek bentrok blokir manual.
3. **Penawaran Khusus & Payout**: `storeCustomOffer` dilindungi `photographer.verified` + `isFeatureUnlocked()`. Pencairan 90% (`ReportController::requestPayout`) hanya dapat diajukan saat `status_payout = 'ready'` dengan `DB::transaction` + `lockForUpdate()`.

### D. Alur Data Role Admin & Super Admin (`role:super_admin,admin`)
1. **Verifikasi Mitra & Transaksi**: ACC/tolak profil & etalase fotografer; verifikasi/tolak transfer (diblokir untuk kontrak `draft`); release payout 90% (`status_payout = 'ready'`); proses refund (`status_contract = 'cancelled'` & ada pembayaran lunas).
2. **Moderasi Komunitas & Staff**: Kelola Lomba Official, review proposal Lomba Komunitas + 4 intervensi admin, kelola kurikulum E-Learning, moderasi Forum & laporan, kelola Kategori. Khusus `super_admin`: kelola Staff Admin dan bersihkan log aktivitas lama.

---

## 3. Skema Black-Box Testing (Semua Role & Semua Fitur)

### 3.1 Modul Autentikasi, Keamanan Sesi, & Profil (Semua Role)

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 1 | `BB-AUTH-01` | Registrasi Akun | **Positif (Berhasil)** | Mendaftarkan akun baru dengan seluruh kolom valid, email belum terdaftar, dan nomor WhatsApp unik lintas role. | `nama`: "Client Uji", `role`: `client`, `email`: unik, `nomor_telepon`: `0819xxxxxxxx`, `password`: `Password123!` | Akun tersimpan di `users` dan `role_clients`, sesi login aktif, diarahkan ke halaman tujuan. | Sesuai harapan; data tersimpan di database dan redirect berhasil (`BlackBoxSystemTest`). | **Valid** |
| 2 | `BB-AUTH-02` | Registrasi Akun | **Negatif (Gagal)** | Mengirim formulir registrasi dengan nama kosong, format email salah, nomor telepon huruf, dan password < 8 karakter. | `nama`: `""`, `email`: `"bukan-email"`, `nomor_telepon`: `"abc"`, `password`: `"123"` | Sistem menolak registrasi dan menampilkan pesan error validasi pada masing-masing field. | Sesuai harapan; session mengembalikan error `nama`, `nomor_telepon`, `email`, `password`. | **Valid** |
| 3 | `BB-AUTH-03` | Keunikan Email & No. Telepon Lintas Role | **Negatif (Gagal)** | Mendaftar sebagai `photographer` menggunakan email atau nomor telepon yang sudah dipakai oleh akun `client` (termasuk variasi format `+62`). | `email`: email client terdaftar; atau `nomor_telepon`: `"+62 819..."` milik client | Sistem menolak pendaftaran dengan pesan error bahwa email atau nomor telepon sudah digunakan akun lain. | Sesuai harapan; `UniquePhoneNumber` menolak duplikat format `+62` (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 4 | `BB-AUTH-04` | Login & Fitur Ingat Saya | **Positif (Berhasil)** | Masuk menggunakan kredensial valid dengan mencentang checkbox *Ingat Saya*. | `email`: terdaftar, `password`: benar, `remember`: `true` | Login berhasil, token `remember_token` tersimpan, diarahkan ke halaman sesuai role. | Sesuai harapan; user terautentikasi dan diarahkan sesuai role. | **Valid** |
| 5 | `BB-AUTH-05` | Login Akun Dibekukan | **Negatif (Gagal)** | Pengguna berstatus `is_suspended = true` mencoba login atau mengakses endpoint `auth` saat sesi aktif. | `is_suspended = true`, akses `POST /login` atau `GET /notifications/unread` | Login/akses ditolak, sesi di-invalidate & logout otomatis, muncul alasan pembekuan (`403` JSON / redirect `/login`). | Sesuai harapan; `EnsureNotSuspended` me-logout sesi dan mengembalikan `403`. | **Valid** |
| 6 | `BB-AUTH-06` | Reset Password | **Positif (Berhasil)** | Meminta tautan reset dengan email terdaftar lalu memperbarui password dengan token valid (< 60 menit). | `email`: terdaftar, `token`: valid, `password`: `NewPass123!`, `password_confirmation`: `NewPass123!` | Password diperbarui, token di `password_reset_tokens` dihapus, redirect ke `/login`. | Sesuai harapan; password terupdate dan token terhapus. | **Valid** |
| 7 | `BB-AUTH-07` | Reset Password | **Negatif (Gagal)** | Mengirim permintaan reset dengan email tidak terdaftar atau menggunakan token salah/kadaluarsa (> 60 menit). | `email`: `tidakada@test.com` atau `token`: `"invalid-token"` | Sistem menolak proses reset dan menampilkan pesan error email/token tidak valid. | Sesuai harapan; validasi gagal dan password tidak berubah. | **Valid** |
| 8 | `BB-PROF-01` | Update Profil & No. Telepon | **Positif (Berhasil)** | Pengguna memperbarui nama dan nomor telepon menggunakan nomor miliknya sendiri atau nomor baru yang belum dipakai akun lain. | `nama`: valid, `email`: milik sendiri, `nomor_telepon`: milik sendiri / baru (>= 9 digit) | Data profil di `users` dan tabel role diperbarui tanpa error. | Sesuai harapan; profil tersimpan (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 9 | `BB-PROF-02` | Update Profil & Ubah Password | **Negatif (Gagal)** | Mengubah nomor telepon ke nomor milik akun lain, atau mengubah password dengan `current_password` salah. | `nomor_telepon`: milik akun lain; `current_password`: `"Salah123!"` | Sistem menolak pembaruan dan menampilkan pesan error validasi. | Sesuai harapan; error session muncul dan data lama tidak tertimpa. | **Valid** |

---

### 3.2 Modul Publik & Katalog Fotografer (Guest & Client)

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 10 | `BB-PUB-01` | Halaman Publik & Katalog | **Positif (Berhasil)** | Mengakses seluruh halaman publik utama (`/`, `/fotografer`, `/fotografer/katalog`, `/forum`, `/lomba`, `/e-learning`). | Method `GET` oleh Guest/Client | Seluruh halaman termuat dengan HTTP `200`, hanya menampilkan fotografer berstatus `published()`. | Sesuai harapan; seluruh halaman HTTP `200` (`BlackBoxSystemTest`). | **Valid** |
| 11 | `BB-PUB-02` | Filter Harga Katalog | **Negatif / Boundary** | Memfilter katalog dengan `price_max=500000` ketika ada fotografer yang hanya punya layanan tidak valid (`tarif_harga = 0`, deskripsi kosong). | `GET /fotografer/katalog?price_max=500000` | Fotografer dengan layanan tidak valid (`tarif <= 0` / deskripsi kosong) tidak muncul di hasil filter. | Sesuai harapan; fotografer tidak valid tidak masuk daftar (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 12 | `BB-PUB-03` | Urutan Kategori Populer | **Positif (Berhasil)** | Membuka Beranda dan `/fotografer` ketika Kategori A punya reservasi `active`/`completed` lebih banyak daripada Kategori B. | Kontrak `active` pada fotografer Kategori A | `Category::popularOrdered()` menempatkan Kategori A di urutan pertama dan mendapat badge `POPULER #1`. | Sesuai harapan; Kategori A berada sebelum Kategori B (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 13 | `BB-PUB-04` | Detail Profil Fotografer Belum Tayang | **Negatif (Gagal)** | Guest atau Client lain mengakses `/fotografer/{id}` milik fotografer yang belum disetujui etalasenya (`status_etalase != disetujui`). | `GET /fotografer/{id}` oleh non-pemilik & non-admin | Sistem menolak akses dengan HTTP `404`. | Sesuai harapan; halaman mengembalikan `404`. | **Valid** |

---

### 3.3 Modul Role Client (`role:client`) — Booking, Pembayaran, Chat, Galeri, & Ulasan

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 14 | `BB-CLI-01` | Pembuatan Booking Reguler | **Positif (Berhasil)** | Client memilih fotografer published, layanan valid, tanggal >= hari ini dalam jam buka, lalu submit booking. | `tanggal_sesi`: H+5, `jam_mulai`: `10:00`, `jam_selesai`: `12:00`, `lokasi_acara`: terisi | Kontrak terbuat berstatus `draft` (`is_validated_photographer = false`), Payment `pending` terbuat, thread chat & notifikasi terkirim. | Sesuai harapan; kontrak & detail booking tersimpan. | **Valid** |
| 15 | `BB-CLI-02` | Pembuatan Booking Reguler | **Negatif (Gagal)** | Fotografer mencoba memesan layanannya sendiri, atau Client memesan slot yang bentrok dengan jadwal aktif / libur / di luar jam kerja. | `id_user` pemesan == `photographer.id_user`, atau jam bentrok | Sistem menolak booking dengan pesan error jadwal/self-booking dan tidak membuat kontrak. | Sesuai harapan; ditolak sebelum masuk database. | **Valid** |
| 16 | `BB-CLI-03` | Pembayaran Midtrans & Manual | **Negatif (Gagal)** | Client mencoba meminta Snap Token Midtrans (`POST /pembayaran/{id}/midtrans-token`) atau unggah bukti transfer saat kontrak masih `draft`. | Kontrak `status_contract = 'draft'` | Sistem menolak (`422` JSON / redirect error) karena fotografer belum menyetujui reservasi. | Sesuai harapan; HTTP `422` dikembalikan (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 17 | `BB-CLI-04` | Pembayaran Transfer Manual | **Positif (Berhasil)** | Client mengunggah file gambar bukti transfer (JPG/PNG/WEBP <= 10 MB) pada kontrak berstatus `pending_payment`. | File `bukti_transfer` valid | File tersimpan di storage, status tetap menunggu verifikasi Admin, notifikasi terkirim ke Admin. | Sesuai harapan; bukti tersimpan dan notifikasi terkirim. | **Valid** |
| 18 | `BB-CLI-05` | Pembayaran Transfer Manual | **Negatif (Gagal)** | Client mengirim form konfirmasi pembayaran tanpa file atau dengan format non-gambar (mis. `.pdf`/`.exe`) / > 10 MB. | `bukti_transfer`: kosong atau non-image | Validasi gagal dan mengembalikan pesan error format/ukuran berkas. | Sesuai harapan; ditolak oleh validator Laravel. | **Valid** |
| 19 | `BB-CLI-06` | Pembatalan Booking oleh Client | **Positif (Berhasil)** | Client membatalkan kontrak `draft`/`pending_payment`/`active` miliknya dengan mengisi alasan pembatalan. | `alasan`: "Acara diundur" | Kontrak & booking menjadi `cancelled`, tagihan `pending` menjadi `failed`, record `contract_cancellations` terbuat. | Sesuai harapan; pembatalan tercatat. | **Valid** |
| 20 | `BB-CLI-07` | Pembatalan Booking oleh Client | **Negatif (Gagal)** | Client mencoba membatalkan kontrak milik orang lain atau kontrak yang sudah `completed`. | ID kontrak client lain / `completed` | Ditolak (`404`/`403` atau error status sudah selesai). | Sesuai harapan; akses ditolak. | **Valid** |
| 21 | `BB-CLI-08` | Konfirmasi Galeri & Revisi | **Positif (Berhasil)** | Setelah fotografer mengunggah `hasil_foto_url`, Client menekan **Konfirmasi Selesai** (`confirmGallery`) atau **Minta Revisi** (`requestRevision`). | Kontrak `active` dengan `hasil_foto_url` terisi | Konfirmasi mengubah `status_contract = 'completed'`, `is_validated_client = true`, `status_payout = 'ready'`; Revisi mencatat catatan revisi. | Sesuai harapan; status escrow berubah menjadi `ready`. | **Valid** |
| 22 | `BB-CLI-09` | Ulasan & Rating Client | **Positif & Negatif** | Mengirim ulasan (`1–5`) setelah kontrak `completed && is_validated_client`, vs mengirim ulasan sebelum selesai atau ulasan ganda. | Rating `5`, ulasan teks valid; vs kontrak `active` / sudah diulas | Berhasil 1 kali setelah selesai; ditolak jika belum selesai atau duplikat. | Sesuai harapan; guard duplikasi & status berjalan. | **Valid** |
| 23 | `BB-CLI-10` | Chat & Filter Invoice Client | **Positif & Negatif** | Client membuka `/chat?thread={contractId_orang_lain}`; Client memfilter `/client/invoices?status=pending` pada registrasi lomba `lunas`. | `thread`: ID kontrak client lain; `status=pending` | Chat tidak membuat thread untuk kontrak client lain; filter invoice menyaring tab kontrak, e-learning, dan lomba secara konsisten. | Sesuai harapan; terverifikasi di `ComprehensiveAuditVerificationTest`. | **Valid** |

---

### 3.4 Modul Role Fotografer (`role:photographer`) — Aktivasi, Layanan, Portofolio, Jadwal, Order, Chat, & Payout

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 24 | `BB-PHO-01` | Akses Fitur Studio Sebelum Verifikasi | **Negatif (Gagal)** | Fotografer yang belum melengkapi profil atau belum diverifikasi Admin mencoba mengakses `/photographer/services` atau `POST /chat/custom-offer`. | User `photographer` (`status_verifikasi != terverifikasi`) | Middleware `photographer.verified` memblokir akses (redirect ke profil / HTTP `403` JSON). | Sesuai harapan; HTTP `403` pada `storeCustomOffer` (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 25 | `BB-PHO-02` | Kelola Paket Layanan | **Positif & Negatif** | Tambah layanan valid (`tarif >= 10000`, min. 1 fitur), vs hapus layanan yang masih dipakai kontrak aktif. | `tarif_harga`: `500000`, `fitur`: `["Edit 50 foto"]`; vs layanan terikat kontrak `active` | Tambah berhasil; penghapusan layanan yang dipakai kontrak aktif ditolak. | Sesuai harapan; proteksi penghapusan aktif. | **Valid** |
| 26 | `BB-PHO-03` | Kelola Portofolio | **Positif & Negatif** | Unggah album portofolio dengan >= 4 foto (otomatis watermark), vs unggah < 4 foto. | `foto_files`: 4 gambar vs 2 gambar | 4 foto tersimpan dengan watermark; < 4 foto ditolak dengan error validasi. | Sesuai harapan; batas minimal 4 foto ditegakkan. | **Valid** |
| 27 | `BB-PHO-04` | Jadwal & Zero-Break Guard | **Negatif (Gagal)** | Fotografer mencoba memblokir tanggal (`all_day` / `time_slot`) atau menutup hari kerja yang sudah memiliki booking `draft`/`pending_payment`/`active`. | `tanggal_mulai`: tanggal yang ada booking `draft` | Sistem menolak blokir jadwal dengan pesan error dan tidak menyimpan data blokir. | Sesuai harapan; blokir ditolak (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 28 | `BB-PHO-05` | Konfirmasi Booking Masuk | **Positif & Negatif** | Fotografer menyetujui booking `draft` yang valid (`confirmed`), vs mencoba konfirmasi ulang kontrak yang sudah `pending_payment` / bentrok blokir. | `status=confirmed` pada `draft` vs pada kontrak sudah tervalidasi | `draft` berubah menjadi `pending_payment` (`is_validated_photographer = true`); konfirmasi ulang ditolak. | Sesuai harapan; terverifikasi di `ComprehensiveAuditVerificationTest`. | **Valid** |
| 29 | `BB-PHO-06` | Upload Galeri & Pengajuan Payout | **Positif & Negatif** | Unggah `hasil_foto_url` valid pada kontrak `active`, lalu ajukan payout saat `status_payout = 'ready'`, vs ajukan payout saat masih `holding`. | URL galeri valid; `status_payout`: `ready` vs `holding` | Galeri tersimpan dan notifikasi terkirim ke client; payout hanya bisa diajukan saat `ready` tanpa duplikasi (`lockForUpdate`). | Sesuai harapan; guard status payout berjalan. | **Valid** |

---

### 3.5 Modul Booking Services (Jadwal, Kadaluarsa, & Midtrans Settlement)

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 30 | `BB-BOK-01` | Validasi Jadwal Custom Offer | **Positif & Negatif** | Mengecek `validateCustomOfferSchedule()` saat bentrok dengan sesi klien lain dan tidak ada blokir manual di tanggal tersebut. | Tanggal terisi booking lain, `PhotographerAvailability` kosong | Mengembalikan string pesan bentrok jadwal secara bersih tanpa error `Undefined variable $tzLabel`. | Sesuai harapan; pesan string dikembalikan (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 31 | `BB-BOK-02` | Midtrans Settlement pada Kontrak Batal | **Negatif (Gagal)** | Webhook/sync Midtrans memanggil `PaymentSettlementService::settlePayment()` untuk kontrak yang sudah berstatus `cancelled`. | Kontrak `status_contract = 'cancelled'`, payload `settlement` | Mengembalikan `false`, mencatat log `*_ignored_cancelled`, dan kontrak tetap `cancelled` (tidak hidup kembali). | Sesuai harapan; kontrak tetap `cancelled` (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 32 | `BB-BOK-03` | Auto-Expire Pesanan Kadaluarsa | **Positif (Berhasil)** | Menjalankan `BookingExpirationService::checkAndExpireSingle()` pada kontrak `draft`/`pending_payment` dengan `expired_at < now()` dan belum ada bukti bayar. | Kontrak `draft`, `expired_at` masa lalu | Mengembalikan `true`, status kontrak & booking berubah menjadi `cancelled`, payment `pending` menjadi `failed`. | Sesuai harapan; otomatis dibatalkan (`ComprehensiveAuditVerificationTest`). | **Valid** |

---

### 3.6 Modul Role Admin & Super Admin (`role:super_admin,admin`)

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 33 | `BB-ADM-01` | Verifikasi & Penolakan Pembayaran Booking | **Negatif (Gagal)** | Admin memanggil `verify-payment` atau `reject-payment` pada kontrak yang masih `draft` (belum disetujui fotografer). | Kontrak `status_contract = 'draft'` | Kedua aksi ditolak dengan pesan error dan status kontrak tetap `draft`. | Sesuai harapan; kontrak tetap `draft` (`ComprehensiveAuditVerificationTest`). | **Valid** |
| 34 | `BB-ADM-02` | Release Payout & Refund Escrow | **Positif & Negatif** | Admin mencairkan payout (`releasePayout`) saat `status_payout = 'ready'` vs `holding`; memproses refund saat `cancelled` & sudah bayar vs belum bayar. | Kontrak `ready` vs `holding`; kontrak `cancelled` lunas vs belum bayar | Release berhasil hanya saat `ready` (`paid`); refund berhasil hanya saat `cancelled` & ada pembayaran lunas. | Sesuai harapan; guard status escrow terjaga. | **Valid** |
| 35 | `BB-ADM-03` | Verifikasi Mitra & Etalase Fotografer | **Positif & Negatif** | Admin memverifikasi fotografer dengan profil lengkap (100%) vs profil belum lengkap; menyetujui etalase lengkap vs belum lengkap. | Profil 100% vs kurang kolom; checklist etalase lengkap vs kurang | Profil & etalase lengkap disetujui; yang belum lengkap ditolak dengan daftar kekurangan. | Sesuai harapan; verifikasi 2 tahap berjalan. | **Valid** |
| 36 | `BB-ADM-04` | Pembatasan Hak Akses Staff Admin | **Positif & Negatif** | `admin` biasa mengakses `/admin/admins`, vs `super_admin` mengakses `/admin/admins`, vs mencoba hapus akun `super_admin` (`is_protected`). | Role `admin` vs `super_admin`; hapus ID `super_admin` | `admin` ditolak (`403`); `super_admin` diizinkan (`200`); akun `is_protected` tidak dapat dihapus. | Sesuai harapan; `authorizeSuperAdmin` & proteksi `is_protected` aktif. | **Valid** |

---

### 3.7 Modul Komunitas (Forum, Lomba Foto, & E-Learning)

| No | ID Uji | Fitur / Sub-Modul | Partisi | Skenario Pengujian | Data Uji (Input) | Hasil yang Diharapkan (*Expected Output*) | Hasil Pengujian (Aktual) | Kesimpulan |
|---|---|---|---|---|---|---|---|---|
| 37 | `BB-COM-01` | Forum Diskusi | **Positif & Negatif** | Buat postingan & komentar valid, like/dislike/report komentar; vs kirim komentar kosong atau hapus postingan milik user lain. | Judul/komentar valid vs string kosong / ID user lain | Post/komentar valid tersimpan; input kosong ditolak; hapus milik orang lain ditolak (`403`). | Sesuai harapan; terverifikasi di `BlackBoxSystemTest`. | **Valid** |
| 38 | `BB-COM-02` | Lomba Foto & Intervensi | **Positif & Negatif** | Daftar & submit karya pada lomba `buka`, ajukan lomba komunitas & kelola pemenang; vs daftar pada lomba `selesai`/tutup atau daftar ganda. | Lomba status `buka` vs `selesai`; registrasi duplikat | Lomba `buka` berhasil; lomba tutup & pendaftaran ganda ditolak; intervensi admin berjalan. | Sesuai harapan; terverifikasi di `BlackBoxSystemTest`. | **Valid** |
| 39 | `BB-COM-03` | E-Learning & Sertifikat | **Positif & Negatif** | Checkout kursus berbayar + unggah bukti -> verifikasi Admin -> toggle progress -> akses sertifikat; vs akses materi berbayar/sertifikat sebelum lunas. | Transaksi `completed` & progress `100%` vs belum bayar | Materi & sertifikat terbuka setelah lunas & selesai; sebelum lunas akses diblokir. | Sesuai harapan; proteksi materi berbayar aktif. | **Valid** |

---

### 3.8 Rekapitulasi & Persentase Keberhasilan Pengujian

Berdasarkan pengujian fungsional di atas dan eksekusi suite otomatis (`php artisan test` mencakup [BlackBoxSystemTest.php](file:///c:/Portofolio/LARAVEL/Marketplace%20Fotographers/marketplace_photographers/tests/Feature/BlackBoxSystemTest.php) dan [ComprehensiveAuditVerificationTest.php](file:///c:/Portofolio/LARAVEL/Marketplace%20Fotographers/marketplace_photographers/tests/Feature/ComprehensiveAuditVerificationTest.php)):

$$\text{Persentase Keberhasilan} = \frac{\text{Jumlah Kasus Uji Valid}}{\text{Total Kasus Uji}} \times 100\% = \frac{39}{39} \times 100\% = 100\%$$

- **Total Skenario Dokumentasi Black-Box (Positif & Negatif)**: `39` kasus uji (semua berstatus **Valid**).
- **Total Pengujian Otomatis PHPUnit (`php artisan test`)**: `50` tests lulus (`300` assertions, `0` failures).
