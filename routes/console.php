<?php

use App\Models\Admin;
use App\Models\Klien;
use App\Models\Pembeli;
use Illuminate\Support\Facades\Artisan;

// Data contoh di SQL memakai hash placeholder. Perintah ini menggantinya.
Artisan::command('karyalokal:set-password {password=password123}', function (string $password) {
    $jumlah = 0;
    foreach ([Admin::class, Klien::class, Pembeli::class] as $model) {
        foreach ($model::where('password', 'like', '%PLACEHOLDER%')->get() as $akun) {
            $akun->update(['password' => $password]);
            $jumlah++;
        }
    }
    $this->info("$jumlah akun contoh sekarang memakai password: $password");
})->purpose('Isi password akun contoh');
