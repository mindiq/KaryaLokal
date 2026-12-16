<?php

namespace App\Http\Controllers\Klien;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProdukController extends Controller
{
    private function milikSaya(Produk $produk): void
    {
        abort_unless(
            $produk->client_id === auth('klien')->id(),
            403
        );
    }

    private function hapusFileFoto(string $fileFoto): void
    {
        $namaFile = basename($fileFoto);
        $path = public_path('uploads/produk/' . $namaFile);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function create()
    {
        return view('klien.form', [
            'produk' => new Produk,
            'kategori' => Kategori::all()
        ]);
    }

    public function edit(Produk $produk)
    {
        $this->milikSaya($produk);

        return view('klien.form', [
            'produk' => $produk->load('fotos'),
            'kategori' => Kategori::all()
        ]);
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

        $produk->delete();

        return redirect()
            ->route('klien.dashboard')
            ->with('sukses', 'Produk dihapus.');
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

            'foto' => ($baru ? 'required' : 'nullable') . '|array|max:5',
            'foto.*' => 'image|mimes:jpg,jpeg,png|max:5120',

            'hapus_foto' => 'nullable|array|max:5',
            'hapus_foto.*' => 'integer|distinct',

            'utama' => 'nullable|integer',
        ]);

        $unggahan = $request->file('foto', []);
        $unggahan = is_array($unggahan) ? $unggahan : [];

        $hapusIds = array_values(array_unique(
            $data['hapus_foto'] ?? []
        ));

        $fileBaru = [];
        $fileLama = [];

        try {
            $hasil = DB::transaction(function () use (
                $produk,
                $baru,
                $data,
                $unggahan,
                $hapusIds,
                &$fileBaru,
                &$fileLama
            ) {
                if ($baru) {
                    $target = new Produk;
                } else {
                    $target = Produk::whereKey($produk->id_produk)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $this->milikSaya($target);
                }

                $statusSebelumnya = $baru
                    ? null
                    : $target->status_produk;

                // Ambil foto yang benar-benar dimiliki produk.
                $hapus = $target->fotos()
                    ->whereIn('id_foto', $hapusIds)
                    ->lockForUpdate()
                    ->get();

                if ($hapus->count() !== count($hapusIds)) {
                    throw ValidationException::withMessages([
                        'hapus_foto' => 'Terdapat foto yang tidak valid.'
                    ]);
                }

                $jumlahFotoSaatIni = $target->fotos()->count();

                $totalFoto = $jumlahFotoSaatIni
                    - $hapus->count()
                    + count($unggahan);

                if ($totalFoto < 1 || $totalFoto > 5) {
                    throw ValidationException::withMessages([
                        'foto' => 'Produk harus memiliki 1 sampai 5 foto.'
                    ]);
                }

                // Simpan informasi produk.
                $target->fill(
                    collect($data)
                        ->only(
                            'nama_produk',
                            'category_id',
                            'deskripsi',
                            'harga',
                            'stok'
                        )
                        ->all()
                );

                if ($baru) {
                    $target->fill([
                        'status_produk' => 'Pending',
                        'diajukan_pada' => now(),
                        'disetujui_pada' => null,
                        'verified_by' => null,
                    ]);
                } elseif ($statusSebelumnya === 'Ditolak') {
                    // Produk yang ditolak diajukan ulang.
                    $target->fill([
                        'status_produk' => 'Pending',
                        'diajukan_pada' => now(),
                        'disetujui_pada' => null,
                        'verified_by' => null,
                    ]);
                }

                $target->client_id = auth('klien')->id();
                $target->save();

                // Hapus data foto yang dipilih.
                foreach ($hapus as $foto) {
                    $fileLama[] = $foto->file_foto;
                    $foto->delete();
                }

                // Tentukan urutan foto berikutnya.
                $urutan = (int) $target->fotos()->max('urutan');

                $direktori = public_path('uploads/produk');

                if (!is_dir($direktori)) {
                    if (!mkdir($direktori, 0755, true) && !is_dir($direktori)) {
                        throw new \RuntimeException(
                            'Folder penyimpanan foto tidak dapat dibuat.'
                        );
                    }
                }

                // Simpan foto baru.
                foreach ($unggahan as $file) {
                    $nama = $file->hashName();

                    $file->move($direktori, $nama);

                    $fileBaru[] = $direktori . DIRECTORY_SEPARATOR . $nama;

                    $target->fotos()->create([
                        'file_foto' => "/uploads/produk/$nama",
                        'urutan' => ++$urutan,
                        'is_utama' => 0,
                    ]);
                }

                // Pilih foto utama.
                $utama = $target->fotos()
                    ->where('id_foto', $data['utama'] ?? 0)
                    ->first();

                if (!$utama) {
                    $utama = $target->fotos()
                        ->orderByDesc('is_utama')
                        ->orderBy('urutan')
                        ->first();
                }

                if (!$utama) {
                    throw ValidationException::withMessages([
                        'foto' => 'Produk harus memiliki minimal satu foto.'
                    ]);
                }

                // Nonaktifkan foto utama sebelumnya.
                $target->fotos()->update([
                    'is_utama' => 0
                ]);

                // Tetapkan satu foto utama.
                $utama->update([
                    'is_utama' => 1
                ]);

                // Sinkronkan foto utama dengan kolom produk.foto.
                if ($target->foto !== $utama->file_foto) {
                    $target->foto = $utama->file_foto;
                    $target->save();
                }

                return $statusSebelumnya;
            });

        } catch (Throwable $e) {
            // Bersihkan file baru jika transaksi gagal.
            foreach ($fileBaru as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }

            throw $e;
        }

        // Hapus file lama setelah transaksi berhasil.
        foreach ($fileLama as $fileFoto) {
            $this->hapusFileFoto($fileFoto);
        }

        if ($baru) {
            $pesan = 'Produk berhasil diajukan dan menunggu persetujuan admin.';
        } elseif ($hasil === 'Ditolak') {
            $pesan = 'Produk berhasil diajukan ulang dan menunggu persetujuan admin.';
        } else {
            $pesan = 'Produk berhasil diperbarui.';
        }

        return redirect()
            ->route('klien.dashboard')
            ->with('sukses', $pesan);
    }
}
?>