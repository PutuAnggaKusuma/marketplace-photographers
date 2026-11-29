<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\PhotoContest;
use App\Models\PhotographerService;
use App\Models\RoleClient;
use App\Models\RolePhotographer;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BlackBoxSystemTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $role, array $overrides = []): User
    {
        $suffix = uniqid();
        return User::create(array_merge([
            'nama' => 'Test ' . ucfirst($role) . ' ' . $suffix,
            'email' => "blackbox_{$role}_{$suffix}@example.test",
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'email_verified_at' => now(),
            'is_active' => true,
        ], $overrides));
    }

    public function test_public_pages_render_without_errors_or_leaked_js(): void
    {
        $urls = [
            '/',
            '/fotografer',
            '/fotografer/katalog',
            '/fotografer/katalog?q=tidak_ada_hasil_xyz_999',
            '/forum',
            '/lomba',
            '/e-learning',
            '/login',
            '/register',
            '/forgot-password',
        ];

        foreach ($urls as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $response->assertDontSee('}); } }">', false);
        }
    }

    public function test_auth_register_login_and_logout_valid_and_invalid(): void
    {
        // Invalid register: empty name, short password & non-numeric phone
        $badReg = $this->post('/register', [
            'nama' => '',
            'role' => 'client',
            'nomor_telepon' => 'abc',
            'email' => 'not-an-email',
            'password' => '123',
        ]);
        $badReg->assertSessionHasErrors(['nama', 'nomor_telepon', 'email', 'password']);

        // Valid register
        $email = 'bb_client_' . uniqid() . '@example.test';
        $goodReg = $this->post('/register', [
            'nama' => 'Client BlackBox',
            'role' => 'client',
            'nomor_telepon' => '0819' . random_int(10000000, 99999999),
            'email' => $email,
            'password' => 'Password123!',
        ]);
        $goodReg->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'client']);

        // Logout POST & GET fallback
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get('/logout')->assertRedirect('/');

        // Invalid login: wrong password
        $badLogin = $this->post('/login', [
            'email' => $email,
            'password' => 'WrongPassword!',
        ]);
        $badLogin->assertSessionHasErrors(['email']);
        $this->assertGuest();

        // Valid login
        $user = User::where('email', $email)->firstOrFail();
        $user->update(['email_verified_at' => now()]);
        $goodLogin = $this->post('/login', [
            'email' => $email,
            'password' => 'Password123!',
        ]);
        $goodLogin->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_rbac_access_control_valid_and_invalid(): void
    {
        // Guest blocked from protected routes
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/photographer/dashboard')->assertRedirect('/login');
        $this->get('/client/bookings')->assertRedirect('/login');

        // Client cannot access admin or photographer dashboards
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        $this->actingAs($clientUser)->get('/admin/dashboard')->assertRedirect();
        $this->actingAs($clientUser)->get('/photographer/dashboard')->assertRedirect();

        // Client pages render 200
        foreach (['/client/bookings', '/client/galleries', '/client/invoices', '/client/activities', '/client/favorites', '/chat'] as $url) {
            $res = $this->actingAs($clientUser)->get($url);
            $res->assertStatus(200);
            $res->assertDontSee('}); } }">', false);
        }

        // Admin pages render 200
        $adminUser = $this->makeUser('super_admin');
        foreach ([
            '/admin/dashboard',
            '/admin/transactions',
            '/admin/photographers',
            '/admin/users',
            '/admin/contests',
            '/admin/elearning',
            '/admin/categories',
            '/admin/reviews',
            '/admin/forum',
            '/admin/activity-logs',
        ] as $url) {
            $this->actingAs($adminUser)->get($url)->assertStatus(200);
        }

        // Photographer pages render 200 (using existing verified/unlocked photographer)
        $publishedPhotographer = RolePhotographer::published()->with('user')->first();
        if ($publishedPhotographer && $publishedPhotographer->user) {
            foreach ([
                '/photographer/dashboard',
                '/photographer/profile',
                '/photographer/services',
                '/photographer/portfolio',
                '/photographer/availability',
                '/photographer/bookings',
                '/photographer/reports',
                '/photographer/chat',
            ] as $url) {
                $this->actingAs($publishedPhotographer->user)->get($url)->assertStatus(200);
            }
        }
    }

    public function test_booking_valid_and_invalid_inputs(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        $photographer = RolePhotographer::published()->whereHas('services')->with('services')->firstOrFail();
        $service = $photographer->services->firstOrFail();

        // Invalid booking: empty & past date
        $badBooking = $this->actingAs($clientUser)->post('/booking/store', [
            'photographer_id' => $photographer->id,
            'service_id' => $service->id,
            'tanggal_sesi' => now()->subDays(2)->format('Y-m-d'),
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'lokasi_acara' => '',
        ]);
        $badBooking->assertSessionHasErrors(['tanggal_sesi', 'lokasi_acara']);

        // Valid booking (using guaranteed free future date)
        $futureDate = now()->addYear()->addDays(15)->format('Y-m-d');
        $goodBooking = $this->actingAs($clientUser)->post('/booking/store', [
            'photographer_id' => $photographer->id,
            'service_id' => $service->id,
            'tanggal_sesi' => $futureDate,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'lokasi_acara' => 'Jakarta Selatan',
        ]);
        $goodBooking->assertRedirect();
        $this->assertDatabaseHas('contracts', [
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
        ]);
    }

    public function test_transaction_state_guards_reject_invalid_transitions(): void
    {
        $adminUser = $this->makeUser('super_admin');
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $photoUser = $this->makeUser('photographer');
        $photographer = RolePhotographer::create([
            'id_user' => $photoUser->id,
            'nama' => $photoUser->nama,
            'nomor_telepon' => '08123456780',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 500000,
            'payment_type' => 'full',
            'status_contract' => 'cancelled',
            'status_payout' => 'holding',
        ]);

        // Invalid: verifyPayment on cancelled contract
        $this->actingAs($adminUser)
            ->post("/admin/transactions/{$contract->id}/verify-payment")
            ->assertSessionHas('error');

        // Invalid: releasePayout when status_payout != ready
        $this->actingAs($adminUser)
            ->post("/admin/transactions/{$contract->id}/release-payout")
            ->assertSessionHas('error');

        // Invalid: processRefund when no completed payment exists
        $this->actingAs($adminUser)
            ->post("/admin/transactions/{$contract->id}/refund")
            ->assertSessionHas('error');
    }

    public function test_contest_review_forum_and_photographer_invalid_and_valid_cases(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Review invalid: rating > 5 and non-existent contract
        $this->actingAs($clientUser)->post('/client/reviews', [
            'id_contract' => 999999,
            'rating' => 6,
            'deskripsi_review' => 'abc',
        ])->assertSessionHasErrors(['id_contract', 'rating', 'deskripsi_review']);

        // Forum invalid: empty post
        $this->actingAs($clientUser)->post('/forum/store', [
            'judul' => '',
            'deskripsi' => '',
        ])->assertSessionHasErrors(['judul', 'deskripsi']);

        // Forum valid: create post
        $title = 'Judul Diskusi BlackBox ' . uniqid();
        $this->actingAs($clientUser)->post('/forum/store', [
            'judul' => $title,
            'deskripsi' => 'Isi diskusi black box testing yang valid.',
        ])->assertRedirect();
        $this->assertDatabaseHas('forum_posts', ['judul' => $title]);

        // Contest invalid: register on closed contest
        $roleAdminId = \App\Models\RoleAdmin::value('id') ?? \App\Models\RoleAdmin::create([
            'id_user' => $this->makeUser('super_admin')->id,
            'nama' => 'Admin BlackBox',
        ])->id;

        $closedContest = PhotoContest::create([
            'id_admin' => $roleAdminId,
            'judul_lomba' => 'Lomba Tutup Test',
            'deskrpisi_lomba' => 'Deskripsi lomba tutup.',
            'penyelenggara' => 'LensMatch',
            'hadiah' => 'Rp 1.000.000',
            'status' => 'selesai',
            'start_date' => now()->subDays(10),
            'end_date' => now()->subDays(1),
        ]);
        $this->actingAs($clientUser)->post("/lomba/{$closedContest->id}/register", [
            'nama_lengkap' => 'Peserta Test',
            'email' => $clientUser->email,
            'no_wa' => '081234567890',
        ])->assertSessionHas('error');

        // Photographer invalid & valid service + past availability
        $publishedPhotographer = RolePhotographer::published()->with('user')->firstOrFail();
        $photoUser = $publishedPhotographer->user;
        $this->actingAs($photoUser)->post('/photographer/services', [
            'nama_layanan' => '',
            'tarif_harga' => -5000,
        ])->assertSessionHasErrors(['nama_layanan', 'tarif_harga']);

        $serviceName = 'Paket BlackBox ' . uniqid();
        $this->actingAs($photoUser)->post('/photographer/services', [
            'nama_layanan' => $serviceName,
            'tarif_harga' => 350000,
            'deskripsi_layanan' => 'Deskripsi paket layanan blackbox testing yang lengkap dan jelas.',
            'fitur' => ['100 Foto Edit', 'File Resolusi Tinggi'],
        ])->assertRedirect();
        $this->assertDatabaseHas('photographer_services', ['nama_layanan' => $serviceName]);

        $pastRes = $this->actingAs($photoUser)->post('/photographer/availability', [
            'tanggal' => now()->subDays(3)->format('Y-m-d'),
            'jam_mulai' => '09:00',
        ]);
        $this->assertTrue(
            session()->has('errors') || session()->has('error'),
            'Expected validation error or flash error for past availability date.'
        );
    }

    public function test_forgot_password_and_elearning_valid_and_invalid(): void
    {
        // Forgot password invalid: unregistered email
        $this->post('/forgot-password', [
            'email' => 'tidak_ada_' . uniqid() . '@example.test',
        ])->assertSessionHasErrors(['email']);

        // Forgot password valid: registered email
        $user = $this->makeUser('client');
        $this->post('/forgot-password', [
            'email' => $user->email,
        ])->assertRedirect();

        // E-Learning invalid slug -> 404
        $this->get('/elearning/tidak-ada-999999')->assertStatus(404);

        // E-Learning valid slug (if any course exists in DB) -> 200
        $course = \App\Models\Elearning::whereNotNull('slug')->first();
        if ($course) {
            $this->get("/elearning/{$course->slug}")->assertStatus(200);
        }
    }

    public function test_client_booking_cancel_and_invoice_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $otherClientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $otherClientUser->id, 'nama' => $otherClientUser->nama, 'nomor_telepon' => '08123456799']);

        $photographer = RolePhotographer::published()->firstOrFail();

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 450000,
            'payment_type' => 'full',
            'status_contract' => 'pending_payment',
        ]);

        // Invoice valid for owner -> 200, invalid for other client -> 403/404/302
        $this->actingAs($clientUser)->get("/pembayaran/{$contract->id}")->assertStatus(200);
        $otherRes = $this->actingAs($otherClientUser)->get("/pembayaran/{$contract->id}");
        $this->assertTrue(in_array($otherRes->getStatusCode(), [302, 403, 404]));

        // Cancel invalid: empty alasan -> validation error
        $this->actingAs($clientUser)->post("/client/bookings/{$contract->id}/cancel", [
            'alasan' => '',
        ])->assertSessionHasErrors(['alasan']);

        // Cancel invalid: other client -> 404
        $this->actingAs($otherClientUser)->post("/client/bookings/{$contract->id}/cancel", [
            'alasan' => 'Coba batalkan punya orang lain',
        ])->assertStatus(404);

        // Cancel valid: owner cancels unpaid pending contract
        $this->actingAs($clientUser)->post("/client/bookings/{$contract->id}/cancel", [
            'alasan' => 'Jadwal acara berubah oleh klien.',
        ])->assertRedirect();
        $this->assertDatabaseHas('contracts', [
            'id' => $contract->id,
            'status_contract' => 'cancelled',
        ]);
        $this->assertDatabaseHas('contract_cancellations', [
            'id_contract' => $contract->id,
            'dibatalkan_oleh' => 'client',
        ]);
    }

    public function test_contest_detail_and_proposal_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Propose page renders 200 for logged in user
        $this->actingAs($clientUser)->get('/lomba-pengajuan/buat')->assertStatus(200);
        $this->actingAs($clientUser)->get('/lomba-pengajuan/riwayat')->assertStatus(200);

        // Propose invalid: empty payload -> validation errors
        $this->actingAs($clientUser)->post('/lomba-pengajuan/simpan', [])->assertSessionHasErrors();

        // Open contest registration invalid: missing fields
        $roleAdminId = \App\Models\RoleAdmin::value('id') ?? \App\Models\RoleAdmin::create([
            'id_user' => $this->makeUser('super_admin')->id,
            'nama' => 'Admin BlackBox',
        ])->id;
        $openContest = PhotoContest::create([
            'id_admin' => $roleAdminId,
            'judul_lomba' => 'Lomba Buka BlackBox',
            'deskrpisi_lomba' => 'Deskripsi lomba buka.',
            'penyelenggara' => 'LensMatch',
            'hadiah' => 'Rp 2.000.000',
            'status' => 'buka',
            'start_date' => now()->subDay(),
            'end_date' => now()->addDays(10),
        ]);

        $this->get("/lomba/{$openContest->id}")->assertStatus(200);
        $this->actingAs($clientUser)->post("/lomba/{$openContest->id}/register", [
            'nama_lengkap' => '',
            'email' => 'bukan-email',
            'no_wa' => '',
        ])->assertSessionHasErrors(['nama_lengkap', 'email', 'no_wa']);

        // Open contest registration valid
        $this->actingAs($clientUser)->post("/lomba/{$openContest->id}/register", [
            'nama_lengkap' => 'Peserta Valid BlackBox',
            'email' => $clientUser->email,
            'no_wa' => '081234567890',
        ])->assertRedirect();
        $this->assertDatabaseHas('contest_registrations', [
            'id_contest' => $openContest->id,
            'id_user' => $clientUser->id,
        ]);
    }

    public function test_chat_custom_offer_guards_and_photographer_faqs_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Non-photographer cannot create custom offer
        $offerRes = $this->actingAs($clientUser)->post('/chat/custom-offer', [
            'thread_id' => 999999,
            'harga' => -100,
        ]);
        $this->assertTrue(in_array($offerRes->getStatusCode(), [302, 403, 422]));

        // Non-existent offer accept -> 404
        $this->actingAs($clientUser)->post('/chat/custom-offer/999999/accept')->assertStatus(404);

        // Photographer FAQ invalid & valid
        $publishedPhotographer = RolePhotographer::published()->with('user')->firstOrFail();
        $photoUser = $publishedPhotographer->user;

        $this->actingAs($photoUser)->post('/photographer/faqs', [
            'pertanyaan' => '',
            'jawaban' => '',
        ])->assertSessionHasErrors(['pertanyaan', 'jawaban']);

        $faqQuestion = 'Pertanyaan FAQ BlackBox ' . uniqid() . '?';
        $this->actingAs($photoUser)->post('/photographer/faqs', [
            'pertanyaan' => $faqQuestion,
            'jawaban' => 'Jawaban FAQ black box testing yang jelas dan informatif.',
            'urutan' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('photographer_faqs', ['pertanyaan' => $faqQuestion]);
    }

    public function test_admin_categories_staff_and_protected_user_guards(): void
    {
        $adminUser = $this->makeUser('super_admin', ['is_protected' => true]);

        // Category invalid: empty name
        $this->actingAs($adminUser)->post('/admin/categories', [
            'nama_kategori' => '',
        ])->assertSessionHasErrors(['nama_kategori']);

        // Category valid
        $catName = 'Kategori BlackBox ' . uniqid();
        $this->actingAs($adminUser)->post('/admin/categories', [
            'nama_kategori' => $catName,
        ])->assertRedirect();
        $this->assertDatabaseHas('categories', ['nama_kategori' => $catName]);

        // Admin staff invalid: duplicate email & weak password
        $this->actingAs($adminUser)->post('/admin/admins', [
            'nama' => '',
            'email' => $adminUser->email,
            'password' => '123',
        ])->assertSessionHasErrors(['nama', 'email', 'password']);

        // Non-client (super_admin) cannot be suspended via client toggle-suspend -> 404
        $this->actingAs($adminUser)
            ->post("/admin/users/{$adminUser->id}/toggle-suspend")
            ->assertStatus(404);
        $this->assertDatabaseHas('users', [
            'id' => $adminUser->id,
            'is_suspended' => false,
        ]);
    }

    public function test_profile_update_and_password_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Profile page renders 200
        $this->actingAs($clientUser)->get('/profile')->assertStatus(200);

        // Invalid profile update: empty nama
        $this->actingAs($clientUser)->post('/profile/update', [
            'nama' => '',
            'nomor_telepon' => 'abc',
        ])->assertSessionHasErrors(['nama']);

        // Valid profile update
        $newName = 'Nama Baru BlackBox ' . uniqid();
        $this->actingAs($clientUser)->post('/profile/update', [
            'nama' => $newName,
            'email' => $clientUser->email,
            'nomor_telepon' => '081298765432',
            'alamat' => 'Jl. Merdeka No. 10, Bandung',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $clientUser->id, 'nama' => $newName]);

        // Invalid password update: wrong current password & short new password
        $this->actingAs($clientUser)->post('/profile/password', [
            'current_password' => 'SalahPassword!',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertSessionHasErrors();
    }

    public function test_forum_detail_comment_and_like_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Invalid forum post ID -> 404
        $this->get('/forum/999999')->assertStatus(404);

        $post = \App\Models\ForumPost::create([
            'id_user' => $clientUser->id,
            'judul' => 'Topik Uji Forum ' . uniqid(),
            'deskripsi' => 'Deskripsi topik forum untuk black box testing.',
        ]);

        // Valid forum detail -> 200
        $this->get("/forum/{$post->id}")->assertStatus(200);

        // Invalid comment: empty comment -> validation error
        $this->actingAs($clientUser)->post("/forum/{$post->id}/comment", [
            'comment' => '',
        ])->assertSessionHasErrors(['comment']);

        // Valid comment
        $commentText = 'Komentar valid blackbox ' . uniqid();
        $this->actingAs($clientUser)->post("/forum/{$post->id}/comment", [
            'comment' => $commentText,
        ])->assertRedirect();
        $this->assertDatabaseHas('forum_comments', [
            'id_forum_post' => $post->id,
            'comment' => $commentText,
        ]);

        // Toggle like on post -> JSON/200 or redirect
        $likeRes = $this->actingAs($clientUser)->post("/forum/{$post->id}/like");
        $this->assertTrue(in_array($likeRes->getStatusCode(), [200, 302]));
    }

    public function test_photographer_detail_slots_favorites_and_notifications(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Invalid photographer ID -> 404
        $this->get('/fotografer/999999')->assertStatus(404);

        // Valid published photographer detail -> 200
        $photographer = RolePhotographer::published()->firstOrFail();
        $this->get("/fotografer/{$photographer->id}")->assertStatus(200);

        // Available slots API requires client auth (guest -> 302, client -> 200) & cities API -> 200
        $slotsUrl = '/booking/available-slots?photographer_id=' . $photographer->id . '&date=' . now()->addDays(10)->format('Y-m-d');
        $this->get($slotsUrl)->assertRedirect('/login');
        $this->actingAs($clientUser)->get($slotsUrl)->assertStatus(200);
        $this->get('/api/cities/31')->assertStatus(200);

        // Toggle favorite valid & invalid photographer
        $favRes = $this->actingAs($clientUser)->post("/client/favorites/{$photographer->id}/toggle");
        $this->assertTrue(in_array($favRes->getStatusCode(), [200, 302]));
        $this->actingAs($clientUser)->post('/client/favorites/999999/toggle')->assertStatus(404);

        // Notifications unread & read-all
        $this->actingAs($clientUser)->get('/notifications/unread')->assertStatus(200);
        $readAllRes = $this->actingAs($clientUser)->post('/notifications/read-all');
        $this->assertTrue(in_array($readAllRes->getStatusCode(), [200, 302]));
    }

    public function test_admin_elearning_and_contest_creation_invalid_and_404_guards(): void
    {
        $adminUser = $this->makeUser('super_admin');

        // Admin e-learning empty payload -> validation errors
        $this->actingAs($adminUser)->post('/admin/elearning', [])->assertSessionHasErrors();

        // Admin contest empty payload -> validation errors
        $this->actingAs($adminUser)->post('/admin/contests', [])->assertSessionHasErrors();

        // Approve non-existent contest -> 404
        $this->actingAs($adminUser)->post('/admin/contests/999999/approve')->assertStatus(404);
    }

    public function test_invoice_print_and_payment_confirm_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $otherClientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $otherClientUser->id, 'nama' => $otherClientUser->nama, 'nomor_telepon' => '08123456799']);

        $photographer = RolePhotographer::published()->firstOrFail();

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 500000,
            'payment_type' => 'full',
            'status_contract' => 'pending_payment',
        ]);

        // Print invoice valid for owner -> 200, blocked for other client
        $this->actingAs($clientUser)->get("/pembayaran/{$contract->id}/cetak")->assertStatus(200);
        $otherPrint = $this->actingAs($otherClientUser)->get("/pembayaran/{$contract->id}/cetak");
        $this->assertTrue(in_array($otherPrint->getStatusCode(), [302, 403, 404]));

        // Confirm payment invalid: missing bukti_transfer / no pending payment -> rejected
        $this->actingAs($clientUser)->post("/pembayaran/{$contract->id}/konfirmasi", []);
        $this->assertTrue(
            session()->has('errors') || session()->has('error'),
            'Expected validation or flash error on invalid payment confirmation.'
        );
    }

    public function test_gallery_upload_and_client_confirm_guards(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $photographer = RolePhotographer::published()->with('user')->firstOrFail();

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 500000,
            'payment_type' => 'full',
            'status_contract' => 'active',
        ]);

        // Client cannot confirm gallery before photographer uploads it
        $this->actingAs($clientUser)
            ->post("/client/bookings/{$contract->id}/confirm-gallery")
            ->assertSessionHas('error');

        // Photographer uploadGallery invalid: empty/non-URL -> validation error
        $this->actingAs($photographer->user)
            ->post("/photographer/bookings/{$contract->id}/gallery", [
                'link_galeri' => 'bukan-url',
            ])
            ->assertSessionHasErrors();
    }

    public function test_elearning_katalog_and_admin_detail_pages_valid_and_404(): void
    {
        // E-Learning katalog valid -> 200
        $this->get('/elearning/katalog')->assertStatus(200);

        $adminUser = $this->makeUser('super_admin');

        // Admin detail pages 404 for non-existent IDs
        $this->actingAs($adminUser)->get('/admin/users/999999')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/photographers/999999')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/transactions/999999')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/contests/999999/manage')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/elearning/999999/curriculum')->assertStatus(404);

        // Admin detail pages 200 for existing records
        $photographer = RolePhotographer::first();
        if ($photographer) {
            $this->actingAs($adminUser)->get("/admin/photographers/{$photographer->id}")->assertStatus(200);
        }

        $client = User::where('role', 'client')->first();
        if ($client) {
            $this->actingAs($adminUser)->get("/admin/users/{$client->id}")->assertStatus(200);
        }

        $contest = PhotoContest::first();
        if ($contest) {
            $this->actingAs($adminUser)->get("/admin/contests/{$contest->id}/manage")->assertStatus(200);
        }

        $course = \App\Models\Elearning::first();
        if ($course) {
            $this->actingAs($adminUser)->get("/admin/elearning/{$course->id}/curriculum")->assertStatus(200);
        }
    }

    public function test_chat_endpoints_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Valid unread count endpoint -> 200
        $this->actingAs($clientUser)->get('/chat/unread-count')->assertStatus(200);

        // Invalid message update & delete on non-existent message -> 404
        $this->actingAs($clientUser)->patch('/chat/messages/999999', ['message' => 'Edit test'])->assertStatus(404);
        $this->actingAs($clientUser)->delete('/chat/messages/999999')->assertStatus(404);
    }

    public function test_photographer_portfolio_availability_and_reports_export_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $publishedPhotographer = RolePhotographer::published()->with('user')->firstOrFail();
        $photoUser = $publishedPhotographer->user;

        // Invalid portfolio upload: empty payload -> validation errors
        $this->actingAs($photoUser)->post('/photographer/portfolio', [])->assertSessionHasErrors();

        // Invalid delete non-existent availability slot -> 404
        $this->actingAs($photoUser)->post('/photographer/availability/999999/delete')->assertStatus(404);

        // Reports export: client blocked (302), photographer allowed (200)
        $this->actingAs($clientUser)->get('/photographer/reports/export')->assertRedirect();
        $this->actingAs($photoUser)->get('/photographer/reports/export')->assertStatus(200);
    }

    public function test_admin_moderation_404_guards_and_contest_submit_invalid(): void
    {
        $adminUser = $this->makeUser('super_admin');
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Admin moderation 404 guards on non-existent records
        $this->actingAs($adminUser)->post('/admin/forum/999999/delete')->assertStatus(404);
        $this->actingAs($adminUser)->post('/admin/reviews/999999/toggle-hide')->assertStatus(404);
        $this->actingAs($adminUser)->post('/admin/reviews/999999/delete')->assertStatus(404);

        // Contest submit without registration -> rejected with error
        $contest = PhotoContest::where('status', 'buka')->first();
        if ($contest) {
            $this->actingAs($clientUser)->post("/lomba/{$contest->id}/submit", []);
            $this->assertTrue(
                session()->has('error') || session()->has('errors'),
                'Expected error or validation errors when submitting contest work without registration.'
            );
        }
    }

    public function test_reschedule_and_custom_booking_request_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $photographer = RolePhotographer::published()->with('user')->firstOrFail();

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 500000,
            'payment_type' => 'full',
            'status_contract' => 'active',
        ]);

        // Custom booking request invalid: empty payload -> validation error
        $this->actingAs($clientUser)->post('/booking/custom-request', [])->assertSessionHasErrors();

        // Client reschedule invalid: past date & empty reason -> validation error
        $this->actingAs($clientUser)->post("/client/bookings/{$contract->id}/reschedule", [
            'reschedule_date' => now()->subDay()->format('Y-m-d'),
            'reschedule_time' => '10:00',
            'reschedule_reason' => '',
        ])->assertSessionHasErrors(['reschedule_date', 'reschedule_reason']);

        // Photographer reschedule on non-existent contract -> 404
        $this->actingAs($photographer->user)->post('/photographer/bookings/999999/reschedule', [
            'reschedule_date' => now()->addDays(5)->format('Y-m-d'),
            'reschedule_time' => '10:00',
            'reschedule_reason' => 'Alasan valid reschedule',
        ])->assertStatus(404);
    }

    public function test_elearning_progress_toggle_and_email_verify_page(): void
    {
        $unverifiedUser = $this->makeUser('client', ['email_verified_at' => null]);
        RoleClient::create(['id_user' => $unverifiedUser->id, 'nama' => $unverifiedUser->nama, 'nomor_telepon' => '08123456789']);

        // Unverified user sees email verification page -> 200
        $this->actingAs($unverifiedUser)->get('/email/verify')->assertStatus(200);

        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Invalid e-learning lesson & course toggle -> 404
        $this->actingAs($clientUser)->post('/elearning/lesson/999999/toggle')->assertStatus(404);
        $this->actingAs($clientUser)->post('/elearning/lesson/999999/toggle')->assertStatus(404);
    }

    public function test_admin_crud_edit_and_show_pages_valid_and_404(): void
    {
        $adminUser = $this->makeUser('super_admin');

        // 404 guards on non-existent IDs
        $this->actingAs($adminUser)->get('/admin/categories/999999')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/categories/999999/edit')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/elearning/999999/edit')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/contests/999999/edit')->assertStatus(404);
        $this->actingAs($adminUser)->get('/admin/admins/999999')->assertStatus(404);

        // 200 OK for existing records
        $category = \App\Models\Category::first();
        if ($category) {
            $this->actingAs($adminUser)->get("/admin/categories/{$category->id}")->assertStatus(200);
            $this->actingAs($adminUser)->get("/admin/categories/{$category->id}/edit")->assertStatus(200);
        }

        $course = \App\Models\Elearning::first();
        if ($course) {
            $this->actingAs($adminUser)->get("/admin/elearning/{$course->id}/edit")->assertStatus(200);
        }

        $contest = PhotoContest::first();
        if ($contest) {
            $this->actingAs($adminUser)->get("/admin/contests/{$contest->id}/edit")->assertStatus(200);
        }

        $this->actingAs($adminUser)->get("/admin/admins/{$adminUser->id}")->assertStatus(200);
    }

    public function test_password_reset_and_elearning_checkout_valid_and_invalid(): void
    {
        // Reset password form renders 200
        $this->get('/reset-password/dummy-token?email=test@example.test')->assertStatus(200);

        // Invalid reset password: weak password & mismatch -> validation error
        $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => 'not-found@example.test',
            'password' => '123',
            'password_confirmation' => '456',
        ])->assertSessionHasErrors(['password']);

        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // E-Learning checkout invalid slug -> 404
        $this->actingAs($clientUser)->get('/elearning/tidak-ada-999999/checkout')->assertStatus(404);

        // E-Learning checkout valid paid course (if any) -> 200 or redirect
        $paidCourse = \App\Models\Elearning::where('harga', '>', 0)->whereNotNull('slug')->first();
        if ($paidCourse) {
            $res = $this->actingAs($clientUser)->get("/elearning/{$paidCourse->slug}/checkout");
            $this->assertTrue(in_array($res->getStatusCode(), [200, 302]));
        }
    }

    public function test_admin_contest_participants_submissions_and_photographer_service_edit(): void
    {
        $adminUser = $this->makeUser('super_admin');

        // Guard on non-existent contest participants/submissions (404 or redirect)
        $pRes = $this->actingAs($adminUser)->get('/admin/contests/999999/participants');
        $this->assertTrue(in_array($pRes->getStatusCode(), [302, 404]));
        $sRes = $this->actingAs($adminUser)->get('/admin/contests/999999/submissions');
        $this->assertTrue(in_array($sRes->getStatusCode(), [302, 404]));

        $contest = PhotoContest::first();
        if ($contest) {
            $this->actingAs($adminUser)->get("/admin/contests/{$contest->id}/participants")->assertStatus(200);
            $this->actingAs($adminUser)->get("/admin/contests/{$contest->id}/submissions")->assertStatus(200);
        }

        $publishedPhotographer = RolePhotographer::published()->with(['user', 'services'])->firstOrFail();
        $photoUser = $publishedPhotographer->user;

        // Invalid service edit ID -> 404
        $this->actingAs($photoUser)->get('/photographer/services/999999/edit')->assertStatus(404);

        // Valid service edit ID -> 200
        $service = $publishedPhotographer->services->first();
        if ($service) {
            $this->actingAs($photoUser)->get("/photographer/services/{$service->id}/edit")->assertStatus(200);
        }
    }

    public function test_booking_payment_midtrans_guards_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $otherClientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $otherClientUser->id, 'nama' => $otherClientUser->nama, 'nomor_telepon' => '08123456799']);
        $photographer = RolePhotographer::published()->firstOrFail();

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 500000,
            'payment_type' => 'full',
            'status_contract' => 'pending_payment',
        ]);

        // Non-existent contract midtrans token -> 404
        $this->actingAs($clientUser)->post('/pembayaran/999999/midtrans-token')->assertStatus(404);

        // Other client requesting midtrans token or sync-status -> blocked (403/404)
        $otherRes = $this->actingAs($otherClientUser)->post("/pembayaran/{$contract->id}/midtrans-token");
        $this->assertTrue(in_array($otherRes->getStatusCode(), [302, 403, 404]));

        $this->actingAs($otherClientUser)
            ->postJson("/pembayaran/{$contract->id}/sync-status")
            ->assertStatus(403);
    }

    public function test_photographer_booking_status_reschedule_respond_and_portfolio_edit(): void
    {
        $clientUser = $this->makeUser('client');
        $client = RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $publishedPhotographer = RolePhotographer::published()->with(['user', 'portfolios'])->firstOrFail();
        $photoUser = $publishedPhotographer->user;

        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $publishedPhotographer->id,
            'jumlah' => 500000,
            'payment_type' => 'full',
            'status_contract' => 'draft',
        ]);

        // Non-existent booking status & reschedule-respond -> 404
        $this->actingAs($photoUser)->post('/photographer/bookings/999999/status', ['status' => 'confirmed'])->assertStatus(404);
        $this->actingAs($clientUser)->post('/client/bookings/999999/reschedule-respond', ['action' => 'accept'])->assertStatus(404);
        $this->actingAs($photoUser)->post('/photographer/bookings/999999/reschedule-respond', ['action' => 'accept'])->assertStatus(404);

        // Invalid status value on existing booking -> validation error
        $this->actingAs($photoUser)->post("/photographer/bookings/{$contract->id}/status", [
            'status' => 'status_ngasal_999',
        ])->assertSessionHasErrors();

        // Portfolio edit: invalid ID -> 404, existing ID -> 200
        $this->actingAs($photoUser)->get('/photographer/portfolio/999999/edit')->assertStatus(404);
        $portfolio = $publishedPhotographer->portfolios->first();
        if ($portfolio) {
            $this->actingAs($photoUser)->get("/photographer/portfolio/{$portfolio->id}/edit")->assertStatus(200);
        }
    }

    public function test_admin_staff_edit_and_photographer_faq_update_valid_and_invalid(): void
    {
        $adminUser = $this->makeUser('super_admin');

        // Admin edit: invalid ID -> 404, valid ID -> 200
        $this->actingAs($adminUser)->get('/admin/admins/999999/edit')->assertStatus(404);
        $this->actingAs($adminUser)->get("/admin/admins/{$adminUser->id}/edit")->assertStatus(200);

        $publishedPhotographer = RolePhotographer::published()->with('user')->firstOrFail();
        $photoUser = $publishedPhotographer->user;

        // Non-existent FAQ update -> 404
        $this->actingAs($photoUser)->post('/photographer/faqs/999999/update', [
            'pertanyaan' => 'Pertanyaan Valid?',
            'jawaban' => 'Jawaban valid minimal sepuluh karakter.',
            'urutan' => 1,
        ])->assertStatus(404);

        // Create FAQ then test invalid update
        $faq = \App\Models\PhotographerFaq::create([
            'id_photographer' => $publishedPhotographer->id,
            'pertanyaan' => 'Pertanyaan Awal ' . uniqid() . '?',
            'jawaban' => 'Jawaban awal minimal sepuluh karakter.',
            'urutan' => 1,
        ]);

        $this->actingAs($photoUser)->post("/photographer/faqs/{$faq->id}/update", [
            'pertanyaan' => '',
            'jawaban' => '',
        ])->assertSessionHasErrors(['pertanyaan', 'jawaban']);
    }

    public function test_booking_create_page_and_photographer_onboarding_guards(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Booking create with non-existent photographer -> 404, without params falls back to first published (200)
        $this->actingAs($clientUser)->get('/booking/create?photographer_id=999999')->assertStatus(404);
        $this->actingAs($clientUser)->get('/booking/create')->assertStatus(200);

        // Booking create with valid published photographer & service -> 200
        $photographer = RolePhotographer::published()->whereHas('services')->with('services')->firstOrFail();
        $service = $photographer->services->firstOrFail();
        $this->actingAs($clientUser)
            ->get("/booking/create?photographer_id={$photographer->id}&service_id={$service->id}")
            ->assertStatus(200);

        // Photographer onboarding empty payload -> validation errors
        $photoUser = $this->makeUser('photographer');
        RolePhotographer::create(['id_user' => $photoUser->id, 'nama' => $photoUser->nama, 'nomor_telepon' => '08123456780']);
        $this->actingAs($photoUser)->post('/photographer/onboarding/complete', [])->assertSessionHasErrors();
    }

    public function test_forum_comment_like_dislike_report_and_delete_valid_and_invalid(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);
        $otherUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $otherUser->id, 'nama' => $otherUser->nama, 'nomor_telepon' => '08123456799']);

        // Non-existent comment -> 404
        $this->actingAs($clientUser)->post('/forum/comment/999999/like')->assertStatus(404);
        $this->actingAs($clientUser)->post('/forum/comment/999999/dislike')->assertStatus(404);

        $post = \App\Models\ForumPost::create([
            'id_user' => $clientUser->id,
            'judul' => 'Forum Comment Test ' . uniqid(),
            'deskripsi' => 'Isi forum test komentar.',
        ]);

        $comment = \App\Models\ForumComment::create([
            'id_forum_post' => $post->id,
            'id_user' => $clientUser->id,
            'comment' => 'Komentar uji like dan hapus.',
        ]);

        // Valid like & dislike toggle
        $likeRes = $this->actingAs($clientUser)->post("/forum/comment/{$comment->id}/like");
        $this->assertTrue(in_array($likeRes->getStatusCode(), [200, 302]));
        $dislikeRes = $this->actingAs($clientUser)->post("/forum/comment/{$comment->id}/dislike");
        $this->assertTrue(in_array($dislikeRes->getStatusCode(), [200, 302]));

        // Other user cannot delete owner's comment
        $otherDel = $this->actingAs($otherUser)->post("/forum/comment/{$comment->id}/user-delete");
        $this->assertTrue(in_array($otherDel->getStatusCode(), [302, 403, 404]));

        // Owner can delete own comment
        $ownDel = $this->actingAs($clientUser)->post("/forum/comment/{$comment->id}/user-delete");
        $this->assertTrue(in_array($ownDel->getStatusCode(), [200, 302]));
    }

    public function test_admin_elearning_modules_lessons_and_contest_participant_guards(): void
    {
        $adminUser = $this->makeUser('super_admin');

        // Empty module/lesson payload -> validation error or 404
        $modRes = $this->actingAs($adminUser)->post('/admin/elearning/999999/modules', []);
        $this->assertTrue(in_array($modRes->getStatusCode(), [302, 404]));

        $lesRes = $this->actingAs($adminUser)->post('/admin/elearning/999999/lessons', []);
        $this->assertTrue(in_array($lesRes->getStatusCode(), [302, 404]));

        // Non-existent contest participant & winner -> 404
        $this->actingAs($adminUser)->post('/admin/contests/participant/999999/approve')->assertStatus(404);
        $this->actingAs($adminUser)->post('/admin/contests/submission/999999/winner')->assertStatus(404);
    }

    public function test_review_update_delete_and_contest_payment_guards(): void
    {
        $clientUser = $this->makeUser('client');
        RoleClient::create(['id_user' => $clientUser->id, 'nama' => $clientUser->nama, 'nomor_telepon' => '08123456789']);

        // Non-existent review update/delete -> 404 (or validation redirect first on update)
        $updRes = $this->actingAs($clientUser)->put('/client/reviews/999999', [
            'rating' => 5,
            'deskripsi_review' => 'Ulasan valid minimal lima karakter.',
        ]);
        $this->assertTrue(in_array($updRes->getStatusCode(), [302, 404]));
        $this->actingAs($clientUser)->delete('/client/reviews/999999')->assertStatus(404);

        // Non-existent contest payment proof upload -> 404
        $this->actingAs($clientUser)->post('/lomba/999999/payment', [])->assertStatus(404);
    }

    public function test_admin_category_and_staff_update_delete_valid_and_invalid(): void
    {
        $adminUser = $this->makeUser('super_admin', ['is_protected' => true]);

        $category = \App\Models\Category::create(['nama_kategori' => 'Kategori Awal ' . uniqid()]);

        // Invalid category update: empty name -> validation error
        $this->actingAs($adminUser)->post("/admin/categories/{$category->id}/update", [
            'nama_kategori' => '',
        ])->assertSessionHasErrors(['nama_kategori']);

        // Valid category update
        $updatedName = 'Kategori Baru ' . uniqid();
        $this->actingAs($adminUser)->post("/admin/categories/{$category->id}/update", [
            'nama_kategori' => $updatedName,
        ])->assertRedirect();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'nama_kategori' => $updatedName]);

        // Delete created category
        $this->actingAs($adminUser)->post("/admin/categories/{$category->id}/delete")->assertRedirect();

        // Protected super_admin cannot be deleted
        $this->actingAs($adminUser)->post("/admin/admins/{$adminUser->id}/delete")->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $adminUser->id, 'deleted_at' => null]);
    }

    public function test_photographer_service_update_and_delete_valid_and_invalid(): void
    {
        $publishedPhotographer = RolePhotographer::published()->with('user')->firstOrFail();
        $photoUser = $publishedPhotographer->user;

        $service = PhotographerService::create([
            'id_photographer' => $publishedPhotographer->id,
            'nama_layanan' => 'Paket Update Test ' . uniqid(),
            'tarif_harga' => 400000,
            'durasi_jam' => 2,
            'deskripsi_layanan' => 'Deskripsi awal paket layanan untuk black box testing.',
        ]);

        // Invalid update: negative price -> validation error
        $this->actingAs($photoUser)->post("/photographer/services/{$service->id}/update", [
            'nama_layanan' => 'Paket Valid',
            'tarif_harga' => -1000,
        ])->assertSessionHasErrors(['tarif_harga']);

        // Valid delete own service
        $this->actingAs($photoUser)->post("/photographer/services/{$service->id}/delete")->assertRedirect();
    }
}
