<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keranjang extends Model
{
    protected $table = 'keranjang';
    protected $primaryKey = 'id_keranjang';
    protected $guarded = [];
    const UPDATED_AT = null;

    public function produk() { return $this->belongsTo(Produk::class, 'produk_id')->withTrashed(); }

    public function tersedia(): bool
    {
        $p = $this->produk;

        return $p !== null
            && ! $p->trashed()
            && $p->status_produk === 'Aktif'
            && $p->klien !== null
            && $p->klien->aktif()
            && $p->stok >= $this->jumlah;
    }
}
