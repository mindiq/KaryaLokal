<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Klien extends Authenticatable
{
    protected $table = 'user_client';
    protected $primaryKey = 'id_client';
    protected $guarded = [];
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
