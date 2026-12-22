<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Kategori;
use App\Models\Klien;
use App\Models\Produk;
use Illuminate\Http\Request;

class KatalogController extends Controller
{
    private function daftar()
    {
        return Produk::tayang()->with('klien', 'kategori')->withAvg('ulasan', 'rating')->withCount('ulasan');
    }

    public function beranda()
    {
        return view('publik.beranda', [
            'banner' => Banner::where('status', 'Dipublikasikan')->latest('updated_at')->first(),
            'kategori' => Kategori::orderBy('id_kategori')->get(),
            'unggulan' => $this->daftar()->where('unggulan', true)->take(4)->get(),
            'terbaru' => $this->daftar()->latest('disetujui_pada')->take(8)->get(),
        ]);
    }

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $query = $this->daftar()
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nama_produk', 'like', "%$cari%")->orWhere('deskripsi', 'like', "%$cari%")))
            ->when($request->query('kategori'), fn ($q, $id) => $q->where('category_id', $id));

        match ($request->query('urut')) {
            'termurah' => $query->orderBy('harga'),
            'termahal' => $query->orderByDesc('harga'),
            default => $query->latest('disetujui_pada'),
        };

        return view('publik.katalog', [
            'produk' => $query->paginate(12)->withQueryString(),
            'kategori' => Kategori::orderBy('id_kategori')->get(),
            'cari' => $cari,
        ]);
    }

    public function detail(Produk $produk)
    {
        abort_unless($produk->status_produk === 'Aktif' && $produk->klien->aktif(), 404);

        $produk->load('fotos');
        if ($produk->fotos->isEmpty() && trim((string) $produk->foto) !== '') {
            $produk->fotos()->create([
                'file_foto' => $produk->foto,
                'is_utama' => 1,
                'urutan' => 0,
            ]);
        }

        return view('publik.detail', ['produk' => $produk->load('fotos', 'ulasan', 'kategori')]);
    }

    public function toko(Klien $klien)
    {
        abort_unless($klien->aktif(), 404);

        return view('publik.toko', [
            'klien' => $klien,
            'produk' => $this->daftar()->where('client_id', $klien->id_client)->get(),
        ]);
    }
}
