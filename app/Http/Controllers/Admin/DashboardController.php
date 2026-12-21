<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index()
    {
        $mulai = Carbon::today()->subDays(29);
        $akhir = Carbon::today()->endOfDay();

        $pesananHarian = DB::table('pesanan')
            ->selectRaw('DATE(tgl_pesanan) as tanggal')
            ->selectRaw('COUNT(*) as total')
            ->whereBetween('tgl_pesanan', [$mulai, $akhir])
            ->groupByRaw('DATE(tgl_pesanan)')
            ->pluck('total', 'tanggal');

        $pesananChartLabels = [];
        $pesananChartData = [];
        $pesananChartTotal = 0;

        for ($offset = 0; $offset < 30; $offset++) {
            $hari = $mulai->copy()->addDays($offset);
            $tanggal = $hari->toDateString();
            $total = (int) ($pesananHarian[$tanggal] ?? 0);

            $pesananChartLabels[] = $hari->locale('id')->translatedFormat('d M');
            $pesananChartData[] = $total;
            $pesananChartTotal += $total;
        }

        $produkTerlaris = DB::table('pesanan as p')
            ->join('pembayaran as pay', 'pay.order_id', '=', 'p.id_pesanan')
            ->where('pay.status_bayar', 'Terverifikasi')
            ->select('p.product_id')
            ->selectRaw('MAX(p.nama_produk) as nama_produk')
            ->selectRaw('SUM(p.jumlah) as total_terjual')
            ->groupBy('p.product_id')
            ->orderByDesc('total_terjual')
            ->limit(5)
            ->get();

        $produkTerlarisLabels = [];
        $produkTerlarisData = [];

        foreach ($produkTerlaris as $produk) {
            $produkTerlarisLabels[] = Str::limit((string) $produk->nama_produk, 24, '…');
            $produkTerlarisData[] = (int) $produk->total_terjual;
        }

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
            'pesananChart' => [
                'labels' => $pesananChartLabels,
                'data' => $pesananChartData,
                'total' => $pesananChartTotal,
            ],
            'produkTerlarisChart' => [
                'labels' => $produkTerlarisLabels,
                'data' => $produkTerlarisData,
                'nama_terlaris' => $produkTerlaris->first()
                    ? (string) $produkTerlaris->first()->nama_produk
                    : null,
                'total_terlaris' => $produkTerlaris->first()
                    ? (int) $produkTerlaris->first()->total_terjual
                    : 0,
            ],
        ]);
    }

    public function transaksi()
    {
        return view('admin.transaksi', [
            'transaksi' => DB::table('v_transaksi_admin')->orderByDesc('tgl_pesanan')->paginate(20),
        ]);
    }
}
