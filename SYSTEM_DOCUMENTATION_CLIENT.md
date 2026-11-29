# Dokumentasi Lengkap Sistem Marketplace Fotografer (**LensMatch**)

Dokumen ini merupakan panduan teknis & fungsional menyeluruh sistem **LensMatch** yang disusun untuk kebutuhan serah terima kepada Klien. Dokumen mencakup arsitektur role, seluruh modul fitur, alur data end-to-end, serta daftar status dan transisi status pada setiap alur bisnis.

---

## 1. Gambaran Umum, Tech Stack, & Arsitektur Sistem

### 1.1 Tech Stack Lengkap
- **Backend & Database**:
  - **PHP `^8.3`** & **Laravel Framework `^13.17`** (arsitektur MVC, Eloquent ORM, Blade, Queue/Console Command).
  - **MySQL** (`db_marketplace_freelancers`) dengan transaksi atomik (`DB::transaction`) dan *row-level locking* (`lockForUpdate()`) pada alur booking, pembayaran, dan escrow.
  - **Laravel Reverb `^1.12`** (server WebSocket real-time) + **Laravel Echo `^2.6.3`** & **`pusher-js` `^8.6.0`** untuk chat real-time, status *typing*, dan pembaruan instan.
  - **Midtrans PHP SDK `^2.6`** (`midtrans/midtrans-php`) + **Midtrans Snap.js** untuk *payment gateway* (mendukung skema Full 100% dan DP 30% + pelunasan otomatis 70%).
  - **Laravolt Indonesia `^0.41.0`** untuk data wilayah administratif Indonesia (Provinsi & Kabupaten/Kota).
  - **`WatermarkService`** (pemrosesan gambar sisi server) untuk auto-watermark pada setiap foto album portofolio fotografer.
- **Frontend & UI Libraries**:
  - **Vite `^8.0.0`**, **Tailwind CSS `^4.0.0`**, **Alpine.js `^3.16.1`** (`@alpinejs/collapse`, `@alpinejs/persist`).
  - **Leaflet.js `1.9.4`** untuk peta interaktif pemilihan lokasi acara.
  - **Flatpickr `^4.6.13`** (kalender tanggal), **FullCalendar `^6.1.21` / `^7.0.2`** (kalender jadwal), **Chart.js `^4.5.1`** & **ApexCharts `^6.8.0`** (grafik pendapatan & analitik), **Swiper `^14.1.0`** (slider).

### 1.2 Arsitektur Peta Interaktif (Leaflet + Tampilan Google Maps)
- **Mengapa Tampilan Peta Menyerupai Google Maps Tanpa Biaya Google Maps API Key?**
  - Engine peta menggunakan **Leaflet.js `1.9.4`** (open-source).
  - Lapisan gambar peta (*Tile Layer*) menggunakan **Google Tile Server** (`https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}` untuk mode **Peta Jalan** dan `lyrs=y` untuk mode **Satelit**, melalui subdomain `mt0`–`mt3`, `maxZoom: 20`) dengan kontrol switcher layer di kanan atas peta.
  - **Autocomplete Pencarian Lokasi & Reverse Geocoding** (saat klik/geser pin peta) menggunakan **Photon (Komoot)** dengan **fallback otomatis ke OpenStreetMap Nominatim** (`countrycodes=id`).
  - Koordinat `latitude` dan `longitude` yang tersimpan digunakan oleh backend (`BookingScheduleService`) untuk fitur **Bypass Jeda Spare Time 1 Lokasi (`<= 500 meter`)** serta menghasilkan tautan Google Maps petunjuk arah pada pesan chat pembuka booking.

### 1.3 Arsitektur Payment Gateway (Midtrans Dual-Trigger + Transfer Manual)
- **Dual-Trigger Settlement**: Mendukung **Webhook Server-to-Server** (`POST /midtrans/webhook` dengan verifikasi SHA-512 `signature_key`) dan **Fast Sync Callback Browser** (`POST /pembayaran/{id}/sync-status` dari event `onSuccess` Snap.js) agar tetap berjalan lancar baik di server produksi maupun pengujian localhost tanpa Ngrok.
- **Idempoten**: `PaymentSettlementService::settlePayment()` menjamin pembayaran yang sama tidak diproses dua kali dan menolak mengaktifkan kontrak yang sudah `cancelled`.
- **Transfer Bank Manual**: Client mengunggah bukti transfer yang diverifikasi/ditolak oleh Admin melalui panel transaksi.

