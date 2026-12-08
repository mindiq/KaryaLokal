<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;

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
}
