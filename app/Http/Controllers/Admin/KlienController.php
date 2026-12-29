<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Klien;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KlienController extends Controller
{
    public function index()
    {
        return view('admin.klien', [
            'klien' => Klien::orderByRaw("FIELD(status_akun,'Menunggu Verifikasi','Aktif','Nonaktif')")
                ->latest()->paginate(20),
        ]);
    }

    public function aktifkan(Klien $klien)
    {
        $klien->update([
            'status_akun' => 'Aktif', 'alasan_nonaktif' => null,
            'diverifikasi_oleh' => auth('admin')->id(), 'waktu_verifikasi' => now(),
        ]);
        LogAktivitas::catat('klien.aktifkan', 'user_client', $klien->id_client, "{$klien->nama_toko} diaktifkan");

        return back()->with('sukses', 'Akun toko diaktifkan.');
    }

    public function nonaktifkan(Request $request, Klien $klien)
    {
        $data = $request->validate(['alasan_nonaktif' => 'required|string|max:500']);
        $klien->update($data + ['status_akun' => 'Nonaktif']);
        LogAktivitas::catat('klien.nonaktifkan', 'user_client', $klien->id_client, "{$klien->nama_toko} dinonaktifkan", $data['alasan_nonaktif']);

        return back()->with('sukses', 'Akun toko dinonaktifkan.');
    }

    public function hapus(Klien $klien)
    {
        $idClient = $klien->id_client;
        $namaToko = $klien->nama_toko;

        DB::transaction(function () use ($idClient, $namaToko) {
            // Gunakan DB::table agar produk yang di-soft-delete ikut terhapus dan tidak melanggar FK
            $produkIds = DB::table('produk')
                ->where('client_id', $idClient)
                ->pluck('id_produk')
                ->all();

            if ($produkIds !== []) {
                $pesananIds = DB::table('pesanan')
                    ->whereIn('product_id', $produkIds)
                    ->pluck('id_pesanan')
                    ->all();

                DB::table('ulasan')
                    ->whereIn('product_id', $produkIds)
                    ->when($pesananIds !== [], fn ($q) => $q->orWhereIn('order_id', $pesananIds))
                    ->delete();

                if ($pesananIds !== []) {
                    DB::table('pembayaran')->whereIn('order_id', $pesananIds)->delete();
                    DB::table('pesanan')->whereIn('id_pesanan', $pesananIds)->delete();
                }

                DB::table('keranjang')->whereIn('produk_id', $produkIds)->delete();
                DB::table('produk_foto')->whereIn('produk_id', $produkIds)->delete();
                DB::table('produk')->whereIn('id_produk', $produkIds)->delete();
            }

            DB::table('user_client')->where('id_client', $idClient)->delete();

            LogAktivitas::catat('klien.hapus', 'user_client', $idClient, "{$namaToko} beserta seluruh produknya dihapus permanen");
        }, 3);

        return back()->with('sukses', "Akun toko {$namaToko} beserta seluruh produk dan data terkait berhasil dihapus.");
    }
}
