<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Kategori;
use App\Models\Klien;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class KatalogController extends Controller
{
    private function daftar()
    {
        return Produk::tayang()->with('klien', 'kategori')->withAvg('ulasan', 'rating')->withCount('ulasan');
    }

    public function beranda()
    {
        $kolomBanner = Schema::hasTable('banner') ? Schema::getColumnListing('banner') : [];
        $kolomBaru = [
            'id_banner',
            'judul',
            'subjudul',
            'teks_tombol',
            'tautan_tombol',
            'gambar',
            'urutan',
            'aktif',
            'tanggal_mulai',
            'tanggal_selesai',
        ];
        $banner = collect();

        if (array_diff($kolomBaru, $kolomBanner) === []) {
            $banner = Banner::where('aktif', true)
                ->where(function ($query): void {
                    $query->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', now());
                })
                ->where(function ($query): void {
                    $query->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', now());
                })
                ->orderBy('urutan')
                ->orderBy('id_banner')
                ->get();
        } elseif (array_diff(['id_banner', 'judul', 'teks', 'teks_cta', 'url_cta', 'gambar', 'status', 'updated_at'], $kolomBanner) === []) {
            Log::warning('Homepage is using legacy banner columns; apply database/ubah_banner.sql.');

            $bannerLama = Banner::where('status', 'Dipublikasikan')
                ->latest('updated_at')
                ->first();

            if ($bannerLama !== null) {
                $banner = collect([(object) [
                    'judul' => $bannerLama->judul,
                    'subjudul' => $bannerLama->teks,
                    'teks_tombol' => $bannerLama->teks_cta,
                    'tautan_tombol' => $bannerLama->url_cta,
                    'gambar' => $bannerLama->gambar,
                ]]);
            }
        } else {
            Log::warning('Homepage banner table is missing required columns.', [
                'missing_columns' => array_values(array_diff($kolomBaru, $kolomBanner)),
            ]);
        }

        return view('publik.beranda', [
            'banner' => $banner,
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
