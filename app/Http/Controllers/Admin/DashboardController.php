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
            'laporan' => DB::table('v_laporan_admin')->first(),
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
