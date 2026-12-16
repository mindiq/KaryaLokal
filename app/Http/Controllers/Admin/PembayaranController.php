<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PembayaranController extends Controller
{
    public function index()
    {
        return view('admin.pembayaran', [
            'pembayaran' => Pembayaran::with('pesanan')
                ->where('status_bayar', 'Menunggu Verifikasi')
                ->orderBy('waktu_bayar')
                ->paginate(20),
        ]);
    }

    public function detail(Pembayaran $pembayaran)
    {
        return view('admin.pembayaran-detail', [
            'bayar' => $pembayaran->load('pesanan'),
            'adaBerkas' => $pembayaran->bukti_transfer
                && Storage::disk('local')->exists($pembayaran->bukti_transfer),
        ]);
    }

    public function bukti(Pembayaran $pembayaran)
    {
        $path = (string) $pembayaran->bukti_transfer;

        abort_unless(
            $path !== ''
            && Storage::disk('local')->exists($path),
            404
        );

        return response()->file(
            Storage::disk('local')->path($path)
        );
    }

    public function setujui(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'nominal_bukti' => 'required|integer|min:1',
            'cek_nominal' => 'accepted',
            'cek_referensi' => 'accepted',
            'cek_terbaca' => 'accepted',
        ]);

        DB::transaction(function () use ($pembayaran, $data) {

            // Kunci pembayaran agar tidak disetujui dua kali.
            $bayar = Pembayaran::whereKey($pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $bayar->status_bayar === 'Menunggu Verifikasi',
                403
            );

            // Kunci pesanan dan ambil data terbaru.
            $pesanan = Pesanan::whereKey($bayar->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $pesanan->status_pesanan === 'Menunggu Pembayaran',
                403
            );

            // Periksa nominal menggunakan data terbaru.
            if (
                (int) $data['nominal_bukti']
                !== (int) $pesanan->total_harga
            ) {
                throw ValidationException::withMessages([
                    'nominal_bukti' => 'Nominal tidak sama dengan total pesanan.',
                ]);
            }

            // Kunci produk sebelum memeriksa dan mengurangi stok.
            $produk = Produk::withTrashed()
                ->whereKey($pesanan->product_id)
                ->lockForUpdate()
                ->first();

            if (! $produk) {
                throw ValidationException::withMessages([
                    'nominal_bukti' => 'Produk pesanan tidak ditemukan.',
                ]);
            }

            if ($produk->stok < $pesanan->jumlah) {
                throw ValidationException::withMessages([
                    'nominal_bukti' => "Stok tersisa {$produk->stok}, tidak cukup untuk pesanan ini.",
                ]);
            }

            // Kurangi stok setelah seluruh pemeriksaan berhasil.
            $produk->decrement('stok', $pesanan->jumlah);

            // Verifikasi pembayaran terlebih dahulu.
            $bayar->update([
                'status_bayar' => 'Terverifikasi',
                'verified_by' => auth('admin')->id(),
                'waktu_verifikasi' => now(),
                'nominal_bukti' => $data['nominal_bukti'],
                'cek_nominal' => 1,
                'cek_referensi' => 1,
                'cek_terbaca' => 1,
            ]);

            // Baru ubah status pesanan.
            $pesanan->update([
                'status_pesanan' => 'Diproses',
            ]);

            LogAktivitas::catat(
                'bayar.setujui',
                'pembayaran',
                $bayar->id_pembayaran,
                "Pembayaran {$pesanan->kode_pesanan} diverifikasi"
            );

        }, 3);

        return redirect()
            ->route('admin.pembayaran')
            ->with('sukses', 'Pembayaran terverifikasi, pesanan diproses.');
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'alasan_tolak' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($pembayaran, $data) {

            $bayar = Pembayaran::whereKey($pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $bayar->status_bayar === 'Menunggu Verifikasi',
                403
            );

            $pesanan = Pesanan::whereKey($bayar->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $bayar->update([
                'status_bayar' => 'Bukti Ditolak',
                'verified_by' => auth('admin')->id(),
                'waktu_verifikasi' => now(),
                'alasan_tolak' => $data['alasan_tolak'],
            ]);

            LogAktivitas::catat(
                'bayar.tolak',
                'pembayaran',
                $bayar->id_pembayaran,
                "Bukti {$pesanan->kode_pesanan} ditolak",
                $data['alasan_tolak']
            );

        }, 3);

        return redirect()
            ->route('admin.pembayaran')
            ->with('sukses', 'Bukti ditolak.');
    }
}
?>