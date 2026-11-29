<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Contract;
use App\Models\ContractCancellation;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingExpirationService
{
    /**
     * Memeriksa dan membatalkan pesanan yang telah kadaluarsa secara otomatis.
     *
     * Kriteria Kadaluarsa:
     * 1. Status kontrak belum lunas / belum aktif ('draft', 'pending', 'pending_payment', 'approved').
     * 2. DAN memenuhi salah satu kondisi:
     *    a. Jadwal sesi foto telah terlewati (booking_date + jam_mulai <= waktu sekarang).
     *    b. Batas waktu pembayaran (expired_at) telah habis (expired_at <= waktu sekarang).
     *
     * @param int|null $clientId Opsional filter per klien
     * @param int|null $photographerId Opsional filter per fotografer
     * @return int Jumlah kontrak yang dibatalkan
     */
    public function expireOutdatedBookings(?int $clientId = null, ?int $photographerId = null): int
    {
        $now = Carbon::now(BookingScheduleService::getTimezone());

        $query = Contract::with('bookingDetail')
            ->whereIn('status_contract', ['draft', 'pending', 'pending_payment', 'approved']);

        if ($clientId) {
            $query->where('id_client', $clientId);
        }

        if ($photographerId) {
            $query->where('id_photographer', $photographerId);
        }

        $contracts = $query->get();
        $expiredCount = 0;

        foreach ($contracts as $contract) {
            if ($this->processExpiration($contract, $now)) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Memeriksa dan membatalkan satu kontrak jika terbukti telah kadaluarsa.
     */
    public function checkAndExpireSingle(Contract $contract): bool
    {
        if (in_array($contract->status_contract, ['completed', 'active', 'cancelled'])) {
            return false;
        }

        return $this->processExpiration($contract, Carbon::now(BookingScheduleService::getTimezone()));
    }

    /**
     * Logika inti pembatalan pesanan yang kadaluarsa.
     */
    protected function processExpiration(Contract $contract, Carbon $now): bool
    {
        // Jangan batalkan otomatis jika klien telah mengunggah bukti transfer yang sedang menunggu verifikasi admin
        $hasPendingVerification = $contract->payments()
            ->whereNotNull('bukti_transfer')
            ->where('payment_status', 'pending')
            ->exists();

        if ($hasPendingVerification) {
            return false;
        }

        // Jangan batalkan otomatis jika sudah ada pembayaran yang lunas (misal DP 30% terverifikasi)
        $hasCompletedPayment = $contract->payments()
            ->where('payment_status', 'completed')
            ->exists();

        if ($hasCompletedPayment) {
            return false;
        }

        $booking = $contract->relationLoaded('bookingDetail') ? $contract->bookingDetail : $contract->bookingDetail()->first();
        $isExpired = false;
        $reason = '';

        // 1. Cek jika jadwal sesi pemotretan telah terlewati
        $tz = BookingScheduleService::getTimezone();
        if ($booking && $booking->booking_date) {
            $timeStr = $booking->jam_mulai ? substr($booking->jam_mulai, 0, 5) : '08:00';
            $sessionStart = Carbon::parse($booking->booking_date . ' ' . $timeStr, $tz);

            if ($sessionStart->lte($now)) {
                $isExpired = true;
                $reason = 'Jadwal sesi foto telah terlewati tanpa pembayaran';
            }
        }

        // 2. Cek jika batas waktu pembayaran (expired_at) telah berakhir
        if (!$isExpired && $contract->expired_at) {
            $deadline = Carbon::parse($contract->expired_at)->timezone($tz);
            if ($deadline->lte($now)) {
                $isExpired = true;
                $reason = 'Batas waktu pembayaran telah kadaluarsa';
            }
        }

        if (!$isExpired) {
            return false;
        }

        return DB::transaction(function () use ($contract, $reason, $now) {
            $lockedContract = Contract::with('bookingDetail')
                ->lockForUpdate()
                ->find($contract->id);

            if (!$lockedContract || !in_array($lockedContract->status_contract, ['draft', 'pending', 'pending_payment', 'approved'], true)) {
                return false;
            }

            if ($lockedContract->payments()->whereNotNull('bukti_transfer')->where('payment_status', 'pending')->exists()) {
                return false;
            }

            if ($lockedContract->payments()->where('payment_status', 'completed')->exists()) {
                return false;
            }

            $lockedBooking = $lockedContract->bookingDetail;

            $updateData = ['status_contract' => 'cancelled'];
            if (!$lockedContract->expired_at || Carbon::parse($lockedContract->expired_at)->gt($now)) {
                $updateData['expired_at'] = $now;
            }

            $lockedContract->update($updateData);

            if ($lockedBooking) {
                $lockedBooking->update([
                    'status_booking' => 'cancelled',
                ]);
            }

            // Batalkan seluruh tagihan yang masih berstatus pending
            $lockedContract->payments()
                ->where('payment_status', 'pending')
                ->update(['payment_status' => 'failed']);

            ContractCancellation::firstOrCreate(
                ['id_contract' => $lockedContract->id],
                [
                    'alasan' => $reason,
                    'dibatalkan_oleh' => null,
                    'refund_amount' => 0,
                ]
            );

            $code = 'KTRK-' . str_pad($lockedContract->id, 5, '0', STR_PAD_LEFT);

            ActivityLog::record(
                'booking_expired',
                "Reservasi {$code} otomatis dibatalkan sistem karena {$reason}",
                $lockedContract
            );

            // Kirim notifikasi ke Klien
            if ($lockedContract->client && $lockedContract->client->id_user) {
                Notification::send(
                    $lockedContract->client->id_user,
                    'Pesanan Kadaluarsa',
                    "Pesanan sesi {$code} telah otomatis dibatalkan oleh sistem karena {$reason}.",
                    'booking_cancelled',
                    route('client.bookings')
                );
            }

            // Kirim notifikasi ke Fotografer
            if ($lockedContract->photographer && $lockedContract->photographer->id_user) {
                Notification::send(
                    $lockedContract->photographer->id_user,
                    'Pesanan Kadaluarsa',
                    "Pesanan sesi {$code} telah otomatis dibatalkan oleh sistem karena {$reason}.",
                    'booking_cancelled',
                    route('photographer.bookings')
                );
            }

            return true;
        });
    }
}
