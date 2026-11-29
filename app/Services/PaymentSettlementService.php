<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Contract;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentSettlementService
{
    /**
     * Selesaikan pembayaran secara idempoten dan atomik.
     * Dapat dipanggil baik dari Webhook Midtrans maupun Callback Browser onSuccess.
     */
    public function settlePayment(Payment $payment, string $provider = 'midtrans', ?array $rawPayload = null, ?string $orderId = null): bool
    {
        // 1. Guard Idempotency: Jika pembayaran sudah lunas, jangan jalankan ulang side-effects!
        if ($payment->payment_status === 'completed') {
            return true;
        }

        return DB::transaction(function () use ($payment, $provider, $rawPayload, $orderId) {
            // Re-fetch dengan lockForUpdate untuk mencegah race conditions
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->first();
            if (!$lockedPayment || $lockedPayment->payment_status === 'completed') {
                return true;
            }

            // 2. Fetch & lock kontrak terlebih dahulu agar tidak menghidupkan kembali kontrak yang sudah dibatalkan
            $contract = Contract::with(['client.user', 'photographer.user', 'bookingDetail', 'payments'])
                ->where('id', $lockedPayment->id_contract)
                ->lockForUpdate()
                ->first();

            if ($contract && $contract->status_contract === 'cancelled') {
                if ($rawPayload) {
                    PaymentLog::create([
                        'id_payment' => $lockedPayment->id,
                        'provider' => $provider,
                        'event_type' => ($rawPayload['transaction_status'] ?? 'settlement') . '_ignored_cancelled',
                        'raw_response' => $rawPayload,
                        'created_at' => now(),
                    ]);
                }
                Log::warning('PaymentSettlementService: Pembayaran diabaikan karena kontrak sudah dibatalkan.', [
                    'contract_id' => $contract->id,
                    'payment_id' => $lockedPayment->id,
                    'order_id' => $orderId,
                ]);
                return false;
            }

            // 3. Tandai pembayaran lunas
            $lockedPayment->update([
                'payment_status' => 'completed',
                'payment_type' => 'payment gateway',
            ]);

            // 4. Catat audit log di payment_logs jika ada payload raw
            if ($rawPayload) {
                PaymentLog::create([
                    'id_payment' => $lockedPayment->id,
                    'provider' => $provider,
                    'event_type' => $rawPayload['transaction_status'] ?? 'settlement',
                    'raw_response' => $rawPayload,
                    'created_at' => now(),
                ]);
            }

            if (!$contract) {
                return true;
            }

            // 4. Jika kontrak bertipe DP dan ini adalah verifikasi DP awal, terbitkan record tagihan pelunasan
            if ($contract->payment_type === 'dp' && !$contract->payments()->where('contract_payment_type', 'full')->exists()) {
                $sisaPelunasan = max(0, (float) $contract->jumlah - (float) $contract->jumlah_dp);
                Payment::create([
                    'id_contract' => $contract->id,
                    'payment_amount' => $sisaPelunasan,
                    'payment_status' => 'pending',
                    'contract_payment_type' => 'full',
                    'payment_type' => 'payment gateway',
                    'external_id' => 'INV-LNS-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                ]);
            }

            // 5. Update Status Kontrak & Payout Escrow
            // Kontrak hanya boleh berstatus 'completed' jika telah divalidasi penuh oleh klien.
            // Pelunasan DP menjaga kontrak tetap 'active' di escrow (holding) sampai klien mengonfirmasi hasil foto.
            $isFullyValidated = $contract->status_contract === 'completed' && $contract->is_validated_client;

            $contractUpdates = [
                'status_contract' => $isFullyValidated ? 'completed' : 'active',
            ];

            if ($isFullyValidated) {
                $contractUpdates['status_payout'] = 'ready';
            } elseif (empty($contract->status_payout) || $contract->status_payout === 'holding') {
                $contractUpdates['status_payout'] = 'holding';
            }

            $contract->update($contractUpdates);

            // 6. Update Status Booking Detail
            if ($contract->bookingDetail && $contract->bookingDetail->status_booking !== 'completed') {
                $contract->bookingDetail->update([
                    'status_booking' => 'confirmed',
                ]);
            }

            $code = 'KTRK-' . str_pad($contract->id, 5, '0', STR_PAD_LEFT);
            $isPelunasan = $contract->payment_type === 'dp' && $lockedPayment->contract_payment_type === 'full';

            // 7. Notifikasi ke Klien
            if ($contract->client && $contract->client->id_user) {
                $clientNotifTitle = $isPelunasan ? 'Pelunasan Sesi Foto Berhasil' : 'Pembayaran Sesi Foto Berhasil';
                $clientNotifDesc = $isPelunasan
                    ? "Pembayaran pelunasan untuk sesi {$code} via Midtrans telah berhasil diverifikasi secara otomatis. Sesi pemotretan Anda kini lunas."
                    : "Pembayaran untuk sesi {$code} via Midtrans telah berhasil diverifikasi secara otomatis. Jadwal pemotretan Anda kini aktif.";

                Notification::send(
                    $contract->client->id_user,
                    $clientNotifTitle,
                    $clientNotifDesc,
                    'payment_verified',
                    url('/client/bookings')
                );
            }

            // 8. Notifikasi ke Fotografer
            if ($contract->photographer && $contract->photographer->id_user) {
                $photoNotifTitle = $isPelunasan ? 'Pelunasan Pesanan Foto Dikonfirmasi' : 'Pesanan Foto Baru Dikonfirmasi';
                $photoNotifDesc = $isPelunasan
                    ? "Klien telah menyelesaikan pelunasan pembayaran sesi {$code} secara otomatis via Midtrans."
                    : "Klien telah menyelesaikan pembayaran sesi {$code} secara otomatis via Midtrans. Jadwal pemotretan siap dilaksanakan.";

                Notification::send(
                    $contract->photographer->id_user,
                    $photoNotifTitle,
                    $photoNotifDesc,
                    'booking_confirmed',
                    url('/photographer/bookings')
                );
            }

            // 9. Catat Activity Log
            ActivityLog::record(
                'payment_midtrans_completed',
                "Pembayaran otomatis Midtrans untuk sesi {$code} berhasil lunas",
                $contract,
                [
                    'payment_id' => $lockedPayment->id,
                    'order_id' => $orderId ?? $lockedPayment->external_id,
                    'amount' => $lockedPayment->payment_amount,
                ]
            );

            return true;
        });
    }
}
