<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Klien extends Authenticatable
{
    protected $table = 'user_client';
    protected $primaryKey = 'id_client';
    protected $fillable = [
        'nama_pemilik',
        'nama_toko',
        'email',
        'password',
        'status_akun',
        'no_hp',
        'kode_toko',
        'deskripsi_usaha',
        'alamat_usaha',
        'kota',
        'provinsi',
        'logo_toko',
        'tahun_berdiri',
        'hari_operasional',
        'jam_buka',
        'jam_tutup',
        'alasan_nonaktif',
        'diverifikasi_oleh',
        'waktu_verifikasi',
    ];
    protected $hidden = ['password'];
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function produk() { return $this->hasMany(Produk::class, 'client_id'); }

    public function aktif(): bool { return $this->status_akun === 'Aktif'; }

    /** Nomor untuk tautan wa.me (format 62...). */
    public function nomorWa(): string
    {
        return preg_replace('/^0/', '62', preg_replace('/\D/', '', $this->no_hp));
    }
}
