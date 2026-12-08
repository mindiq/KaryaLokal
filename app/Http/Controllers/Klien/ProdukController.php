<?php

namespace App\Http\Controllers\Klien;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProdukController extends Controller
{
    private function milikSaya(Produk $produk): void
    {
        abort_unless($produk->client_id === auth('klien')->id(), 403);
    }

    public function create()
    {
        return view('klien.form', ['produk' => new Produk, 'kategori' => Kategori::all()]);
    }

    public function edit(Produk $produk)
    {
        $this->milikSaya($produk);

        return view('klien.form', ['produk' => $produk->load('fotos'), 'kategori' => Kategori::all()]);
    }

    public function store(Request $request)
    {
        return $this->proses($request, new Produk);
    }

    public function update(Request $request, Produk $produk)
    {
        $this->milikSaya($produk);

        return $this->proses($request, $produk);
    }

    public function destroy(Produk $produk)
    {
        $this->milikSaya($produk);
        Keranjang::where('produk_id', $produk->id_produk)->delete();
        $produk->delete(); // hapus lunak, riwayat pesanan tetap aman

        return redirect()->route('klien.dashboard')->with('sukses', 'Produk dihapus.');
    }

    private function proses(Request $request, Produk $produk)
    {
        $baru = ! $produk->exists;
        $data = $request->validate([
            'nama_produk' => 'required|string|max:150',
            'category_id' => 'required|exists:kategori,id_kategori',
            'deskripsi' => 'required|string|max:3000',
            'harga' => 'required|integer|min:1000|max:999999999',
            'stok' => 'required|integer|min:0|max:100000',
            'foto' => ($baru ? 'required' : 'nullable').'|array|max:5',
            'foto.*' => 'image|mimes:jpg,jpeg,png|max:5120',
            'hapus_foto' => 'nullable|array',
            'utama' => 'nullable|integer',
        ]);

        $hapus = $baru ? collect() : $produk->fotos()->whereIn('id_foto', $data['hapus_foto'] ?? [])->get();
        $unggahan = $request->file('foto', []);
        $total = ($baru ? 0 : $produk->fotos()->count()) - $hapus->count() + count($unggahan);

        if ($total < 1 || $total > 5) {
            throw ValidationException::withMessages(['foto' => 'Produk harus memiliki 1 sampai 5 foto.']);
        }

        DB::transaction(function () use ($produk, $baru, $data, $hapus, $unggahan) {
            $produk->fill(collect($data)->only('nama_produk', 'category_id', 'deskripsi', 'harga', 'stok')->all());

            // Perubahan isi produk (selain stok) harus diverifikasi ulang
            $ajukan = $baru || $produk->isDirty(['nama_produk', 'category_id', 'deskripsi', 'harga'])
                || $unggahan || $hapus->isNotEmpty() || $produk->status_produk === 'Ditolak';

            if ($ajukan) {
                $produk->fill([
                    'status_produk' => 'Pending', 'diajukan_pada' => now(),
                    'verified_by' => null, 'disetujui_pada' => null, 'catatan_admin' => null,
                ]);
            }
            $produk->client_id = auth('klien')->id();
            $produk->save();

            $hapus->each->delete();

            $urutan = (int) $produk->fotos()->max('urutan');
            foreach ($unggahan as $file) {
                $nama = $file->hashName();
                $file->move(public_path('uploads/produk'), $nama);
                $produk->fotos()->create(['file_foto' => "/uploads/produk/$nama", 'urutan' => ++$urutan]);
            }

            // Pastikan tepat satu foto utama, lalu salin ke produk.foto
            $utama = $produk->fotos()->where('id_foto', $data['utama'] ?? 0)->first() ?? $produk->fotos()->first();
            $produk->fotos()->update(['is_utama' => 0]);
            $utama->update(['is_utama' => 1]);

            if ($produk->foto !== $utama->file_foto) {
                if (! $ajukan) {
                    $produk->fill(['status_produk' => 'Pending', 'diajukan_pada' => now(), 'verified_by' => null, 'disetujui_pada' => null]);
                }
                $produk->foto = $utama->file_foto;
                $produk->save();
            }
        });

        return redirect()->route('klien.dashboard')->with('sukses', $produk->status_produk === 'Pending'
            ? 'Produk disimpan dan menunggu verifikasi admin.'
            : 'Produk disimpan.');
    }
}
