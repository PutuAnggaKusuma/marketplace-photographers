<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        $this->configure();
    }

    /**
     * Set konfigurasi global Midtrans SDK.
     */
    protected function configure(): void
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$clientKey = (string) config('services.midtrans.client_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);
    }

    /**
     * Dapatkan Snap Token untuk tagihan pembayaran kontrak.
     */
    public function createSnapToken(Payment $payment, Contract $contract): string
    {
        $this->configure();

        $grossAmount = (int) round((float) ($payment->payment_amount ?? $contract->jumlah));

        // Format order_id unik per percobaan pembayaran agar tidak ditolak Midtrans Sandbox dengan 406 Duplicate
        $orderId = 'LM-' . $contract->id . '-P' . $payment->id . '-' . time();

        $paymentTypeLabel = $payment->contract_payment_type === 'dp'
            ? 'Uang Muka (DP 30%)'
            : ($contract->payment_type === 'dp' ? 'Pelunasan Sisa Sesi Foto' : 'Pembayaran Penuh Sesi Foto');

        $serviceName = $contract->bookingDetail?->service?->nama_layanan ?? 'Sesi Foto LensMatch';
        $itemTitle = substr($serviceName . ' (' . $paymentTypeLabel . ')', 0, 48);

        $clientUser = $contract->client?->user ?? auth()->user();
        $clientName = $contract->client?->nama ?? ($clientUser?->nama ?? ($clientUser?->name ?? ($clientUser?->email ?? 'Pengguna')));
        $clientEmail = $clientUser?->email ?? 'support@lensmatch.id';
        $clientPhone = $contract->client?->nomor_telepon ?: null;

        $customerDetails = [
            'first_name' => $clientName,
            'email' => $clientEmail,
        ];
        if (!empty($clientPhone)) {
            $customerDetails['phone'] = $clientPhone;
        }

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => [
                [
                    'id' => 'KTRK-' . $contract->id . '-P' . $payment->id,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => $itemTitle,
                ],
            ],
            'customer_details' => $customerDetails,
        ];

        try {
            $snapToken = Snap::getSnapToken($params);

            // Simpan order_id baru dan token ke database
            $payment->update([
                'external_id' => $orderId,
                'payment_link' => $snapToken,
                'payment_type' => 'payment gateway',
            ]);

            return $snapToken;
        } catch (\Exception $e) {
            Log::error('Midtrans Snap Token Generation Failed: ' . $e->getMessage(), [
                'contract_id' => $contract->id,
                'payment_id' => $payment->id,
            ]);
            throw $e;
        }
    }

    /**
     * Validasi Signature Key SHA-512 resmi dari notifikasi Midtrans.
     * Rumus resmi: SHA512(order_id + status_code + gross_amount + server_key)
     */
    public function verifySignatureKey(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $computed = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        return hash_equals($computed, $signatureKey);
    }

    /**
     * Tarik status transaksi riil langsung dari API Midtrans.
     */
    public function getTransactionStatus(string $orderId): mixed
    {
        $this->configure();
        return Transaction::status($orderId);
    }
}
