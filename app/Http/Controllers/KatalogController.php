<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Klien;
use App\Models\Produk;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KatalogController extends Controller
{
    private function daftar()
    {
        return Produk::tayang()->with('klien', 'kategori')->withAvg('ulasan', 'rating')->withCount('ulasan');
    }

    public function beranda()
    {
        $kategori = collect();
        $unggulan = collect();
        $terbaru = collect();
        $dataBerandaGagal = false;

        try {
            $kategori = Kategori::orderBy('id_kategori')->get();
            $unggulan = $this->daftar()->where('unggulan', true)->take(4)->get();
            $terbaru = $this->daftar()->latest('disetujui_pada')->take(8)->get();
        } catch (QueryException $exception) {
            Log::error('Homepage catalogue query failed.', ['exception' => $exception]);
            $kategori = collect();
            $unggulan = collect();
            $terbaru = collect();
            $dataBerandaGagal = true;
        }

        return view('publik.beranda', [
            'kategori' => $kategori,
            'unggulan' => $unggulan,
            'terbaru' => $terbaru,
            'dataBerandaGagal' => $dataBerandaGagal,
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
