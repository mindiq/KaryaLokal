<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class MidtransController extends Controller
{
    public function __construct(private MidtransService $midtrans) {}

    private function milikSaya(Pesanan $pesanan): void
    {
        abort_unless($pesanan->pembeli_id === auth('pembeli')->id(), 403);
    }

    public function bayar(Pesanan $pesanan): JsonResponse
    {
        $this->milikSaya($pesanan);
        $bayar = $pesanan->pembayaran;
        abort_unless($bayar && $bayar->metode_bayar === 'Midtrans', 403);
        abort_unless($bayar->status_bayar !== 'Terverifikasi', 403);
        abort_unless($bayar->status_bayar === 'Belum Dibayar', 403);

        $orderId = $bayar->midtrans_order_id;
        $token = $bayar->snap_token;
        $transactionStatus = null;
        $status = null;

        if ($orderId && $token) {
            try {
                $status = $this->midtrans->status((string) $orderId);
                $transactionStatus = (string) ($status->transaction_status ?? '');
            } catch (Throwable $e) {
                if ($this->midtrans->isNotFound($e)) {
                    Log::info('Midtrans belum memiliki transaksi tersimpan', ['order_id' => $orderId]);
                } else {
                    Log::warning(
                        'Midtrans cek transaksi tersimpan gagal',
                        ['order_id' => $orderId] + $this->midtrans->exceptionContext($e)
                    );
                }
            }

            if ($status !== null) {
                $lunas = $transactionStatus === 'settlement'
                    || ($transactionStatus === 'capture' && ($status->fraud_status ?? '') === 'accept');

                if ($lunas) {
                    try {
                        $result = $this->midtrans->terapkan($status);
                    } catch (Throwable $e) {
                        Log::error(
                            'Midtrans gagal menyimpan status saat membuka pembayaran',
                            ['order_id' => $orderId] + $this->midtrans->exceptionContext($e)
                        );

                        return response()->json([
                            'pesan' => 'Gagal menyimpan status: '.$this->midtrans->safeExceptionMessage($e),
                        ], 500);
                    }

                    if ($result['outcome'] === 'amount_mismatch') {
                        return response()->json(['pesan' => 'Nominal pembayaran tidak cocok.'], 422);
                    }
                    if ($result['outcome'] === 'not_found') {
                        return response()->json(['pesan' => 'Pesanan tidak ditemukan untuk transaksi Midtrans.'], 404);
                    }

                    return response()->json(['lunas' => true]);
                }

                if (in_array($transactionStatus, ['pending', 'authorize'], true)) {
                    return response()->json(['token' => $token]);
                }
            }
        }

        $buatOrderBaru = ! $orderId
            || ! $token
            || ($transactionStatus !== null && in_array($transactionStatus, ['expire', 'cancel', 'deny'], true));

        if (! $buatOrderBaru) {
            return response()->json(['token' => $token]);
        }

        $orderId = $pesanan->kode_pesanan.'-'.time();

        try {
            $token = $this->midtrans->snapToken([
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $pesanan->total_harga],
                'item_details' => [
                    ['id' => (string) $pesanan->product_id, 'price' => (int) $pesanan->harga_satuan,
                        'quantity' => (int) $pesanan->jumlah, 'name' => mb_substr($pesanan->nama_produk, 0, 50)],
                    ['id' => 'ONGKIR', 'price' => (int) $pesanan->ongkir, 'quantity' => 1, 'name' => 'Ongkos kirim'],
                ],
                'customer_details' => ['first_name' => $pesanan->nama_penerima, 'phone' => $pesanan->no_hp_penerima],
            ]);
        } catch (Throwable $e) {
            Log::error('Midtrans gagal membuat Snap token', $this->midtrans->exceptionContext($e));

            return response()->json(['pesan' => 'Gagal menghubungi Midtrans'], 502);
        }

        $bayar->update(['midtrans_order_id' => $orderId, 'snap_token' => $token]);

        return response()->json(['token' => $token]);
    }

    public function cek(Pesanan $pesanan): JsonResponse
    {
        $this->milikSaya($pesanan);
        $bayar = $pesanan->pembayaran;
        $orderId = $bayar?->midtrans_order_id;
        $midtransStatus = null;
        $pesan = 'Belum ada transaksi Midtrans untuk pesanan ini.';

        if ($orderId) {
            try {
                $status = $this->midtrans->status((string) $orderId);
                $orderId = (string) ($status->order_id ?? $orderId);
                $midtransStatus = isset($status->transaction_status)
                    ? (string) $status->transaction_status
                    : null;

                try {
                    $result = $this->midtrans->terapkan($status);
                    $pesan = $this->pesanStatus($result);
                } catch (Throwable $e) {
                    Log::error(
                        'Midtrans gagal menyimpan status dari pemeriksaan pembeli',
                        ['order_id' => $orderId] + $this->midtrans->exceptionContext($e)
                    );
                    $pesan = 'Gagal menyimpan status: '.$this->midtrans->safeExceptionMessage($e);
                }
            } catch (Throwable $e) {
                if ($this->midtrans->isNotFound($e)) {
                    Log::warning('Midtrans tidak menemukan transaksi', ['order_id' => $orderId]);
                    $pesan = "Midtrans tidak menemukan transaksi {$orderId}.";
                } else {
                    Log::error(
                        'Midtrans gagal memeriksa status pembayaran',
                        ['order_id' => $orderId] + $this->midtrans->exceptionContext($e)
                    );
                    $pesan = 'Gagal menyimpan status: '.$this->midtrans->safeExceptionMessage($e);
                }
            }
        }

        return response()->json([
            'status' => $pesanan->pembayaran()->value('status_bayar'),
            'midtrans_status' => $midtransStatus,
            'order_id' => $orderId,
            'pesan' => $pesan,
        ]);
    }

    public function notifikasi(Request $request): JsonResponse
    {
        $orderId = (string) $request->input('order_id');
        $receivedStatus = (string) $request->input('transaction_status');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount', '');

        Log::info('Midtrans webhook', [
            'order_id' => $orderId,
            'transaction_status' => $receivedStatus,
        ]);

        $expectedSignature = hash(
            'sha512',
            $orderId.$statusCode.$grossAmount.config('midtrans.server_key')
        );

        if (! hash_equals($expectedSignature, (string) $request->input('signature_key'))) {
            Log::warning('Midtrans webhook: signature tidak cocok', ['order_id' => $orderId]);

            return response()->json(['ok' => false], 403);
        }

        try {
            if (! $this->midtrans->hasPaymentForOrderId($orderId)) {
                Log::warning('Midtrans pesanan tidak ditemukan', ['order_id' => $orderId]);

                return response()->json(['ok' => true]);
            }

            $status = $this->midtrans->status($orderId);
            $this->midtrans->terapkan($status);
        } catch (Throwable $e) {
            if ($this->midtrans->isNotFound($e)) {
                Log::warning('Midtrans webhook: transaksi tidak ditemukan', ['order_id' => $orderId]);

                return response()->json(['ok' => true]);
            }

            Log::error(
                'Midtrans webhook exception',
                ['order_id' => $orderId] + $this->midtrans->exceptionContext($e)
            );

            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * @param array{
     *     outcome: string,
     *     order_id: ?string,
     *     midtrans_status: ?string,
     *     status_bayar: ?string,
     *     status_pesanan: ?string,
     *     updated: bool
     * } $result
     */
    private function pesanStatus(array $result): string
    {
        return match ($result['outcome']) {
            'no_transaction' => 'Belum ada transaksi Midtrans untuk pesanan ini.',
            'not_found' => 'Midtrans tidak menemukan transaksi '.$result['order_id'].'.',
            'amount_mismatch' => 'Nominal pembayaran tidak cocok.',
            'paid' => 'Lunas dan status pembayaran diperbarui.',
            'already_verified', 'duplicate_payment' => 'Pembayaran sudah lunas.',
            'expired' => 'Transaksi '.$result['midtrans_status'].' di Midtrans; silakan bayar lagi.',
            default => 'Pembayaran belum selesai di Midtrans.',
        };
    }
}