### 1.4 Arsitektur Role (4 Role Utama + Guest)
  1. **Guest (Publik)**: Akses baca katalog, profil fotografer terpublish, forum, lomba, e-learning, dan halaman bantuan.
  2. **Client (`role:client`)**: Penyewa jasa fotografer (UI marketplace universal).
  3. **Photographer (`role:photographer`)**: Mitra fotografer (Dashboard Studio).
  4. **Admin (`role:admin`) & Super Admin (`role:super_admin`, `is_protected = true`)**: Pengelola operasional, verifikasi, escrow, dan moderasi (Dashboard Backoffice).

---

## 2. Modul 1 — Autentikasi, Keamanan Akun, & Profil

### 2.1 Alur Data
1. **Registrasi (`POST /register`)**:
   - Validasi **1 Email = 1 Akun** (`users.email` unique) dan **1 Nomor Telepon/WhatsApp = 1 Akun Lintas Role** (`UniquePhoneNumber` menormalisasi `08...` / `+62...` / `62...` dan memeriksa `role_clients`, `role_photographers`, dan `role_admins`).
   - Sistem otomatis membuat record profil `RoleClient` atau `RolePhotographer` sesuai pilihan role.
2. **Login (`POST /login`) & Ingat Saya**:
   - Mendukung checkbox *Ingat Saya* (`remember_token` di `users`).
   - Akun dengan `is_suspended = true` langsung ditolak saat login dan menampilkan alasan penangguhan.
3. **Proteksi Sesi Berkelanjutan (`EnsureNotSuspended` & `RoleMiddleware`)**:
   - Seluruh route web dilindungi `EnsureNotSuspended`. Jika Admin membekukan akun saat pengguna sedang login, sesi otomatis di-logout pada request berikutnya (termasuk endpoint non-role seperti `/profile/*`, `/notifications/*`, `/pembayaran/*`).
4. **Lupa & Reset Kata Sandi (`/forgot-password`, `/reset-password`)**:
   - Token di-hash pada tabel `password_reset_tokens` (masa berlaku 60 menit) dan langsung dihapus setelah kata sandi diperbarui.
5. **Pengelolaan Profil & Kata Sandi (`/profile`)**:
   - Validasi kata sandi lama (`Hash::check`), upload avatar, serta validasi `UniquePhoneNumber($user->id)` saat memperbarui nomor WhatsApp.

### 2.2 Status Akun (`users`)

| Field / Status | Nilai | Arti & Dampak di Sistem |
|---|---|---|
| `role` | `client`, `photographer`, `admin`, `super_admin` | Menentukan area dashboard & hak akses middleware `role:...`. |
| `is_suspended` | `false` (Aktif) / `true` (Dibekukan) | Jika `true`, akun otomatis logout dan diblokir dari seluruh fitur login/transaksi; etalase fotografer juga otomatis disembunyikan. |
| `email_verified_at` | `null` / timestamp | Menandakan status verifikasi email (dapat dibantu verifikasi manual oleh Admin lewat fitur *Bantuan Aktivasi*). |
| `is_protected` | `false` / `true` | Khusus `super_admin`: akun terkunci permanen dari penghapusan. |

---

## 3. Modul 2 — Aktivasi Mitra Fotografer & Katalog Publik

### 3.1 Alur Data Aktivasi 2 Tahap
1. **Tahap 1 — Verifikasi Profil Mitra**:
   - Fotografer melengkapi profil (`nama`, `email`, `nomor_telepon`, `link_sosmed`, `province_code`, `city_code`, `alamat`, `categories`, `deskripsi_bio` >= 15 karakter, `foto`, `foto_sampul`, `nama_bank`, `nomor_rekening`, `atas_nama_rekening`).
   - Admin meninjau: jika disetujui -> `status_verifikasi = 'terverifikasi'` (`is_verified = true`), sehingga middleware `photographer.verified` terbuka (dapat kelola layanan, portofolio, jadwal, chat penawaran khusus). Jika ditolak -> `status_verifikasi = 'ditolak'` disertai `catatan_penolakan`.
