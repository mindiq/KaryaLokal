<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'laporan' => (object) [
                'total_klien' => DB::table('user_client')->count(),
                'klien_aktif' => DB::table('user_client')->where('status_akun', 'Aktif')->count(),
                'klien_menunggu' => DB::table('user_client')->where('status_akun', 'Menunggu Verifikasi')->count(),
                'klien_nonaktif' => DB::table('user_client')->where('status_akun', 'Nonaktif')->count(),
                'total_produk' => DB::table('produk')->whereNull('deleted_at')->count(),
                'produk_aktif' => DB::table('produk')->whereNull('deleted_at')->where('status_produk', 'Aktif')->count(),
                'produk_disembunyikan' => DB::table('produk')->whereNull('deleted_at')->where('status_produk', 'Disembunyikan')->count(),
                'bukti_menunggu' => DB::table('pembayaran')->where('status_bayar', 'Menunggu Verifikasi')->count(),
            ],
            'aktivitas' => LogAktivitas::latest('created_at')->take(10)->get(),
        ]);
    }

    public function transaksi()
    {
        return view('admin.transaksi', [
            'transaksi' => DB::table('v_transaksi_admin')->orderByDesc('tgl_pesanan')->paginate(20),
        ]);
    }
}
