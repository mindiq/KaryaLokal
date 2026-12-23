<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Kategori;
use App\Models\Klien;
use App\Models\Produk;
use Illuminate\Database\QueryException;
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
        $banner = collect();
        $kategori = collect();
        $unggulan = collect();
        $terbaru = collect();
        $dataBerandaGagal = false;

        try {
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
                Log::warning('Homepage is using legacy banner columns; ordering and scheduling require database/ubah_banner.sql.');

                $bannerLama = Banner::where('status', 'Dipublikasikan')
                    ->orderBy('id_banner')
                    ->get();

                $banner = $bannerLama->map(fn (Banner $item): object => (object) [
                    'judul' => $item->judul,
                    'subjudul' => $item->teks,
                    'teks_tombol' => $item->teks_cta,
                    'tautan_tombol' => $item->url_cta,
                    'gambar' => $item->gambar,
                ])->values();
            } else {
                Log::warning('Homepage banner table is missing required columns.', [
                    'missing_columns' => array_values(array_diff($kolomBaru, $kolomBanner)),
                ]);
            }

            $kategori = Kategori::orderBy('id_kategori')->get();
            $unggulan = $this->daftar()->where('unggulan', true)->take(4)->get();
            $terbaru = $this->daftar()->latest('disetujui_pada')->take(8)->get();
        } catch (QueryException $exception) {
            Log::error('Homepage could not load catalogue data.', ['exception' => $exception]);

            $banner = collect();
            $kategori = collect();
            $unggulan = collect();
            $terbaru = collect();
            $dataBerandaGagal = true;
        }

        return view('publik.beranda', [
            'banner' => $banner,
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