2. **Tahap 2 — Kelengkapan & Persetujuan Etalase Publik**:
   - Fotografer wajib memiliki minimal **1 paket layanan valid** (`tarif_harga > 0`, deskripsi terisi), **1 album portofolio** (minimal 4 foto), dan **minimal 1 hari operasional buka** (`jadwal_dikonfirmasi = true`).
   - Fotografer mengajukan tayang etalase (`status_etalase = 'menunggu'`). Admin dapat menyetujui (`disetujui`), menolak (`ditolak` + catatan), atau mencabut tayang (`belum_diajukan`).
   - Integritas otomatis (`syncStorefrontIntegrity()`): jika fotografer menghapus layanan/portofolio terakhir atau menutup semua hari kerja, etalase otomatis dinonaktifkan sementara hingga syarat terpenuhi lagi.
3. **Katalog Publik (`/`, `/fotografer`, `/fotografer/katalog`)**:
   - `RolePhotographer::published()` hanya menampilkan fotografer yang lolos Tahap 1, Tahap 2, dan `is_suspended = false`.
   - Kategori di Beranda & `/fotografer` diurutkan otomatis oleh `Category::popularOrdered()` (berdasarkan jumlah kontrak `active`/`completed` terbanyak, fallback jumlah fotografer terpublish terbanyak).

### 3.2 Daftar Status Mitra Fotografer (`role_photographers`)

| Kolom | Nilai Status | Keterangan |
|---|---|---|
| `status_verifikasi` | `menunggu` | Profil baru daftar atau baru diajukan ulang setelah revisi; menunggu ACC Admin. |
| | `terverifikasi` | Profil disetujui Admin (`is_verified = true`); fitur studio terbuka. |
| | `ditolak` | Ditolak Admin dengan `catatan_penolakan`; fotografer harus memperbarui profil untuk pengajuan ulang. |
| `status_etalase` | `belum_diajukan` | Belum diajukan tayang atau tayang etalase sedang dicabut. |
| | `menunggu` | Menunggu review tayang etalase oleh Admin. |
| | `disetujui` | Etalase aktif tayang di katalog publik & siap menerima booking. |
| | `ditolak` | Pengajuan etalase ditolak Admin dengan `catatan_penolakan_etalase`. |

---

## 4. Modul 3 — Layanan, Portofolio, & Manajemen Jadwal Fotografer

### 4.1 Alur Data
1. **Paket Layanan (`photographer_services` & `service_details`)**:
   - Mengatur tarif per jam, rincian benefit, serta konfigurasi **Spare Time** (jeda sebelum & sesudah sesi: `0/30/60/90/120/180` menit) dan opsi **Bypass 1 Lokasi (`<= 500m`)** jika venue berada dalam radius 500 meter.
   - Layanan yang masih digunakan kontrak aktif tidak dapat dihapus.
2. **Portofolio (`photographer_portofolios` & `portofolio_medias`)**:
   - Minimal 4 foto per album; setiap foto otomatis diberi watermark oleh `WatermarkService`.
3. **Jadwal Mingguan & Tanggal Libur (`photographer_working_hours` & `photographer_availability`)**:
   - Default 7 hari kerja adalah Libur (`is_open = false`) sampai fotografer mengaktifkannya.
   - **Zero-Break Guard**: Fotografer dilarang menutup hari operasional, memperpendek jam buka, atau memblokir tanggal/jam libur apabila terdapat pesanan berstatus `draft`, `approved`, `pending_payment`, atau `active` pada rentang jadwal tersebut.
   - Blokir tanggal yang sudah lewat (`tanggal < hari ini`) berstatus `Sudah Lewat` di panel fotografer dan tidak memengaruhi booking baru.

---

## 5. Modul 4 — Booking Reguler, Custom Offer Chat, Pembayaran, & Escrow

