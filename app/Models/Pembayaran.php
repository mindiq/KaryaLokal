<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';
    protected $guarded = [];

    protected $casts = ['waktu_bayar' => 'datetime', 'waktu_verifikasi' => 'datetime'];

    public function pesanan() { return $this->belongsTo(Pesanan::class, 'order_id'); }
}
