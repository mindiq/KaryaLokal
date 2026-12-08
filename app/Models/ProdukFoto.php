<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProdukFoto extends Model
{
    protected $table = 'produk_foto';
    protected $primaryKey = 'id_foto';
    protected $guarded = [];
    const UPDATED_AT = null;
}
