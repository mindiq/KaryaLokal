<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Pembeli extends Authenticatable
{
    protected $table = 'pembeli';
    protected $primaryKey = 'id_pembeli';
    protected $guarded = [];
    protected $hidden = ['password'];
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function keranjang() { return $this->hasMany(Keranjang::class, 'pembeli_id'); }
    public function pesanan() { return $this->hasMany(Pesanan::class, 'pembeli_id'); }

    public function fotoUrl(): ?string
    {
        $fotoPembeli = trim((string) ($this->foto_pembeli ?? ''));
        if (preg_match('/^data:image\/(?:jpeg|png);base64,[A-Za-z0-9+\/]+=*$/', $fotoPembeli) === 1) {
            return $fotoPembeli;
        }

        $id = (int) $this->id_pembeli;
        foreach (['jpg', 'png'] as $ext) {
            $path = public_path("uploads/profil/$id.$ext");
            if (is_file($path)) {
                return asset("uploads/profil/$id.$ext").'?v='.filemtime($path);
            }
        }

        return null;
    }

    public function inisial(): string
    {
        $nama = trim((string) $this->nama_pembeli);
        if ($nama === '') {
            return '?';
        }

        $kata = preg_split('/\s+/', $nama);
        $pertama = mb_substr((string) $kata[0], 0, 1);
        $kedua = count($kata) > 1
            ? mb_substr((string) $kata[count($kata) - 1], 0, 1)
            : '';

        return mb_strtoupper($pertama.$kedua);
    }

    public function alamatUtama(): ?array
    {
        $alamatDatabase = [
            'alamat' => trim((string) ($this->alamat ?? '')),
            'kota_kecamatan' => trim((string) ($this->kota_kecamatan ?? '')),
            'kode_pos' => trim((string) ($this->kode_pos ?? '')),
        ];

        if (collect($alamatDatabase)->contains(fn ($value) => $value !== '')) {
            return $alamatDatabase;
        }

        $id = (int) $this->id_pembeli;
        $path = "profil/$id.json";

        if (! Storage::disk('local')->exists($path)) {
            return null;
        }

        try {
            $data = json_decode((string) Storage::disk('local')->get($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($data)) {
            return null;
        }

        return [
            'alamat' => isset($data['alamat']) ? (string) $data['alamat'] : '',
            'kota_kecamatan' => isset($data['kota_kecamatan']) ? (string) $data['kota_kecamatan'] : '',
            'kode_pos' => isset($data['kode_pos']) ? (string) $data['kode_pos'] : '',
        ];
    }

    public function simpanAlamatUtama(array $d): void
    {
        $data = [
            'alamat' => (string) ($d['alamat'] ?? ''),
            'kota_kecamatan' => (string) ($d['kota_kecamatan'] ?? ''),
            'kode_pos' => (string) ($d['kode_pos'] ?? ''),
        ];

        $this->update($data);

        $id = (int) $this->id_pembeli;
        $tersimpan = Storage::disk('local')->put(
            "profil/$id.json",
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        if (! $tersimpan) {
            throw new \RuntimeException('Alamat utama tidak dapat disimpan.');
        }
    }
}
