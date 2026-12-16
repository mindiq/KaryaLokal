<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use App\Models\LogAktivitas;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProdukController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'Pending');

        abort_unless(
            in_array($status, ['Pending', 'Aktif', 'Ditolak'], true),
            404
        );

        return view('admin.produk', [
            'status' => $status,
            'produk' => Produk::with('klien', 'kategori')
                ->where('status_produk', $status)
                ->latest('updated_at')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function detail(Produk $produk)
    {
        return view('admin.produk-detail', [
            'produk' => $produk->load('fotos', 'klien', 'kategori'),
        ]);
    }

    public function setujui(Produk $produk)
    {
        abort_unless(
            in_array($produk->status_produk, ['Pending', 'Ditolak'], true),
            403
        );

        DB::transaction(function () use ($produk) {
            $produk = Produk::whereKey($produk->id_produk)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                in_array($produk->status_produk, ['Pending', 'Ditolak'], true),
                403
            );

            $produk->update([
                'status_produk' => 'Aktif',
                'catatan_admin' => null,
                'verified_by' => auth('admin')->id(),
                'disetujui_pada' => now(),
            ]);

            LogAktivitas::catat(
                'produk.setujui',
                'produk',
                $produk->id_produk,
                "{$produk->nama_produk} disetujui admin"
            );
        });

        return redirect()
            ->route('admin.produk', ['status' => 'Aktif'])
            ->with('sukses', 'Produk berhasil disetujui dan ditampilkan.');
    }

    public function sembunyikan(Request $request, Produk $produk)
    {
        $data = $request->validate([
            'catatan_admin' => 'required|string|max:500',
        ]);

        abort_unless(
            in_array($produk->status_produk, ['Pending', 'Aktif'], true),
            403
        );

        DB::transaction(function () use ($produk, $data) {
            $produk = Produk::whereKey($produk->id_produk)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                in_array($produk->status_produk, ['Pending', 'Aktif'], true),
                403
            );

            $produk->update([
                'status_produk' => 'Ditolak',
                'catatan_admin' => $data['catatan_admin'],
                'verified_by' => auth('admin')->id(),
                'disetujui_pada' => null,
                'unggulan' => false,
            ]);

            LogAktivitas::catat(
                'produk.tolak',
                'produk',
                $produk->id_produk,
                "{$produk->nama_produk} ditolak admin",
                $data['catatan_admin']
            );
        });

        return redirect()
            ->route('admin.produk', ['status' => 'Ditolak'])
            ->with('sukses', 'Produk berhasil ditolak.');
    }

    public function tampilkan(Produk $produk)
    {
        return $this->setujui($produk);
    }

    public function unggulan(Produk $produk)
    {
        abort_unless($produk->status_produk === 'Aktif', 403);

        $produk->update([
            'unggulan' => ! $produk->unggulan,
        ]);

        LogAktivitas::catat(
            'produk.unggulan',
            'produk',
            $produk->id_produk,
            $produk->nama_produk . (
                $produk->unggulan
                    ? ' dijadikan unggulan'
                    : ' dilepas dari unggulan'
            )
        );

        return back()->with('sukses', 'Status unggulan diperbarui.');
    }

    public function hapus(Request $request, Produk $produk)
    {
        $data = $request->validate([
            'alasan_hapus' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($produk, $data) {
            $produk = Produk::whereKey($produk->id_produk)
                ->lockForUpdate()
                ->firstOrFail();

            $produk->update($data);

            Keranjang::where('produk_id', $produk->id_produk)->delete();

            $produk->delete();

            LogAktivitas::catat(
                'produk.hapus',
                'produk',
                $produk->id_produk,
                "{$produk->nama_produk} dihapus",
                $data['alasan_hapus']
            );
        });

        return redirect()
            ->route('admin.produk')
            ->with('sukses', 'Produk berhasil dihapus.');
    }
}
?>