<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\LogAktivitas;
use App\Support\Unggah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        $tableExists = Schema::hasTable('banner');
        $kolom = $tableExists ? Schema::getColumnListing('banner') : [];
        $kolomWajib = [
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
            'admin_id',
            'created_at',
            'updated_at',
        ];
        $schemaLengkap = $tableExists && array_diff($kolomWajib, $kolom) === [];

        if ($schemaLengkap) {
            $banner = Banner::orderBy('urutan')->orderBy('id_banner')->get();
        } elseif ($tableExists) {
            $missingColumns = array_values(array_diff($kolomWajib, $kolom));
            Log::warning('Admin banner page is read-only because the banner schema is incomplete.', [
                'missing_columns' => $missingColumns,
            ]);

            $banner = Banner::query()->get()->map(function (Banner $item) use ($kolom): Banner {
                $item->setAttribute('judul', $item->getAttribute('judul') ?? '');
                $item->setAttribute('subjudul', $item->getAttribute('subjudul') ?? $item->getAttribute('teks') ?? '');
                $item->setAttribute('teks_tombol', $item->getAttribute('teks_tombol') ?? $item->getAttribute('teks_cta') ?? '');
                $item->setAttribute('tautan_tombol', $item->getAttribute('tautan_tombol') ?? $item->getAttribute('url_cta') ?? '');
                $item->setAttribute('gambar', $item->getAttribute('gambar') ?? '');
                $item->setAttribute('urutan', (int) ($item->getAttribute('urutan') ?? 0));
                $item->setAttribute(
                    'aktif',
                    (bool) ($item->getAttribute('aktif') ?? ($item->getAttribute('status') === 'Dipublikasikan')),
                );
                $item->setAttribute('tanggal_mulai', $item->getAttribute('tanggal_mulai'));
                $item->setAttribute('tanggal_selesai', $item->getAttribute('tanggal_selesai'));

                return $item;
            });

            if (in_array('updated_at', $kolom, true)) {
                $banner = $banner->sortByDesc('updated_at')->values();
            }
        } else {
            $banner = collect();
            Log::warning('Admin banner page is read-only because the banner table does not exist.');
        }

        return view('admin.banner', [
            'banner' => $banner,
            'schemaBannerLengkap' => $schemaLengkap,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->simpan($request, new Banner);
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        return $this->simpan($request, $banner);
    }

    public function toggle(Banner $banner): RedirectResponse
    {
        $banner->aktif = ! $banner->aktif;
        $banner->save();

        $aksi = $banner->aktif ? 'banner.aktifkan' : 'banner.sembunyikan';
        $keterangan = $banner->aktif ? 'Banner diaktifkan' : 'Banner disembunyikan';
        LogAktivitas::catat($aksi, 'banner', $banner->id_banner, $keterangan);

        return back()->with('sukses', $keterangan.'.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $gambar = $banner->gambar;
        $banner->delete();
        Unggah::hapus($gambar);
        LogAktivitas::catat('banner.hapus', 'banner', $banner->id_banner, 'Banner dihapus');

        return back()->with('sukses', 'Banner dihapus.');
    }

    private function simpan(Request $request, Banner $banner): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'subjudul' => ['required', 'string', 'max:300'],
            'teks_tombol' => ['required', 'string', 'max:60'],
            'tautan_tombol' => ['required', 'string', 'max:500', 'regex:#^(/(?!/)|https?://)#'],
            'urutan' => ['required', 'integer', 'min:0'],
            'aktif' => ['required', 'boolean'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'gambar' => [
                ($banner->exists ? 'nullable' : 'required'),
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4095',
            ],
        ]);

        if ($file = $request->file('gambar')) {
            $gambarLama = $banner->gambar;
            $data['gambar'] = Unggah::simpan($file, 'banner');
        } else {
            unset($data['gambar']);
        }
        $banner->fill($data + ['admin_id' => auth('admin')->id()])->save();
        if (isset($gambarLama) && $gambarLama) {
            Unggah::hapus($gambarLama);
        }
        $aksi = $banner->wasRecentlyCreated ? 'banner.tambah' : 'banner.ubah';
        $keterangan = $banner->wasRecentlyCreated ? 'Banner ditambahkan' : 'Banner diubah';
        LogAktivitas::catat($aksi, 'banner', $banner->id_banner, $keterangan);

        return back()->with('sukses', 'Banner disimpan.');
    }
}
