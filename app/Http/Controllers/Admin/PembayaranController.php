<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Pembayaran;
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
            'pembayaran' => Pembayaran::with('pesanan')->where('status_bayar', 'Menunggu Verifikasi')
                ->orderBy('waktu_bayar')->paginate(20),
        ]);
    }

    public function detail(Pembayaran $pembayaran)
    {
        return view('admin.pembayaran-detail', [
            'bayar' => $pembayaran->load('pesanan'),
            'adaBerkas' => $pembayaran->bukti_transfer && Storage::disk('local')->exists($pembayaran->bukti_transfer),
        ]);
    }

    public function bukti(Pembayaran $pembayaran)
    {
        $path = (string) $pembayaran->bukti_transfer;
        abort_unless($path !== '' && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }

    public function setujui(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'nominal_bukti' => 'required|integer|min:1',
            'cek_nominal' => 'accepted',
            'cek_referensi' => 'accepted',
            'cek_terbaca' => 'accepted',
        ]);
        if ((int) $data['nominal_bukti'] !== (int) $pembayaran->pesanan->total_harga) {
            throw ValidationException::withMessages(['nominal_bukti' => 'Nominal tidak sama dengan total pesanan.']);
        }

        DB::transaction(function () use ($pembayaran, $data) {
            $bayar = Pembayaran::lockForUpdate()->find($pembayaran->id_pembayaran);
            abort_unless($bayar->status_bayar === 'Menunggu Verifikasi', 403);

            $pesanan = $bayar->pesanan;
            // Stok dikurangi saat pembayaran sah, bukan saat pesanan dibuat
            $produk = Produk::withTrashed()->lockForUpdate()->find($pesanan->product_id);
            if ($produk->stok < $pesanan->jumlah) {
                throw ValidationException::withMessages(['nominal_bukti' => "Stok tersisa {$produk->stok}, tidak cukup untuk pesanan ini."]);
            }
            $produk->decrement('stok', $pesanan->jumlah);

            $bayar->update([
                'status_bayar' => 'Terverifikasi', 'verified_by' => auth('admin')->id(), 'waktu_verifikasi' => now(),
                'nominal_bukti' => $data['nominal_bukti'], 'cek_nominal' => 1, 'cek_referensi' => 1, 'cek_terbaca' => 1,
            ]);
            $pesanan->update(['status_pesanan' => 'Diproses']);
            LogAktivitas::catat('bayar.setujui', 'pembayaran', $bayar->id_pembayaran, "Pembayaran {$pesanan->kode_pesanan} diverifikasi");
        });

        return redirect()->route('admin.pembayaran')->with('sukses', 'Pembayaran terverifikasi, pesanan diproses.');
    }

    public function tolak(Request $request, Pembayaran $pembayaran)
    {
        abort_unless($pembayaran->status_bayar === 'Menunggu Verifikasi', 403);
        $data = $request->validate(['alasan_tolak' => 'required|string|max:500']);
        $pembayaran->update($data + [
            'status_bayar' => 'Bukti Ditolak', 'verified_by' => auth('admin')->id(), 'waktu_verifikasi' => now(),
        ]);
        LogAktivitas::catat('bayar.tolak', 'pembayaran', $pembayaran->id_pembayaran,
            "Bukti {$pembayaran->pesanan->kode_pesanan} ditolak", $data['alasan_tolak']);

        return redirect()->route('admin.pembayaran')->with('sukses', 'Bukti ditolak.');
    }
}