### 5.1 Alur Data Booking Reguler & Custom Offer
1. **Booking Reguler (`BookingController::store`)**:
   - Client memilih layanan, tanggal, jam bulat (`HH:00`), dan lokasi (opsional koordinat peta).
   - Validasi menggunakan `DB::transaction()` + `lockForUpdate()` pada `RolePhotographer` dan `BookingScheduleService::validateRegularBookingSlot()`.
   - Sistem membuat `Contract` (`status_contract = 'draft'`, `is_validated_photographer = false`), `ContractBooking` (`status_booking = 'pending'`), dan record `Payment` awal (`pending`).
   - Tenggat respon awal fotografer dihitung adaptif (`expired_at`).
2. **Custom Plan Request & Penawaran Khusus via Chat (`ChatController`)**:
   - Client mengirim permintaan custom plan ke chat -> Fotografer (yang terverifikasi & `isFeatureUnlocked()`) mengirim **Penawaran Khusus** (`ChatCustomOffer`, status `pending`) dengan validasi `validateCustomOfferSchedule()`.
   - Jika Client menyetujui (`acceptCustomOffer`), sistem langsung membuat `Contract` (`status_contract = 'pending_payment'`, `is_validated_photographer = true`) dan `Payment` awal (`full` atau `dp` 30%), sehingga langsung masuk tahap pembayaran.
3. **Persetujuan Fotografer (`PhotographerBookingController::updateStatus`)**:
   - **Terima (`confirmed`)**: Memastikan kontrak belum pernah divalidasi, jadwal belum terlewati, dan tidak bentrok blokir jadwal -> `status_contract = 'pending_payment'`, `is_validated_photographer = true`, `status_booking = 'confirmed'`, serta menghitung ulang batas waktu pembayaran dinamis (`calculatePaymentDeadline()`).
   - **Tolak (`cancelled`)**: Mencatat alasan ke `contract_cancellations` (`dibatalkan_oleh = 'photographer'`).
4. **Pembayaran (Midtrans Snap & Transfer Manual)**:
   - Sebelum fotografer menyetujui (`draft` / `pending` tanpa validasi fotografer), endpoint pembayaran manual (`confirmPayment`), Midtrans (`getSnapToken`), maupun verifikasi Admin (`verifyPayment`/`rejectPayment`) seluruhnya **diblokir**.
   - **Skema Pembayaran**: `full` (100%) atau `dp` (Uang Muka 30% + tagihan pelunasan otomatis 70% diterbitkan setelah DP terverifikasi).
   - **Midtrans (`BookingPaymentController`)**: `getSnapToken` -> Snap.js -> `syncStatus` / `handleWebhook` (validasi SHA-512 signature) -> `PaymentSettlementService::settlePayment()` (idempoten, menolak kontrak `cancelled`) -> `status_contract = 'active'`, `status_payout = 'holding'`.
   - **Transfer Manual**: Client unggah bukti -> Admin verifikasi (`verifyPayment`) -> `status_contract = 'active'`, `status_payout = 'holding'`. Jika ditolak (`rejectPayment`), kontrak kembali ke `pending_payment` untuk unggah ulang.
5. **Auto-Expire (`BookingExpirationService`)**:
   - Dijalankan otomatis saat halaman booking/invoice dibuka maupun via scheduler command `ExpireUnpaidBookingsCommand`.
   - Kontrak `draft`/`pending`/`pending_payment`/`approved` yang melewati `expired_at` atau waktu mulai sesi (dan belum punya bukti transfer pending / pembayaran `completed`) otomatis dibatalkan (`cancelled`) di dalam `DB::transaction` + `lockForUpdate()`.
6. **Reschedule, Galeri, Validasi Client, & Escrow Payout 90%**:
   - **Reschedule**: Client atau Fotografer dapat mengajukan jadwal ulang (`reschedule_status = 'pending'`); pihak lawan menerima (`accepted` + validasi bentrok ulang) atau menolak (`rejected`).
   - **Galeri & Revisi**: Fotografer mengunggah `hasil_foto_url`. Client dapat meminta revisi (`requestRevision`) atau menekan **Konfirmasi Selesai** (`confirmGallery`) -> `status_contract = 'completed'`, `is_validated_client = true`, `status_payout = 'ready'`.
   - **Pencairan & Refund**: Fotografer mengajukan pencairan (`requestPayout`), Admin mencairkan 90% bersih ke rekening fotografer (`releasePayout` -> `status_payout = 'paid'`, 10% menjadi `fee_marketplace`). Jika dibatalkan setelah ada pembayaran lunas, Admin memproses refund (`processRefund` -> `status_payout = 'refunded'`).

