<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function status(string $orderId): object
    {
        return (object) Transaction::status($orderId);
    }

    public function snapToken(array $payload): string
    {
        return Snap::getSnapToken($payload);
    }

    public function isNotFound(Throwable $exception): bool
    {
        return (int) $exception->getCode() === 404;
    }

    public function hasPaymentForOrderId(string $orderId): bool
    {
        return $this->findPayment($orderId) !== null;
    }

    /**
     * @return array{
     *     outcome: string,
     *     order_id: ?string,
     *     midtrans_status: ?string,
     *     status_bayar: ?string,
     *     status_pesanan: ?string,
     *     updated: bool
     * }
     */
    public function sinkronkan(Pesanan $pesanan, ?object $status = null): array
    {
        if ($status === null) {
            $orderId = $pesanan->pembayaran?->midtrans_order_id;
            if (! $orderId) {
                return [
                    'outcome' => 'no_transaction',
                    'order_id' => null,
                    'midtrans_status' => null,
                    'status_bayar' => $pesanan->pembayaran?->status_bayar,
                    'status_pesanan' => $pesanan->status_pesanan,
                    'updated' => false,
                ];
            }

            $status = $this->status((string) $orderId);
        }

        return $this->terapkan($status);
    }

    /**
     * @return array{
     *     outcome: string,
     *     order_id: ?string,
     *     midtrans_status: ?string,
     *     status_bayar: ?string,
     *     status_pesanan: ?string,
     *     updated: bool
     * }
     */
    public function terapkan(object $status): array
    {
        $orderId = (string) ($status->order_id ?? '');
        $transactionStatus = (string) ($status->transaction_status ?? '');
        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && ($status->fraud_status ?? '') === 'accept');

        return DB::transaction(function () use ($status, $orderId, $transactionStatus, $isPaid): array {
            $bayar = $this->findPayment($orderId, true);

            if (! $bayar || $bayar->metode_bayar !== 'Midtrans') {
                Log::warning('Midtrans pesanan tidak ditemukan', ['order_id' => $orderId]);

                return [
                    'outcome' => 'not_found',
                    'order_id' => $orderId !== '' ? $orderId : null,
                    'midtrans_status' => $transactionStatus !== '' ? $transactionStatus : null,
                    'status_bayar' => $bayar?->status_bayar,
                    'status_pesanan' => $bayar?->pesanan?->status_pesanan,
                    'updated' => false,
                ];
            }

            $pesanan = $bayar->pesanan;
            if (! $pesanan) {
                Log::warning('Midtrans pesanan tidak ditemukan', ['order_id' => $orderId]);

                return [
                    'outcome' => 'not_found',
                    'order_id' => $orderId,
                    'midtrans_status' => $transactionStatus !== '' ? $transactionStatus : null,
                    'status_bayar' => $bayar->status_bayar,
                    'status_pesanan' => null,
                    'updated' => false,
                ];
            }

            if ($bayar->status_bayar === 'Terverifikasi') {
                $orderIdBerbeda = $orderId !== (string) $bayar->midtrans_order_id;
                if ($isPaid && $orderIdBerbeda) {
                    Log::warning('Midtrans: pembayaran ganda, perlu refund', [
                        'kode_pesanan' => $pesanan->kode_pesanan,
                        'order_id' => $orderId,
                        'gross_amount' => $status->gross_amount ?? null,
                    ]);
                }

                return [
                    'outcome' => $isPaid && $orderIdBerbeda ? 'duplicate_payment' : 'already_verified',
                    'order_id' => $orderId,
                    'midtrans_status' => $transactionStatus !== '' ? $transactionStatus : null,
                    'status_bayar' => $bayar->status_bayar,
                    'status_pesanan' => $pesanan->status_pesanan,
                    'updated' => false,
                ];
            }

            if (! $isPaid) {
                return [
                    'outcome' => in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)
                        ? 'expired'
                        : 'pending',
                    'order_id' => $orderId,
                    'midtrans_status' => $transactionStatus !== '' ? $transactionStatus : null,
                    'status_bayar' => $bayar->status_bayar,
                    'status_pesanan' => $pesanan->status_pesanan,
                    'updated' => false,
                ];
            }

            if (
                ! is_numeric($status->gross_amount ?? null)
                || (int) round((float) $status->gross_amount) !== (int) $pesanan->total_harga
            ) {
                Log::warning('Midtrans: nominal tidak cocok', [
                    'kode_pesanan' => $pesanan->kode_pesanan,
                    'order_id' => $orderId,
                    'gross_amount' => $status->gross_amount ?? null,
                    'total_harga' => $pesanan->total_harga,
                ]);

                return [
                    'outcome' => 'amount_mismatch',
                    'order_id' => $orderId,
                    'midtrans_status' => $transactionStatus,
                    'status_bayar' => $bayar->status_bayar,
                    'status_pesanan' => $pesanan->status_pesanan,
                    'updated' => false,
                ];
            }

            $produk = Produk::withTrashed()
                ->whereKey($pesanan->product_id)
                ->lockForUpdate()
                ->first();

            if (! $produk) {
                throw new \RuntimeException('Produk pesanan tidak ditemukan.');
            }

            if ($produk->stok < $pesanan->jumlah) {
                Log::warning('Midtrans: stok kurang, stok diturunkan menjadi nol', [
                    'kode_pesanan' => $pesanan->kode_pesanan,
                    'stok' => $produk->stok,
                    'jumlah' => $pesanan->jumlah,
                ]);
            }

            if (Schema::hasColumn('pembayaran', 'jenis_pembayaran') && isset($status->payment_type)) {
                $bayar->jenis_pembayaran = $status->payment_type;
            }

            $produk->update([
                'stok' => max(0, $produk->stok - $pesanan->jumlah),
            ]);

            $bayar->midtrans_order_id = $orderId;
            $bayar->fill([
                'status_bayar' => 'Terverifikasi',
                'waktu_bayar' => now(),
                'waktu_verifikasi' => now(),
                'nominal_bukti' => (int) $pesanan->total_harga,
                'cek_nominal' => 1,
                'cek_referensi' => 1,
                'cek_terbaca' => 1,
            ]);
            $bayar->save();

            $pesanan->update(['status_pesanan' => 'Diproses']);

            return [
                'outcome' => 'paid',
                'order_id' => $orderId,
                'midtrans_status' => $transactionStatus,
                'status_bayar' => $bayar->status_bayar,
                'status_pesanan' => $pesanan->status_pesanan,
                'updated' => true,
            ];
        });
    }

    public function safeExceptionMessage(Throwable $exception): string
    {
        $message = $exception->getMessage();
        $serverKey = (string) config('midtrans.server_key');

        if ($serverKey !== '') {
            $message = str_replace($serverKey, '[redacted]', $message);
        }

        $message = trim(preg_replace('/\s+/', ' ', $message) ?? '');

        return $message !== '' ? mb_substr($message, 0, 180) : 'Kesalahan tidak diketahui.';
    }

    /**
     * @return array{exception: string, message: string, file: string, line: int}
     */
    public function exceptionContext(Throwable $exception): array
    {
        return [
            'exception' => get_class($exception),
            'message' => $this->safeExceptionMessage($exception),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ];
    }

    private function findPayment(string $orderId, bool $lock = false): ?Pembayaran
    {
        $paymentQuery = Pembayaran::query()
            ->with('pesanan')
            ->where('midtrans_order_id', $orderId);

        if ($lock) {
            $paymentQuery->lockForUpdate();
        }

        $bayar = $paymentQuery->first();

        if ($bayar || $orderId === '') {
            return $bayar;
        }

        $kodePesanan = preg_replace('/-\d+$/', '', $orderId) ?? '';
        $pesanan = Pesanan::where('kode_pesanan', $kodePesanan)->first();

        if (! $pesanan) {
            return null;
        }

        $paymentQuery = Pembayaran::query()
            ->with('pesanan')
            ->where('order_id', $pesanan->id_pesanan);

        if ($lock) {
            $paymentQuery->lockForUpdate();
        }

        return $paymentQuery->first();
    }
}
