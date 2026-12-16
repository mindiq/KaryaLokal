<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    private function milikSaya(Pesanan $pesanan): void
    {
        abort_unless($pesanan->pembeli_id === auth('pembeli')->id(), 403);
    }

    public function bayar(Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);
        $bayar = $pesanan->pembayaran;
        abort_unless($bayar && $bayar->metode_bayar === 'Midtrans' && $bayar->status_bayar === 'Belum Dibayar', 403);

        $orderId = $pesanan->kode_pesanan.'-'.time();

        try {
            $token = Snap::getSnapToken([
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $pesanan->total_harga],
                'item_details' => [
                    ['id' => (string) $pesanan->product_id, 'price' => (int) $pesanan->harga_satuan,
                        'quantity' => (int) $pesanan->jumlah, 'name' => mb_substr($pesanan->nama_produk, 0, 50)],
                    ['id' => 'ONGKIR', 'price' => (int) $pesanan->ongkir, 'quantity' => 1, 'name' => 'Ongkos kirim'],
                ],
                'customer_details' => ['first_name' => $pesanan->nama_penerima, 'phone' => $pesanan->no_hp_penerima],
            ]);
        } catch (\Throwable $e) {
            Log::error('Midtrans snap: '.$e->getMessage());

            return response()->json(['pesan' => 'Gagal menghubungi Midtrans'], 502);
        }

        $bayar->update(['midtrans_order_id' => $orderId, 'snap_token' => $token]);

        return response()->json(['token' => $token]);
    }

    public function cek(Pesanan $pesanan)
    {
        $this->milikSaya($pesanan);
        $id = $pesanan->pembayaran->midtrans_order_id;

        if ($id) {
            try {
                $this->terapkan((object) Transaction::status($id));
            } catch (\Throwable $e) {
                Log::info('Midtrans cek: '.$e->getMessage());
            }
        }

        return response()->json(['status' => $pesanan->pembayaran()->first()->status_bayar]);
    }

    public function notifikasi(Request $r)
    {
        $kunci = hash('sha512', $r->input('order_id').$r->input('status_code').$r->input('gross_amount').config('midtrans.server_key'));
        abort_unless(hash_equals($kunci, (string) $r->input('signature_key')), 403);

        if (Pembayaran::where('midtrans_order_id', $r->input('order_id'))->exists()) {
            $this->terapkan((object) Transaction::status($r->input('order_id')));
        }

        return response()->json(['ok' => true]);
    }

    private function terapkan(object $s): void
    {
        $status = $s->transaction_status ?? '';
        $lunas = $status === 'settlement'
            || ($status === 'capture' && ($s->fraud_status ?? 'accept') === 'accept');

        DB::transaction(function () use ($s, $lunas) {
            $bayar = Pembayaran::where('midtrans_order_id', $s->order_id)->lockForUpdate()->first();
            if (! $bayar) {
                return;
            }
            $pesanan = $bayar->pesanan;

            if ((int) round((float) $s->gross_amount) !== (int) $pesanan->total_harga) {
                Log::warning("Midtrans: nominal {$s->gross_amount} tidak sama dengan pesanan {$pesanan->kode_pesanan}");

                return;
            }

            $bayar->jenis_pembayaran = $s->payment_type ?? $bayar->jenis_pembayaran;

            if ($lunas && $bayar->status_bayar !== 'Terverifikasi') {
                $produk = Produk::withTrashed()->lockForUpdate()->find($pesanan->product_id);
                if ($produk->stok < $pesanan->jumlah) {
                    Log::warning("Midtrans: stok kurang untuk {$pesanan->kode_pesanan}, perlu refund manual");
                }
                $produk->update(['stok' => max(0, $produk->stok - $pesanan->jumlah)]);

                $bayar->fill([
                    'status_bayar' => 'Terverifikasi', 'waktu_bayar' => now(), 'waktu_verifikasi' => now(),
                    'nominal_bukti' => (int) $pesanan->total_harga,
                    'cek_nominal' => 1, 'cek_referensi' => 1, 'cek_terbaca' => 1,
                ]);
                $bayar->save();

                if ($pesanan->status_pesanan === 'Menunggu Pembayaran') {
                    $pesanan->update(['status_pesanan' => 'Diproses']);
                }
            } else {
                $bayar->save();
            }
        });
    }
}
