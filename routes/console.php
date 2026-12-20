<?php

use App\Models\Admin;
use App\Models\Klien;
use App\Models\Pembeli;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

Artisan::command('karyalokal:reset-admin', function () {
    if (! \Illuminate\Support\Facades\Schema::hasTable('admin')) {
        $this->error('Tabel admin belum tersedia.');
        return 1;
    }

    $now = now();
    $akun = DB::table('admin')->where('username', 'admin.karyalokal')->first();

    if ($akun) {
        DB::table('admin')->where('username', 'admin.karyalokal')->update([
            'password' => Hash::make('password123'),
            'nama' => 'Administrator KaryaLokal',
            'updated_at' => $now,
        ]);
    } else {
        DB::table('admin')->insert([
            'username' => 'admin.karyalokal',
            'password' => Hash::make('password123'),
            'nama' => 'Administrator KaryaLokal',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    $this->info('Akun admin.karyalokal berhasil dibuat/diperbarui.');
    return 0;
})->purpose('Buat atau reset akun admin KaryaLokal');