### 5.2 Daftar Status Booking, Pembayaran, & Escrow

| Tabel & Kolom | Nilai Status | Keterangan |
|---|---|---|
| `contracts.status_contract` | `draft` | Booking reguler baru diajukan Client; menunggu persetujuan Fotografer. |
| | `pending_payment` | Disetujui Fotografer (atau Custom Offer diterima Client); menunggu pembayaran Client. |
| | `approved` | Status persetujuan transisi (kompatibilitas sistem). |
| | `active` | Pembayaran awal (Full atau DP 30%) telah terverifikasi; sesi pemotretan aktif & dana ditahan di escrow. |
| | `completed` | Galeri hasil foto telah diunggah & dikonfirmasi selesai oleh Client (`is_validated_client = true`). |
| | `cancelled` | Dibatalkan oleh Client, Fotografer, atau otomatis kadaluarsa oleh sistem (`expired_at` / sesi lewat). |
| `contracts.status_payout` | `null` | Belum ada dana masuk yang ditahan di escrow. |
| | `holding` | Dana pembayaran masuk dan ditahan di escrow sistem hingga Client mengonfirmasi galeri selesai. |
| | `ready` | Client telah mengonfirmasi galeri (`completed`); dana 90% siap diajukan & dicairkan ke Fotografer. |
| | `paid` | Dana 90% telah dicairkan Admin ke rekening Fotografer (`payout_at` terisi). |
| | `refunded` | Dana transaksi yang dibatalkan telah dikembalikan Admin ke Client. |
| `contract_bookings.status_booking` | `pending` | Menunggu konfirmasi Fotografer. |
| | `confirmed` | Jadwal sesi disetujui Fotografer / pembayaran aktif. |
| | `completed` | Galeri foto telah diunggah / sesi selesai. |
| | `cancelled` | Jadwal sesi dibatalkan. |
| `contract_bookings.reschedule_status` | `null` / `pending` / `accepted` / `rejected` | Status pengajuan jadwal ulang antara Client dan Fotografer (`reschedule_by`: `client` / `photographer`). |
| `payments.payment_status` | `pending` | Tagihan menunggu pembayaran atau menunggu verifikasi bukti transfer oleh Admin. |
| | `completed` | Pembayaran lunas / terverifikasi (Midtrans settlement atau ACC Admin). |
| | `failed` | Tagihan gagal / kadaluarsa / kontrak dibatalkan. |
| `chat_custom_offers.status` | `pending` / `accepted` / `rejected` | Status penawaran khusus yang dikirim Fotografer melalui Chat. |

---

## 6. Modul 5 — Ulasan & Rating Dua Arah

### 6.1 Alur Data & Status
- **Ulasan Client ke Fotografer (`testimonials`)**: Hanya dapat dibuat oleh Client pemilik kontrak setelah `status_contract === 'completed' && is_validated_client === true` (maksimal 1 ulasan per kontrak). Admin dapat menyembunyikan (`is_hidden = true`) atau menghapus ulasan spam.
- **Penilaian Fotografer ke Client (`photographer_client_reviews`)**: Fotografer dapat menilai ketepatan waktu, komunikasi, dan kerjasama Client setelah kontrak `completed && is_validated_client === true`.

---

## 7. Modul 6 — Forum Komunitas

### 7.1 Alur Data & Status
- **Postingan (`forum_posts`) & Komentar (`forum_comments`)**: Pembuatan postingan & komentar baru untuk Fotografer melewati middleware `photographer.verified`. Interaksi like/dislike (`likes`, `dislikes`), laporan komentar (`forum_comment_reports`), dan hapus konten milik sendiri tersedia bagi pengguna terautentikasi.
- **Moderasi Admin (`Admin\ForumController`)**: Admin dapat memantau komentar terlapor, menghapus postingan/komentar pelanggar, atau mengabaikan laporan (`dismissReports`).

