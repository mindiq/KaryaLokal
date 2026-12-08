<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas_admin';
    protected $primaryKey = 'id_log';
    protected $guarded = [];
    const UPDATED_AT = null;

    protected $casts = ['created_at' => 'datetime'];

    public static function catat(string $aksi, string $entitas, ?int $id, string $keterangan, ?string $catatan = null): void
    {
        static::create([
            'admin_id' => auth('admin')->id(), 'aksi' => $aksi, 'entitas' => $entitas,
            'entitas_id' => $id, 'keterangan' => $keterangan, 'catatan' => $catatan,
        ]);
    }
}
