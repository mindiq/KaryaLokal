<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\LogAktivitas;
use App\Support\Unggah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banner', [
            'banner' => Banner::orderBy('urutan')->orderBy('id_banner')->get(),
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
