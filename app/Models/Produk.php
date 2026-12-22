<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    use SoftDeletes;

    protected $table = 'produk';
    protected $primaryKey = 'id_produk';
    protected $guarded = [];

    protected $casts = ['diajukan_pada' => 'datetime', 'disetujui_pada' => 'datetime', 'unggulan' => 'boolean'];

    public function klien() { return $this->belongsTo(Klien::class, 'client_id'); }
    public function kategori() { return $this->belongsTo(Kategori::class, 'category_id'); }
    public function fotos() { return $this->hasMany(ProdukFoto::class, 'produk_id')->orderByDesc('is_utama')->orderBy('urutan'); }
    public function ulasan() { return $this->hasMany(Ulasan::class, 'product_id')->latest(); }

    public function galeriFotos()
    {
        $fotoUtama = trim((string) $this->foto);
        $fotoRelasi = $this->fotos
            ->pluck('file_foto')
            ->filter(fn ($foto) => is_string($foto) && trim($foto) !== '');

        return collect([$fotoUtama])
            ->concat($fotoRelasi)
            ->filter(fn ($foto) => is_string($foto) && trim($foto) !== '')
            ->unique()
            ->values();
    }

    /** Produk yang boleh tampil di katalog publik (sama dengan view v_katalog). */
    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('status_produk', 'Aktif')
            ->whereHas('klien', fn ($k) => $k->where('status_akun', 'Aktif'));
    }
}
