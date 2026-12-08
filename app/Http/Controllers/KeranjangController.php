<?php

namespace App\Http\Controllers;

use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function index()
    {
        $items = auth('pembeli')->user()->keranjang()->with('produk.klien')->latest()->get();

        return view('pembeli.keranjang', [
            'items' => $items,
            'dipilih' => $items->filter(fn ($i) => $i->dipilih && $i->tersedia()),
        ]);
    }

    public function tambah(Request $request, Produk $produk)
    {
        abort_unless($produk->status_produk === 'Aktif' && $produk->klien->aktif(), 404);
        $jumlah = (int) $request->validate(['jumlah' => 'required|integer|min:1'])['jumlah'];
        $beliSekarang = $request->boolean('beli');

        $item = Keranjang::firstOrNew([
            'pembeli_id' => auth('pembeli')->id(), 'produk_id' => $produk->id_produk,
        ]);
        // "Beli sekarang" memakai jumlah yang diminta, bukan menambah isi keranjang
        $total = $beliSekarang ? $jumlah : ($item->jumlah ?? 0) + $jumlah;

        if ($total > $produk->stok) {
            return back()->with('gagal', "Stok hanya {$produk->stok}.");
        }

        if ($beliSekarang) {
            auth('pembeli')->user()->keranjang()->update(['dipilih' => 0]);
        }
        $item->fill(['jumlah' => $total, 'dipilih' => 1])->save();

        return $beliSekarang
            ? redirect()->route('checkout')
            : back()->with('sukses', 'Produk masuk keranjang.');
    }

    public function ubah(Request $request, Keranjang $item)
    {
        abort_unless($item->pembeli_id === auth('pembeli')->id(), 403);
        $data = $request->validate(['jumlah' => 'required|integer|min:1|max:'.max(1, $item->produk->stok)]);
        $item->update(['jumlah' => $data['jumlah'], 'dipilih' => $request->boolean('dipilih')]);

        return back();
    }

    public function hapus(Keranjang $item)
    {
        abort_unless($item->pembeli_id === auth('pembeli')->id(), 403);
        $item->delete();

        return back()->with('sukses', 'Produk dihapus dari keranjang.');
    }
}
