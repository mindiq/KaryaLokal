<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use App\Models\LogAktivitas;
use App\Models\Produk;
use Illuminate\Http\Request;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'Pending');

        return view('admin.produk', [
            'status' => $status,
            'produk' => Produk::with('klien', 'kategori')->where('status_produk', $status)
                ->orderByDesc('diajukan_pada')->paginate(15)->withQueryString(),
        ]);
    }

    public function detail(Produk $produk)
    {
        return view('admin.produk-detail', ['produk' => $produk->load('fotos', 'klien', 'kategori')]);
    }

    public function setujui(Produk $produk)
    {
        abort_unless($produk->status_produk === 'Pending', 403);
        $produk->update([
            'status_produk' => 'Aktif', 'verified_by' => auth('admin')->id(),
            'disetujui_pada' => now(), 'catatan_admin' => null,
        ]);
        LogAktivitas::catat('produk.setujui', 'produk', $produk->id_produk, "{$produk->nama_produk} disetujui");

        return redirect()->route('admin.produk')->with('sukses', 'Produk disetujui.');
    }

    public function tolak(Request $request, Produk $produk)
    {
        abort_unless($produk->status_produk === 'Pending', 403);
        $data = $request->validate(['catatan_admin' => 'required|string|max:500']);
        $produk->update($data + ['status_produk' => 'Ditolak', 'verified_by' => auth('admin')->id()]);
        LogAktivitas::catat('produk.tolak', 'produk', $produk->id_produk, "{$produk->nama_produk} ditolak", $data['catatan_admin']);

        return redirect()->route('admin.produk')->with('sukses', 'Produk ditolak.');
    }

    public function unggulan(Produk $produk)
    {
        $produk->update(['unggulan' => ! $produk->unggulan]);
        LogAktivitas::catat('produk.unggulan', 'produk', $produk->id_produk,
            $produk->nama_produk.($produk->unggulan ? ' dijadikan unggulan' : ' dilepas dari unggulan'));

        return back()->with('sukses', 'Status unggulan diperbarui.');
    }

    public function hapus(Request $request, Produk $produk)
    {
        $data = $request->validate(['alasan_hapus' => 'required|string|max:500']);
        $produk->update($data);
        Keranjang::where('produk_id', $produk->id_produk)->delete();
        $produk->delete();
        LogAktivitas::catat('produk.hapus', 'produk', $produk->id_produk, "{$produk->nama_produk} dihapus", $data['alasan_hapus']);

        return redirect()->route('admin.produk')->with('sukses', 'Produk dihapus.');
    }
}