| Tabel & Kolom | Nilai Status | Keterangan |
|---|---|---|
| `forum_comment_reports.status` | `pending` | Laporan komentar masuk menunggu tinjauan Admin. |
| `forum_comment_reports` (aksi) | Dihapus / Diabaikan (`dismissed`) | Admin menghapus komentar terlapor atau menutup laporan sebagai aman. |

---

## 8. Modul 7 — Lomba Foto (Official & Komunitas)

### 8.1 Alur Data
1. **Kategori Lomba**:
   - **Official (`official`)**: Dibuat dan dikelola langsung oleh Admin (`biaya_pendaftaran` atau gratis).
   - **Komunitas (`komunitas` / `community`)**: Diajukan oleh Fotografer terverifikasi (`ContestProposalController`), ditinjau oleh Admin (`approve` / `reject`). Jika disetujui dan berbayar, pembagian hasil mengikuti skema **90% penyelenggara / 10% komisi marketplace** (escrow).
2. **Pendaftaran & Karya Peserta (`contest_registrations` & `contest_participants`)**:
   - Peserta mendaftar (jika berbayar, unggah bukti transfer -> diverifikasi Penyelenggara/Admin -> `status_pembayaran = 'lunas'` & `status_pendaftaran = 'disetujui'`), lalu mengirim karya (`contest_participants`).
3. **Penentuan Pemenang & 4 Intervensi Admin**:
   - Penyelenggara/Admin menetapkan pemenang (`setWinner`).
   - Admin memiliki 4 kontrol intervensi: `forceClose` (tutup paksa), `disqualifySubmission` (diskualifikasi karya), `revokeWinner` (cabut status pemenang), dan `toggleHoldPayout` (tahan/buka pencairan dana penyelenggara), serta `payoutContest` untuk mencairkan dana 90% ke penyelenggara.

### 8.2 Daftar Status Lomba Foto

| Tabel & Kolom | Nilai Status | Keterangan |
|---|---|---|
| `photo_contests.status` | `pending_review` | Proposal lomba komunitas menunggu persetujuan Admin. |
| | `buka` | Lomba aktif dibuka untuk pendaftaran & pengumpulan karya. |
| | `selesai` | Lomba telah berakhir / ditutup (`forceClose` atau melewati `end_date`). |
| | `ditolak` | Proposal lomba komunitas ditolak Admin. |
| `photo_contests.status_payout_penyelenggara` | `holding` / `held` / `ready` / `paid` | Status escrow dana pendaftaran lomba komunitas (dapat ditahan oleh `toggleHoldPayout` atau dicairkan oleh `payoutContest`). |
| `contest_registrations.status_pendaftaran` | `menunggu_verifikasi` / `pending` | Menunggu verifikasi pendaftaran/pembayaran. |
| | `disetujui` | Peserta sah mengikuti lomba dan dapat mengunggah karya. |
| | `ditolak` | Pendaftaran ditolak oleh Penyelenggara/Admin. |
| `contest_registrations.status_pembayaran` | `gratis` | Lomba tanpa biaya pendaftaran. |
| | `menunggu_pembayaran` | Lomba berbayar, peserta belum mengunggah bukti bayar. |
| | `menunggu_konfirmasi` | Bukti bayar telah diunggah, menunggu verifikasi. |
| | `lunas` | Pembayaran pendaftaran terverifikasi lunas. |
| `contest_participants.status` | `pending` / `lolos` / `winner` / `ditolak` / `disqualified` | Status kurasi karya peserta (menunggu, lolos, pemenang, ditolak, atau didiskualifikasi Admin). |

---

## 9. Modul 8 — E-Learning Fotografi

