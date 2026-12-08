<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    private function validasi(Request $request, ?Kategori $kategori = null): array
    {
        return $request->validate([
            'nama_kategori' => 'required|string|max:80|unique:kategori,nama_kategori,'.($kategori?->id_kategori ?? 'NULL').',id_kategori',
            'deskripsi' => 'required|string|max:255',
        ]);
    }

    public function index()
    {
        return view('admin.kategori', ['kategori' => Kategori::withCount(['produk' => fn ($q) => $q->withTrashed()])->get()]);
    }

    public function store(Request $request)
    {
        $k = Kategori::create($this->validasi($request));
        LogAktivitas::catat('kategori.tambah', 'kategori', $k->id_kategori, "Kategori {$k->nama_kategori} ditambahkan");

        return back()->with('sukses', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori)
    {
        $kategori->update($this->validasi($request, $kategori));
        LogAktivitas::catat('kategori.ubah', 'kategori', $kategori->id_kategori, "Kategori {$kategori->nama_kategori} diubah");

        return back()->with('sukses', 'Kategori disimpan.');
    }

    public function destroy(Kategori $kategori)
    {
        if ($kategori->produk()->withTrashed()->exists()) {
            return back()->with('gagal', 'Kategori masih dipakai produk, tidak bisa dihapus.');
        }
        $kategori->delete();
        LogAktivitas::catat('kategori.hapus', 'kategori', $kategori->id_kategori, "Kategori {$kategori->nama_kategori} dihapus");

        return back()->with('sukses', 'Kategori dihapus.');
    }
}
