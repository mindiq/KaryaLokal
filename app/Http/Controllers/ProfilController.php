<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfilController extends Controller
{
    private function pastikanKolomAlamat(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasColumn('pembeli', 'alamat')) {
            DB::statement('ALTER TABLE pembeli ADD COLUMN alamat VARCHAR(300) NULL');
        }
        if (! Schema::hasColumn('pembeli', 'kota_kecamatan')) {
            DB::statement('ALTER TABLE pembeli ADD COLUMN kota_kecamatan VARCHAR(120) NULL');
        }
        if (! Schema::hasColumn('pembeli', 'kode_pos')) {
            DB::statement('ALTER TABLE pembeli ADD COLUMN kode_pos VARCHAR(5) NULL');
        }
    }

    public function edit()
    {
        $pembeli = auth('pembeli')->user();

        return view('pembeli.profil', [
            'pembeli' => $pembeli,
            'alamatUtama' => $pembeli->alamatUtama(),
        ]);
    }

    public function update(Request $request)
    {
        $this->pastikanKolomAlamat();

        $data = $request->validate([
            'nama_pembeli' => 'required|string|max:120',
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('pembeli', 'email')->ignore($request->user('pembeli')->id_pembeli, 'id_pembeli'),
            ],
            'no_hp' => 'required|string|max:20',
            'alamat' => 'nullable|required_with:kota_kecamatan,kode_pos|string|max:300',
            'kota_kecamatan' => 'nullable|required_with:alamat,kode_pos|string|max:120',
            'kode_pos' => 'nullable|required_with:alamat,kota_kecamatan|digits:5',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'hapus_foto' => 'nullable|boolean',
        ], [], [
            'nama_pembeli' => 'nama pembeli',
            'email' => 'email',
            'no_hp' => 'nomor HP',
            'alamat' => 'alamat',
            'kota_kecamatan' => 'kota/kecamatan',
            'kode_pos' => 'kode pos',
            'foto' => 'foto',
            'hapus_foto' => 'hapus foto',
        ]);

        $pembeli = auth('pembeli')->user();
        try {
            $pembeli->update([
                'nama_pembeli' => $data['nama_pembeli'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp'],
            ]);
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'nama_pembeli' => 'Profil tidak dapat disimpan. Silakan coba kembali.',
            ]);
        }

        $alamatDiisi = collect([
            trim((string) ($data['alamat'] ?? '')),
            trim((string) ($data['kota_kecamatan'] ?? '')),
            trim((string) ($data['kode_pos'] ?? '')),
        ]);

        if ($alamatDiisi->every(fn ($value) => $value === '')) {
            try {
                $pembeli->update([
                    'alamat' => null,
                    'kota_kecamatan' => null,
                    'kode_pos' => null,
                ]);
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'alamat' => 'Alamat utama tidak dapat dihapus. Silakan coba kembali.',
                ]);
            }
        } else {
            try {
                $pembeli->simpanAlamatUtama([
                    'alamat' => trim((string) ($data['alamat'] ?? '')),
                    'kota_kecamatan' => trim((string) ($data['kota_kecamatan'] ?? '')),
                    'kode_pos' => trim((string) ($data['kode_pos'] ?? '')),
                ]);
            } catch (\Throwable) {
                throw ValidationException::withMessages([
                    'alamat' => 'Alamat utama tidak dapat disimpan. Silakan coba kembali.',
                ]);
            }
        }

        if ($request->boolean('hapus_foto') || $request->hasFile('foto')) {
            $fotoProfil = null;

            if (! $request->boolean('hapus_foto') && $request->hasFile('foto')) {
                try {
                    $foto = $request->file('foto');
                    $isiFoto = file_get_contents($foto->getRealPath());
                    if (! is_string($isiFoto) || $isiFoto === '') {
                        throw new \RuntimeException('Isi foto profil tidak dapat dibaca.');
                    }
                    $mime = $foto->getMimeType() === 'image/png' ? 'image/png' : 'image/jpeg';
                    $fotoProfil = 'data:' . $mime . ';base64,' . base64_encode($isiFoto);
                } catch (\Throwable) {
                    throw ValidationException::withMessages([
                        'foto' => 'Foto profil tidak dapat diproses. Gunakan JPG atau PNG berukuran maksimal 2 MB.',
                    ]);
                }
            }

            try {
                $pembeli->update(['foto_pembeli' => $fotoProfil]);
            } catch (QueryException $exception) {
                try {
                    if (DB::getDriverName() === 'mysql' && ! Schema::hasColumn('pembeli', 'foto_pembeli')) {
                        DB::statement('ALTER TABLE pembeli ADD COLUMN foto_pembeli MEDIUMTEXT NULL');
                    }

                    $pembeli->update(['foto_pembeli' => $fotoProfil]);
                } catch (\Throwable) {
                    throw ValidationException::withMessages([
                        'foto' => 'Foto profil tidak dapat disimpan.',
                    ]);
                }
            }

            $id = (int) $pembeli->id_pembeli;
            $direktori = public_path('uploads/profil');
            foreach (['jpg', 'png'] as $ext) {
                $fileLama = $direktori.DIRECTORY_SEPARATOR.$id.'.'.$ext;
                if (is_file($fileLama)) {
                    @unlink($fileLama);
                }
            }
        }

        return back()->with('sukses', 'Profil pembeli berhasil diperbarui.');
    }
}
