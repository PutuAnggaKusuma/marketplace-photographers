<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Payment;
use App\Models\RoleClient;
use App\Services\MidtransService;
use App\Services\PaymentSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingPaymentController extends Controller
{
    /**
     * Dapatkan Snap Token untuk pembayaran kontrak via AJAX.
     */
    public function getSnapToken(Request $request, $id, MidtransService $midtransService): JsonResponse
    {
        if (!auth()->check()) {
            return response()->json(['error' => 'Silakan masuk ke akun Anda terlebih dahulu.'], 401);
        }

        $user = auth()->user();
        $clientProfile = RoleClient::where('id_user', $user->id)->first();
        $isAdmin = in_array($user->role, ['admin', 'super_admin']) || $user->roleAdmin()->exists();

        $contract = Contract::with(['client.user', 'photographer.user', 'bookingDetail.service', 'payments'])->findOrFail($id);

        if (!$isAdmin && (!$clientProfile || (int) $contract->id_client !== (int) $clientProfile->id)) {
            return response()->json(['error' => 'Akses ditolak.'], 403);
        }

        if ($contract->status_contract === 'cancelled' || app(\App\Services\BookingExpirationService::class)->checkAndExpireSingle($contract)) {
            return response()->json(['error' => 'Pesanan ini telah kadaluarsa dan tidak dapat dibayar.'], 422);
        }

        if ($contract->status_contract === 'draft' || ($contract->status_contract === 'pending' && !$contract->is_validated_photographer)) {
            return response()->json(['error' => 'Pembayaran belum dapat dilakukan karena fotografer belum menyetujui reservasi ini.'], 422);
        }

        $paymentId = $request->input('payment_id');
        $txResult = DB::transaction(function () use ($contract, $paymentId) {
            $lockedContract = Contract::with('payments')->lockForUpdate()->findOrFail($contract->id);

            $payment = $paymentId
                ? $lockedContract->payments->firstWhere('id', (int) $paymentId)
                : $lockedContract->payments->where('payment_status', 'pending')->first();

            if ($payment && $payment->payment_status === 'completed') {
                return ['error' => 'Tagihan ini sudah dibayar lunas.', 'status' => 422];
            }

            if (!$payment) {
                $totalPaid = (float) $lockedContract->payments->where('payment_status', 'completed')->sum('payment_amount');
                $totalContract = (float) ($lockedContract->jumlah ?? 0);

                if ($totalContract > 0 && $totalPaid >= $totalContract) {
                    return ['error' => 'Seluruh tagihan untuk pesanan ini sudah lunas.', 'status' => 422];
                }

                $hasPaidDp = $lockedContract->payment_type === 'dp' && $totalPaid > 0;
                $paymentAmount = $hasPaidDp
                    ? max(0, $totalContract - $totalPaid)
                    : (($lockedContract->payment_type === 'dp' && $lockedContract->jumlah_dp > 0) ? (float) $lockedContract->jumlah_dp : $totalContract);

                $payment = $lockedContract->payments()->create([
                    'payment_amount' => $paymentAmount,
                    'payment_status' => 'pending',
                    'contract_payment_type' => $hasPaidDp ? 'full' : ($lockedContract->payment_type ?? 'full'),
                    'payment_type' => 'payment gateway',
                ]);
            }

            return ['payment' => $payment];
        });

        if (isset($txResult['error'])) {
            return response()->json(['error' => $txResult['error']], $txResult['status']);
        }

        $payment = $txResult['payment'];

        try {
            $snapToken = $midtransService->createSnapToken($payment, $contract);

            return response()->json([
                'success' => true,
                'snap_token' => $snapToken,
                'order_id' => $payment->external_id,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Gagal membuat sesi pembayaran Midtrans: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sinkronisasi Status Transaksi secara Cepat dari Callback Browser (onSuccess).
     * Solusi Dual-Trigger agar pengujian di localhost berjalan 100% tanpa wajib Ngrok.
     */
    public function syncStatus(Request $request, $id, MidtransService $midtransService, PaymentSettlementService $settlementService): JsonResponse
    {
        if (!auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $user = auth()->user();
        $clientProfile = RoleClient::where('id_user', $user->id)->first();
        $isAdmin = in_array($user->role, ['admin', 'super_admin']) || $user->roleAdmin()->exists();

        $contract = Contract::with(['payments'])->findOrFail($id);

        if (!$isAdmin && (!$clientProfile || (int) $contract->id_client !== (int) $clientProfile->id)) {
            return response()->json(['error' => 'Akses ditolak.'], 403);
        }

        $orderId = $request->input('order_id');

        $payment = null;
        if ($orderId) {
            $payment = $contract->payments->where('external_id', $orderId)->first();
        }

        if (!$payment) {
            $payment = $contract->payments->where('payment_status', 'pending')->first() ?: $contract->payments->last();
        }

        if (!$payment) {
            return response()->json(['error' => 'Data tagihan tidak ditemukan.'], 404);
        }

        $lookupOrderId = $orderId ?: $payment->external_id;
        $successMessage = 'Pembayaran berhasil diselesaikan. Jadwal sesi foto telah aktif.';

        // Jika pembayaran sudah ditandai selesai (misal oleh webhook lebih dulu)
        if ($payment->payment_status === 'completed') {
            session()->flash('success', $successMessage);

            return response()->json([
                'success' => true,
                'status' => 'settlement',
                'message' => $successMessage,
                'redirect_url' => route('booking.invoice', ['id' => $contract->id, 'view' => 'invoice', 'paid' => 1]),
            ]);
        }

        try {
            $statusObj = $midtransService->getTransactionStatus($lookupOrderId);
            $statusArr = is_object($statusObj) ? (array) $statusObj : $statusObj;

            $transactionStatus = $statusArr['transaction_status'] ?? null;
            $fraudStatus = $statusArr['fraud_status'] ?? null;

            if (($transactionStatus === 'capture' && $fraudStatus === 'accept') || $transactionStatus === 'settlement') {
                $settled = $settlementService->settlePayment($payment, 'midtrans', $statusArr, $lookupOrderId);
                if (!$settled) {
                    return response()->json([
                        'success' => false,
                        'status' => 'cancelled',
                        'message' => 'Pesanan ini telah dibatalkan atau kadaluarsa sehingga pembayaran tidak dapat diproses.',
                    ], 422);
                }

                session()->flash('success', $successMessage);

                return response()->json([
                    'success' => true,
                    'status' => 'settlement',
                    'message' => $successMessage,
                    'redirect_url' => route('booking.invoice', ['id' => $contract->id, 'view' => 'invoice', 'paid' => 1]),
                ]);
            }

            return response()->json([
                'success' => false,
                'status' => $transactionStatus,
                'message' => 'Status transaksi: ' . ($transactionStatus ?? 'menunggu pembayaran'),
            ]);
        } catch (\Exception $e) {
            Log::warning('Midtrans syncStatus lookup failed: ' . $e->getMessage(), ['order_id' => $lookupOrderId]);

            return response()->json([
                'success' => false,
                'error' => 'Pengecekan status belum dapat diselesaikan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Webhook HTTP POST Handler resmi dari Midtrans Server.
     */
    public function handleWebhook(Request $request, MidtransService $midtransService, PaymentSettlementService $settlementService): JsonResponse
    {
        $payload = $request->all();

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;

        if (!$orderId || !$statusCode || !$grossAmount || !$signatureKey) {
            return response()->json(['message' => 'Parameter notifikasi tidak lengkap'], 400);
        }

        // 1. Validasi Keaslian Signature Key SHA-512
        if (!$midtransService->verifySignatureKey($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Midtrans Webhook: Signature Key tidak valid', ['order_id' => $orderId]);
            return response()->json(['message' => 'Invalid signature key'], 403);
        }

        // 2. Cari record pembayaran berdasarkan order_id
        $payment = Payment::where('external_id', $orderId)->first();

        // Fallback pencarian dengan parsing format LM-{contract_id}-P{payment_id}-{time}
        if (!$payment && preg_match('/LM-\d+-P(\d+)-/', $orderId, $matches)) {
            $payment = Payment::find($matches[1]);
        }

        if (!$payment) {
            Log::warning('Midtrans Webhook: Pembayaran tidak ditemukan di database', ['order_id' => $orderId]);
            return response()->json(['message' => 'Payment record not found'], 404);
        }

        // 3. Evaluasi Status Transaksi
        if (($transactionStatus === 'capture' && $fraudStatus === 'accept') || $transactionStatus === 'settlement') {
            $settlementService->settlePayment($payment, 'midtrans', $payload, $orderId);
        } elseif (in_array($transactionStatus, ['cancel', 'expire', 'deny'])) {
            if ($payment->payment_status !== 'completed') {
                $payment->update(['payment_status' => 'failed']);
            }
        }

        return response()->json(['status' => 'OK']);
    }
}
