<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;
use App\Support\Unggah;

class BannerController extends Controller
{
    public function index()
    {
        return view('admin.banner', ['banner' => Banner::latest('updated_at')->get()]);
    }

    public function store(Request $request)
    {
        return $this->simpan($request, new Banner);
    }

    public function update(Request $request, Banner $banner)
    {
        return $this->simpan($request, $banner);
    }

    public function destroy(Banner $banner)
    {
        Unggah::hapus($banner->gambar);
        $banner->delete();
        LogAktivitas::catat('banner.hapus', 'banner', $banner->id_banner, 'Banner dihapus');

        return back()->with('sukses', 'Banner dihapus.');
    }

    private function simpan(Request $request, Banner $banner)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:160',
            'teks' => 'required|string|max:300',
            'teks_cta' => 'required|string|max:60',
            'url_cta' => ['required', 'string', 'max:200', 'regex:#^(/(?!/)|https?://)#'],
            'status' => 'required|in:Draft,Dipublikasikan',
            'gambar' => ($banner->exists ? 'nullable' : 'required').'|image|mimes:jpg,jpeg,png|max:5120',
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
        LogAktivitas::catat('banner.simpan', 'banner', $banner->id_banner, "Banner disimpan ({$banner->status})");

        return back()->with('sukses', 'Banner disimpan.');
    }
}