### 9.1 Alur Data
1. **Manajemen Kurikulum (`Admin\ElearningController`)**: Admin membuat kursus berbayar/gratis beserta modul & lesson (video/teks/gambar), serta dapat menandai lesson tertentu sebagai pratinjau gratis (`is_free_preview`).
2. **Checkout & Verifikasi (`Public\ElearningController` & `Admin\TransactionController`)**:
   - Untuk kursus berbayar, pengguna melakukan checkout dan mengunggah `bukti_transfer` (`elearning_transactions`, `payment_status = 'pending'`).
   - Admin memverifikasi (`verifyElearningPayment` -> `payment_status = 'completed'`, otomatis membuat `ELearningProgress`) atau menolak (`rejectElearningPayment` -> `payment_status = 'failed'`).
3. **Belajar, Progress, & Sertifikat**:
   - Akses materi berbayar dan toggle progress lesson (`toggleLessonProgress`) dikunci hingga transaksi berstatus `completed`.
   - Setelah seluruh lesson selesai (`progress_percentage = 100`, `status = 'selesai'`), pengguna berhak membuka/mencetak sertifikat (`/elearning/{slug}/certificate`).

### 9.2 Daftar Status E-Learning

| Tabel & Kolom | Nilai Status | Keterangan |
|---|---|---|
| `elearning_transactions.payment_status` | `pending` | Menunggu verifikasi bukti transfer oleh Admin. |
| | `completed` | Pembayaran lunas terverifikasi; seluruh materi kursus terbuka. |
| | `failed` | Pembayaran ditolak Admin / gagal. |
| `e_learning_progress.status` | `belum_mulai` | Terdaftar tetapi belum ada lesson yang diselesaikan (`0%`). |
| | `sedang_belajar` | Sedang mempelajari materi (`1%–99%`). |
| | `selesai` | Seluruh lesson selesai (`100%`, `completed_at` terisi); sertifikat terbuka. |

---

## 10. Modul 9 — Notifikasi, Chat Real-Time, & Log Aktivitas

### 10.1 Chat Real-Time (`ChatController` & `routes/channels.php`)
- **Otorisasi Channel WebSocket (Laravel Reverb)**:
  - `App.Models.User.{id}` dan `user.{id}`: hanya dapat didengarkan oleh pemilik `id` tersebut.
  - `chat.{chatBookingId}`: hanya dapat didengarkan oleh Client pemilik thread, Fotografer pemilik thread, atau `admin`/`super_admin`.
- **Aturan Pesan & Lampiran**:
  - Pesan teks maksimal **2.000 karakter**; lampiran gambar (`jpeg, png, jpg, webp`) maksimal **5 MB**.
  - **Edit Pesan**: hanya pengirim asli, tidak berlaku untuk pesan yang sudah dihapus, batas waktu edit **15 menit** sejak dikirim (`is_edited = true`, `edited_at`).
  - **Hapus Pesan**: mendukung 2 mode — `for_everyone` (khusus pengirim, menghapus file lampiran dari storage & menandai `deleted_for_all = true`) dan `for_me` (menyimpan ID user di `deleted_by_users`).
  - **Indikator Real-Time**: status mengetik (`setTyping` via Cache), status online (`last_seen_at`), dan *reply-to message* dalam thread yang sama.

### 10.2 Notifikasi & Pengingat Otomatis
- **Notifikasi In-App (`notifications`)**: Dikirim otomatis pada setiap perubahan status penting (booking baru, persetujuan, pembayaran, upload galeri, revisi, payout, refund, verifikasi mitra/etalase, lomba, e-learning, bantuan aktivasi CS, dan keamanan akun). Status: `is_read` (`false` / `true`).
- **Pengingat Sesi H-1 & Hari-H (`dispatchUrgentSessionNotification`)**: Mendeteksi sesi aktif mendatang dan mengirim pengingat tanpa duplikasi di hari yang sama.
- **Polling Badge Studio Fotografer**: Endpoint `/photographer/bookings/pending-count` menghitung antrian booking masuk secara real-time.

### 10.3 Log Aktivitas (`activity_logs`)
- Mencatat jejak audit (`log_name`, `description`, `subject_type`, `subject_id`, `properties`) untuk seluruh aksi krusial Admin, Fotografer, Client, dan sistem auto-expire (`ExpireUnpaidBookingsCommand`). Super Admin dapat membersihkan log lama dengan batas **7–365 hari**.

---

