<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Klien;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;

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
}
