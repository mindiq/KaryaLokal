<?php

return [
    'defaults' => ['guard' => 'pembeli', 'passwords' => null],

    // Tiga jenis akun, masing-masing punya tabel sendiri.
    'guards' => [
        'pembeli' => ['driver' => 'session', 'provider' => 'pembeli'],
        'klien' => ['driver' => 'session', 'provider' => 'klien'],
        'admin' => ['driver' => 'session', 'provider' => 'admin'],
    ],

    'providers' => [
        'pembeli' => ['driver' => 'eloquent', 'model' => App\Models\Pembeli::class],
        'klien' => ['driver' => 'eloquent', 'model' => App\Models\Klien::class],
        'admin' => ['driver' => 'eloquent', 'model' => App\Models\Admin::class],
    ],

    'password_timeout' => 10800,
];