## 11. Detail Teknis Tambahan (Aturan Batas, Penomoran, & Cetak Dokumen)

### 11.1 Format Kode Referensi Sistem
- **Kode Kontrak**: `KTRK-00001` (5 digit zero-padded ID kontrak).
- **Invoice Booking Reguler / Pelunasan / Custom Offer**: `INV-YYYYMMDD-XXXXXX`, `INV-DP-YYYYMMDD-XXXXXX`, `INV-LNS-YYYYMMDD-XXXXXX`, `INV-ODP-YYYYMMDD-XXXXXX`, `INV-OFR-YYYYMMDD-XXXXXX`, atau `INV-LM-YYYY-XXXX`.
- **Registrasi Lomba**: `REG-LMB-0001`.

### 11.2 Tenggat Pembayaran Adaptif (`Contract::calculatePaymentDeadline()`)
- **Sesi > 24 jam (H-2 ke atas)**: batas waktu **24 jam**.
- **Sesi 12–24 jam (H-1)**: batas waktu **6 jam** (maksimal H-3 jam sebelum sesi).
- **Sesi 3–12 jam (Same-day)**: batas waktu **1 jam** (maksimal H-1,5 jam sebelum sesi).
- **Sesi < 3 jam**: batas waktu **15–30 menit** (maksimal H-15 menit sebelum sesi).

### 11.3 Batas Validasi Input & Ukuran Berkas
- **Foto Profil / Avatar** (`foto_file`), **Bukti Transfer Booking**, **Bukti Payout Admin**, **Foto Kategori**: gambar (`jpeg, png, jpg, webp`) maksimal **10 MB**.
- **Foto Sampul Fotografer** (`foto_sampul_file`): maksimal **20 MB**.
- **Lampiran Chat**: maksimal **5 MB**.
- **Tarif Minimal**: Paket layanan reguler minimal **Rp 10.000/jam** (`nama_layanan` 3–100 karakter, `deskripsi_layanan` 15–1.000 karakter); Penawaran Khusus Chat minimal **Rp 50.000** (durasi same-day minimal **60 menit**).
- **Custom FAQ Fotografer**: `pertanyaan` 5–255 karakter, `jawaban` 10–2.500 karakter, `urutan` `1–999`.

### 11.4 Fitur Pendukung Client, Cetak Dokumen, & Master Data
- **Halaman Client Tambahan**:
  - `/client/invoices`: Rekap tagihan 3 tab (Booking, E-Learning, Pendaftaran Lomba berbayar) dengan filter status terpadu.
  - `/client/activities`: Riwayat aktivitas E-Learning (sinkronisasi otomatis transaksi `completed` ke `ELearningProgress`), Lomba, dan Forum.
  - `/client/favorites`: Daftar fotografer favorit (`toggle` hanya ke fotografer `published()`).
- **Dokumen Cetak Print/PDF Ready**:
  - Invoice Booking (`/pembayaran/{id}/cetak`), Invoice E-Learning (`/elearning/transaksi/{id}/cetak`), dan Laporan Keuangan Fotografer (`/photographer/reports/export`).
- **Master Kategori & Wilayah**:
  - Soft-delete kategori otomatis menambahkan suffix `[deleted-{id}]` pada nama dan `-deleted-{id}` pada slug agar nama kategori lama tetap dapat didaftarkan ulang; penghapusan ditolak jika masih terhubung ke fotografer atau portofolio.
  - Data wilayah Indonesia menggunakan `laravolt/indonesia` (Provinsi & Kota/Kabupaten via `/api/cities/{provinceCode}`).

---

## 12. Dokumen Terkait
- Standar Teknis & Aturan Pengembangan: [README.md](file:///c:/Portofolio/LARAVEL/Marketplace%20Fotographers/marketplace_photographers/README.md)
- Dokumentasi Role, Alur Singkat, & Skema Black-Box Testing (EP/BVA): [ROLE_FLOW_AND_BLACKBOX_TESTING.md](file:///c:/Portofolio/LARAVEL/Marketplace%20Fotographers/marketplace_photographers/ROLE_FLOW_AND_BLACKBOX_TESTING.md)
