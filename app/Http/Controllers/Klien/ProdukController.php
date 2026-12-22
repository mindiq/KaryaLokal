<?php

namespace App\Http\Controllers\Klien;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Keranjang;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProdukController extends Controller
{
    private function dataFoto($file): string
    {
        $isi = file_get_contents($file->getRealPath());
        if (! is_string($isi) || $isi === '') {
            throw ValidationException::withMessages([
                'foto' => 'Satu atau lebih foto tidak dapat dibaca.',
            ]);
        }

        $mime = $file->getMimeType() === 'image/png'
            ? 'image/png'
            : 'image/jpeg';

        return 'data:' . $mime . ';base64,' . base64_encode($isi);
    }

    private function milikSaya(Produk $produk): void
    {
        abort_unless(
            $produk->client_id === auth('klien')->id(),
            403
        );
    }

    private function hapusFileFoto(string $fileFoto): void
    {
        if (str_starts_with($fileFoto, 'data:image/')) {
            return;
        }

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
            'foto.*' => 'image|mimes:jpg,jpeg,png|extensions:jpg,jpeg,png|max:5120',

            'hapus_foto' => 'nullable|array|max:5',
            'hapus_foto.*' => 'integer|distinct',

            'utama' => 'nullable|integer',
        ]);

        if ($baru && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE produk MODIFY foto MEDIUMTEXT NULL');
            DB::statement('ALTER TABLE produk_foto MODIFY file_foto MEDIUMTEXT NOT NULL');
        }

        $unggahan = $request->file('foto', []);
        if ($unggahan instanceof UploadedFile) {
            $unggahan = [$unggahan];
        } elseif (! is_array($unggahan)) {
            $unggahan = [];
        }
        $unggahan = array_values(array_filter(
            $unggahan,
            fn ($file) => $file instanceof UploadedFile
        ));

        $hapusIds = array_values(array_unique(
            $data['hapus_foto'] ?? []
        ));

        $fileBaru = [];
        $fileLama = [];

        try {
            DB::transaction(function () use (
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
                        'status_produk' => 'Aktif',
                        'diajukan_pada' => now(),
                        'disetujui_pada' => now(),
                        'verified_by' => null,
                        'catatan_admin' => null,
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

                // Simpan foto baru.
                foreach ($unggahan as $file) {
                    ++$urutan;
                    DB::table('produk_foto')->insert([
                        'produk_id' => $target->id_produk,
                        'file_foto' => $this->dataFoto($file),
                        'urutan' => $urutan,
                        'is_utama' => 0,
                        'created_at' => now(),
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

        $pesan = $baru
            ? 'Produk berhasil ditambahkan dan langsung tampil di katalog.'
            : 'Produk berhasil diperbarui.';

        return redirect()
            ->route('klien.dashboard')
            ->with('sukses', $pesan);
    }
}
?>