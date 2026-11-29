<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ChatBooking;
use App\Models\ContestRegistration;
use App\Models\Contract;
use App\Models\ContractBooking;
use App\Models\Payment;
use App\Models\PhotoContest;
use App\Models\PhotographerAvailability;
use App\Models\PhotographerService;
use App\Models\PhotographerWorkingHour;
use App\Models\RoleAdmin;
use App\Models\RoleClient;
use App\Models\RolePhotographer;
use App\Models\User;
use App\Services\BookingExpirationService;
use App\Services\BookingScheduleService;
use App\Services\PaymentSettlementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComprehensiveAuditVerificationTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role, array $overrides = []): User
    {
        $suffix = uniqid();
        return User::create(array_merge([
            'nama' => 'Audit ' . ucfirst($role) . ' ' . $suffix,
            'email' => "audit_{$role}_{$suffix}@example.test",
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'email_verified_at' => now(),
            'is_active' => true,
            'is_suspended' => false,
        ], $overrides));
    }

    private function makeVerifiedPhotographer(array $overrides = []): array
    {
        $user = $this->makeUser('photographer');
        $photographer = RolePhotographer::create(array_merge([
            'id_user' => $user->id,
            'nama' => $user->nama,
            'nomor_telepon' => '081234567890',
            'link_sosmed' => 'https://instagram.com/auditphoto',
            'province_code' => '31',
            'city_code' => '3171',
            'alamat' => 'Jl. Audit No. 1',
            'deskripsi_bio' => 'Fotografer profesional berpengalaman untuk berbagai acara.',
            'foto' => 'https://example.com/avatar.jpg',
            'foto_sampul' => 'https://example.com/cover.jpg',
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama_rekening' => $user->nama,
            'is_onboarded' => true,
            'is_verified' => true,
            'status_verifikasi' => 'terverifikasi',
            'status_etalase' => 'disetujui',
            'jadwal_dikonfirmasi' => true,
        ], $overrides));

        $cat = Category::first() ?: Category::create([
            'nama_kategori' => 'Audit Category ' . uniqid(),
            'slug' => 'audit-category-' . uniqid(),
        ]);
        $photographer->categories()->syncWithoutDetaching([$cat->id]);

        PhotographerWorkingHour::initializeDefaults($photographer->id);
        PhotographerWorkingHour::where('id_photographer', $photographer->id)->update([
            'is_open' => true,
            'jam_buka' => '08:00:00',
            'jam_tutup' => '20:00:00',
        ]);

        return [$user, $photographer];
    }

    private function makeClient(): array
    {
        $user = $this->makeUser('client');
        $client = RoleClient::create([
            'id_user' => $user->id,
            'nama' => $user->nama,
            'nomor_telepon' => '081298765432',
            'alamat' => 'Jl. Klien No. 2',
        ]);

        return [$user, $client];
    }

    private function makeDraftContract(RoleClient $client, RolePhotographer $photographer, ?PhotographerService $service = null, ?string $date = null): array
    {
        $targetDate = $date ?: now()->addDays(5)->format('Y-m-d');
        $contract = Contract::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
            'jumlah' => 1000000,
            'payment_type' => 'full',
            'jumlah_dp' => 0,
            'fee_marketplace' => 100000,
            'payout_amount' => 900000,
            'is_validated_photographer' => false,
            'is_validated_client' => false,
            'expired_at' => now()->addDays(2),
            'status_contract' => 'draft',
        ]);

        $booking = ContractBooking::create([
            'id_contract' => $contract->id,
            'id_service' => $service?->id,
            'booking_date' => $targetDate,
            'booking_end_date' => $targetDate,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'durasi' => 2,
            'lokasi' => 'Jakarta Selatan',
            'status_booking' => 'pending',
        ]);

        $payment = Payment::create([
            'id_contract' => $contract->id,
            'payment_amount' => 1000000,
            'payment_status' => 'pending',
            'contract_payment_type' => 'full',
            'payment_type' => 'transfer',
            'external_id' => 'INV-AUDIT-' . uniqid(),
        ]);

        return [$contract, $booking, $payment];
    }

    public function test_client_cannot_bypass_photographer_approval_via_midtrans_snap_token(): void
    {
        [$clientUser, $client] = $this->makeClient();
        [, $photographer] = $this->makeVerifiedPhotographer();
        [$contract] = $this->makeDraftContract($client, $photographer);

        $response = $this->actingAs($clientUser)
            ->postJson(route('booking.midtrans.token', $contract->id));

        $response->assertStatus(422)
            ->assertJsonFragment(['error' => 'Pembayaran belum dapat dilakukan karena fotografer belum menyetujui reservasi ini.']);
    }

    public function test_client_chat_fallback_cannot_open_other_clients_contract(): void
    {
        [$clientUserA, $clientA] = $this->makeClient();
        [, $clientB] = $this->makeClient();
        [, $photographer] = $this->makeVerifiedPhotographer();
        [$contractB] = $this->makeDraftContract($clientB, $photographer);

        $this->actingAs($clientUserA)
            ->get(route('client.chat', ['thread' => $contractB->id]))
            ->assertStatus(200);

        $this->assertDatabaseMissing('chat_bookings', [
            'id_client' => $clientA->id,
            'id_photographer' => $photographer->id,
        ]);
    }

    public function test_client_invoices_status_filter_applies_to_contests(): void
    {
        [$clientUser, $client] = $this->makeClient();
        $admin = $this->makeUser('admin');
        $roleAdmin = RoleAdmin::create([
            'id_user' => $admin->id,
            'nama' => $admin->nama,
        ]);

        $contest = PhotoContest::create([
            'id_admin' => $roleAdmin->id,
            'judul_lomba' => 'Lomba Audit Filter ' . uniqid(),
            'deskrpisi_lomba' => 'Deskripsi lomba uji filter status invoice.',
            'start_date' => now()->subDay()->format('Y-m-d'),
            'end_date' => now()->addDays(10)->format('Y-m-d'),
            'hadiah' => 'Rp 1.000.000',
            'penyelenggara' => 'LensMatch',
            'kategori' => 'official',
            'biaya_pendaftaran' => 50000,
            'status' => 'buka',
        ]);

        ContestRegistration::create([
            'id_contest' => $contest->id,
            'id_user' => $clientUser->id,
            'nama_lengkap' => $clientUser->nama,
            'email' => $clientUser->email,
            'no_wa' => '081234567890',
            'status_pendaftaran' => 'disetujui',
            'status_pembayaran' => 'lunas',
        ]);

        $resPending = $this->actingAs($clientUser)->get(route('client.invoices', ['status' => 'pending']));
        $resPending->assertStatus(200);
        $this->assertCount(0, $resPending->viewData('contestRegistrations'));

        $resCompleted = $this->actingAs($clientUser)->get(route('client.invoices', ['status' => 'completed']));
        $resCompleted->assertStatus(200);
        $this->assertCount(1, $resCompleted->viewData('contestRegistrations'));
    }

    public function test_photographer_cannot_block_date_with_existing_draft_booking(): void
    {
        [$photoUser, $photographer] = $this->makeVerifiedPhotographer();
        [, $client] = $this->makeClient();
        $targetDate = now()->addDays(6)->format('Y-m-d');
        $this->makeDraftContract($client, $photographer, null, $targetDate);

        $resAllDay = $this->actingAs($photoUser)->post(route('photographer.availability.store'), [
            'tipe_blokir' => 'all_day',
            'tanggal_mulai' => $targetDate,
            'tanggal_selesai' => $targetDate,
            'keterangan' => 'Cuti',
        ]);

        $resAllDay->assertRedirect();
        $resAllDay->assertSessionHas('error');
        $this->assertDatabaseMissing('photographer_availability', [
            'id_photographer' => $photographer->id,
            'tanggal' => $targetDate,
        ]);
    }

    public function test_photographer_cannot_reconfirm_already_validated_contract(): void
    {
        [$photoUser, $photographer] = $this->makeVerifiedPhotographer();
        [, $client] = $this->makeClient();
        [$contract] = $this->makeDraftContract($client, $photographer);

        $contract->update([
            'status_contract' => 'pending_payment',
            'is_validated_photographer' => true,
        ]);

        $res = $this->actingAs($photoUser)->post(route('photographer.bookings.status', $contract->id), [
            'status' => 'confirmed',
        ]);

        $res->assertRedirect();
        $res->assertSessionHas('error', 'Pesanan sesi foto ini sudah disetujui sebelumnya.');
    }

    public function test_unverified_photographer_cannot_create_custom_offer(): void
    {
        $photoUser = $this->makeUser('photographer');
        $photographer = RolePhotographer::create([
            'id_user' => $photoUser->id,
            'nama' => $photoUser->nama,
            'is_onboarded' => false,
            'is_verified' => false,
            'status_verifikasi' => 'menunggu',
        ]);
        [, $client] = $this->makeClient();
        $thread = ChatBooking::create([
            'id_client' => $client->id,
            'id_photographer' => $photographer->id,
        ]);

        $res = $this->actingAs($photoUser)->postJson(route('chat.custom_offer.store'), [
            'id_chat_booking' => $thread->id,
            'judul_penawaran' => 'Paket Uji',
            'booking_date' => now()->addDays(4)->format('Y-m-d'),
            'booking_time' => '10:00',
            'jam_selesai' => '12:00',
            'lokasi' => 'Jakarta',
            'harga' => 500000,
            'deskripsi' => 'Deskripsi penawaran uji.',
        ]);

        $res->assertStatus(403);
    }

    public function test_admin_cannot_verify_or_reject_payment_on_draft_contract_and_super_admin_only_routes_are_protected(): void
    {
        $admin = $this->makeUser('admin');
        $superAdmin = $this->makeUser('super_admin', ['is_protected' => true]);
        [, $client] = $this->makeClient();
        [, $photographer] = $this->makeVerifiedPhotographer();
        [$contract] = $this->makeDraftContract($client, $photographer);

        $this->actingAs($admin)
            ->post(route('admin.transactions.verify-payment', $contract->id))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->post(route('admin.transactions.reject-payment', $contract->id))
            ->assertSessionHas('error');

        $this->assertEquals('draft', $contract->fresh()->status_contract);

        $this->actingAs($admin)->get(route('admin.admins'))->assertStatus(403);
        $this->actingAs($superAdmin)->get(route('admin.admins'))->assertStatus(200);
    }

    public function test_payment_settlement_ignores_cancelled_contract_and_custom_offer_conflict_has_no_undefined_var(): void
    {
        [, $client] = $this->makeClient();
        [, $photographer] = $this->makeVerifiedPhotographer();
        $targetDate = now()->addDays(7)->format('Y-m-d');
        [$contract, , $payment] = $this->makeDraftContract($client, $photographer, null, $targetDate);

        // 1. Custom offer conflict check with NO PhotographerAvailability rows must return string without Undefined variable $tzLabel
        $conflict = BookingScheduleService::validateCustomOfferSchedule(
            $photographer->id,
            $targetDate,
            $targetDate,
            600,
            720
        );
        $this->assertIsString($conflict);
        $this->assertStringContainsString('berbenturan', $conflict);

        // 2. Cancelled contract must not be revived by PaymentSettlementService
        $contract->update(['status_contract' => 'cancelled']);
        $settled = app(PaymentSettlementService::class)->settlePayment($payment, 'midtrans', ['transaction_status' => 'settlement'], $payment->external_id);
        $this->assertFalse($settled);
        $this->assertEquals('cancelled', $contract->fresh()->status_contract);
        $this->assertEquals('pending', $payment->fresh()->payment_status);
    }

    public function test_booking_expiration_service_expires_overdue_draft_cleanly(): void
    {
        [, $client] = $this->makeClient();
        [, $photographer] = $this->makeVerifiedPhotographer();
        [$contract] = $this->makeDraftContract($client, $photographer);
        $contract->update(['expired_at' => now()->subMinute()]);

        $expired = app(BookingExpirationService::class)->checkAndExpireSingle($contract);

        $this->assertTrue($expired);
        $this->assertEquals('cancelled', $contract->fresh()->status_contract);
    }

    public function test_suspended_user_is_blocked_and_logged_out_even_on_auth_only_routes(): void
    {
        [$clientUser] = $this->makeClient();
        $clientUser->update([
            'is_suspended' => true,
            'suspension_reason' => 'Pelanggaran uji',
        ]);

        $resJson = $this->actingAs($clientUser)->getJson(route('notifications.unread'));
        $resJson->assertStatus(403)
            ->assertJsonFragment(['suspended' => true]);
        $this->assertGuest();
    }

    public function test_catalog_price_filter_excludes_invalid_zero_price_services(): void
    {
        [, $photographer] = $this->makeVerifiedPhotographer();
        PhotographerService::create([
            'id_photographer' => $photographer->id,
            'nama_layanan' => 'Paket Tidak Valid',
            'tarif_harga' => 0,
            'deskripsi_layanan' => '',
        ]);

        $res = $this->get(route('public.photographers.katalog', ['price_max' => 500000]));
        $res->assertStatus(200);
        $ids = $res->viewData('photographers')->pluck('id')->all();
        $this->assertNotContains($photographer->id, $ids);
    }

    public function test_categories_popular_ordered_ranks_by_bookings_then_photographers(): void
    {
        $catLess = Category::create([
            'nama_kategori' => 'Cat Less ' . uniqid(),
            'slug' => 'cat-less-' . uniqid(),
        ]);
        $catMore = Category::create([
            'nama_kategori' => 'Cat More ' . uniqid(),
            'slug' => 'cat-more-' . uniqid(),
        ]);

        [, $photoMore] = $this->makeVerifiedPhotographer();
        $photoMore->categories()->sync([$catMore->id]);

        [, $client] = $this->makeClient();
        [$contract] = $this->makeDraftContract($client, $photoMore);
        $contract->update(['status_contract' => 'active']);

        $ordered = Category::popularOrdered();
        $posMore = $ordered->search(fn($c) => $c->id === $catMore->id);
        $posLess = $ordered->search(fn($c) => $c->id === $catLess->id);

        $this->assertNotFalse($posMore);
        $this->assertNotFalse($posLess);
        $this->assertLessThan($posLess, $posMore);
    }

    public function test_phone_number_must_be_unique_across_all_roles(): void
    {
        $clientPhone = '0819' . random_int(10000000, 99999999);
        [, $client] = $this->makeClient();
        $client->update(['nomor_telepon' => $clientPhone]);

        // 1. Register photographer using same phone in +62 format must fail
        $plus62 = '+62 ' . substr($clientPhone, 1);
        $regRes = $this->post('/register', [
            'nama' => 'Foto Duplikat',
            'email' => 'dup_phone_' . uniqid() . '@example.test',
            'password' => 'Password123!',
            'role' => 'photographer',
            'nomor_telepon' => $plus62,
        ]);
        $regRes->assertSessionHasErrors(['nomor_telepon']);

        // 2. Profile update using another user's phone must fail, using own phone must pass
        [$photoUser, $photographer] = $this->makeVerifiedPhotographer();
        $ownPhone = '0821' . random_int(10000000, 99999999);
        $photographer->update(['nomor_telepon' => $ownPhone]);

        $updFail = $this->actingAs($photoUser)->post(route('profile.update'), [
            'nama' => $photoUser->nama,
            'email' => $photoUser->email,
            'nomor_telepon' => $clientPhone,
        ]);
        $updFail->assertSessionHasErrors(['nomor_telepon']);

        $updOk = $this->actingAs($photoUser)->post(route('profile.update'), [
            'nama' => $photoUser->nama,
            'email' => $photoUser->email,
            'nomor_telepon' => $ownPhone,
        ]);
        $updOk->assertSessionHasNoErrors();
    }
}
