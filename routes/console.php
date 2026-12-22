<?php

use App\Models\Admin;
use App\Models\Klien;
use App\Models\Pembeli;
use App\Models\Pembayaran;
use App\Models\Produk;
use App\Models\ProdukFoto;
use App\Services\MidtransService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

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

Artisan::command('karyalokal:perbaiki-foto', function () {
    $dibuat = 0;
    $dilewati = 0;

    foreach (Produk::query()->withTrashed()->withCount('fotos')->get() as $produk) {
        if ($produk->fotos_count > 0) {
            continue;
        }

        $foto = trim((string) $produk->foto);
        if ($foto === '') {
            continue;
        }

        $adaFile = str_starts_with($foto, 'data:image/')
            || is_file(public_path(ltrim($foto, '/')));

        if (! $adaFile) {
            $dilewati++;
            continue;
        }

        ProdukFoto::query()->create([
            'produk_id' => $produk->id_produk,
            'file_foto' => $foto,
            'is_utama' => 1,
            'urutan' => 0,
        ]);
        $dibuat++;
    }

    $this->info("Foto utama diperbaiki: $dibuat");
    $this->warn("Produk dilewati karena file tidak ditemukan: $dilewati");
    return 0;
})->purpose('Perbaiki baris foto utama lama yang belum memiliki produk_foto');

$sinkronMidtrans = function (?string $kodePesanan = null): int {
    $midtrans = app(MidtransService::class);
    $query = Pembayaran::query()
        ->where('metode_bayar', 'Midtrans')
        ->where('status_bayar', '!=', 'Terverifikasi')
        ->with('pesanan');

    if ($kodePesanan) {
        $query->whereHas('pesanan', fn ($pesanan) => $pesanan->where('kode_pesanan', $kodePesanan));
    }

    if (! $query->exists()) {
        $this->info($kodePesanan
            ? "Tidak ada pembayaran Midtrans yang perlu disinkronkan untuk {$kodePesanan}."
            : 'Tidak ada pembayaran Midtrans yang perlu disinkronkan.');
        return 0;
    }

    $diperiksa = 0;
    $diperbarui = 0;
    $gagal = 0;
    $query->orderBy('id_pembayaran')->chunkById(100, function ($pembayaran) use (
        $midtrans,
        &$diperiksa,
        &$diperbarui,
        &$gagal
    ): void {
        foreach ($pembayaran as $bayar) {
            $pesanan = $bayar->pesanan;

            if (! $pesanan) {
                $this->warn('Pembayaran '.$bayar->id_pembayaran.' tidak memiliki pesanan.');
                $gagal++;
                continue;
            }

            try {
                $hasil = $midtrans->sinkronkan($pesanan);
                $bayar->refresh();
                $pesanan->refresh();
                $diperiksa++;
                $diperbarui += $hasil['updated'] ? 1 : 0;

                $this->line(
                    $pesanan->kode_pesanan
                    .' | Midtrans: '.($hasil['midtrans_status'] ?? 'belum ada transaksi')
                    .' | Pembayaran: '.$bayar->status_bayar
                    .' | Pesanan: '.$pesanan->status_pesanan
                    .' | Hasil: '.$hasil['outcome']
                );
            } catch (\Throwable $e) {
                Log::error(
                    'Artisan gagal menyinkronkan pembayaran Midtrans',
                    ['kode_pesanan' => $pesanan->kode_pesanan] + $midtrans->exceptionContext($e)
                );
                $this->error(
                    $pesanan->kode_pesanan
                    .' | '.$midtrans->safeExceptionMessage($e)
                );
                $gagal++;
            }
        }
    }, 'id_pembayaran');

    $this->info("Selesai: {$diperiksa} diperiksa, {$diperbarui} diperbarui, {$gagal} gagal.");
    return 0;
};

Artisan::command('karyalokal:sinkron-midtrans {kode_pesanan?}', $sinkronMidtrans)
    ->purpose('Sinkronkan pembayaran Midtrans yang belum terverifikasi');

Artisan::command('karyalokal:perbaiki-midtrans {kode_pesanan?}', $sinkronMidtrans)
    ->purpose('Alias untuk sinkronisasi pembayaran Midtrans');
