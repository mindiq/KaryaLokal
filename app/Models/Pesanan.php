<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    protected $primaryKey = 'id_pesanan';
    protected $guarded = [];

    protected $casts = ['tgl_pesanan' => 'datetime', 'batas_bayar' => 'datetime', 'waktu_diterima' => 'datetime'];

    public function produk() { return $this->belongsTo(Produk::class, 'product_id')->withTrashed(); }
    public function pembayaran() { return $this->hasOne(Pembayaran::class, 'order_id'); }
    public function ulasan() { return $this->hasOne(Ulasan::class, 'order_id'); }

    /** Format KL-YYMMDD-NNN. Panggil di dalam transaksi. */
    public static function kodeBaru(): string
    {
        $awalan = 'KL-'.now()->format('ymd').'-';
        $terakhir = static::where('kode_pesanan', 'like', $awalan.'%')->lockForUpdate()
            ->pluck('kode_pesanan')->map(fn ($k) => (int) substr($k, strlen($awalan)))->max();

        return $awalan.str_pad((string) ($terakhir + 1), 3, '0', STR_PAD_LEFT);
    }
}
