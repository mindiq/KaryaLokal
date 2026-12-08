<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Admin extends Authenticatable
{
    protected $table = 'admin';
    protected $primaryKey = 'id_admin';
    protected $guarded = [];
    protected $hidden = ['password'];
    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
