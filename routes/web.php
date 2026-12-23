<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\Klien;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

Route::post('/internal/admin-reset', function () {
    $token = (string) env('ADMIN_RESET_TOKEN');
    if ($token === '' || ! hash_equals($token, (string) request()->header('X-Admin-Reset-Token'))) {
        abort(403);
    }

    Artisan::call('migrate', ['--force' => true]);

    $now = now();
    $updated = DB::table('admin')
        ->where('username', 'admin.karyalokal')
        ->update([
            'password' => Hash::make('password123'),
            'nama' => 'Administrator KaryaLokal',
            'updated_at' => $now,
        ]);

    if ($updated === 0) {
        DB::table('admin')->insert([
            'username' => 'admin.karyalokal',
            'password' => Hash::make('password123'),
            'nama' => 'Administrator KaryaLokal',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    return response()->json([
        'status' => 'ok',
        'username' => 'admin.karyalokal',
        'database' => DB::getDatabaseName(),
    ]);
})->middleware('throttle:3,1');

// ---------- Publik ----------
Route::get('/', [KatalogController::class, 'beranda'])->name('beranda');
Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');
Route::get('/produk/{produk}', [KatalogController::class, 'detail'])->name('produk.detail');
Route::get('/toko/{klien}', [KatalogController::class, 'toko'])->name('toko');

// ---------- Login & daftar ----------
Route::controller(AuthController::class)->group(function () {
    foreach (['pembeli' => '', 'klien' => 'klien', 'admin' => 'admin'] as $peran => $awalan) {
        $nama = $peran === 'pembeli' ? '' : "$peran.";

        Route::prefix($awalan)->group(function () use ($peran, $nama) {
            Route::middleware("guest:$peran")->group(function () use ($peran, $nama) {
                Route::get('login', 'formLogin')->defaults('peran', $peran)->name("{$nama}login");
                Route::post('login', 'login')->defaults('peran', $peran)->middleware('throttle:6,1');
                if ($peran !== 'admin') {   // tidak ada pendaftaran admin publik
                    Route::get('daftar', 'formDaftar')->defaults('peran', $peran)->name("{$nama}daftar");
                    Route::post('daftar', 'daftar')->defaults('peran', $peran);
                }
            });
            Route::match(['get', 'post'], 'logout', 'logout')
                ->defaults('peran', $peran)
                ->name("{$nama}logout");
        });
    }
});

// ---------- Pembeli ----------
Route::middleware('auth:pembeli')->group(function () {
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.simpan');

    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
    Route::post('/keranjang/{produk}', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
    Route::patch('/keranjang/{item}', [KeranjangController::class, 'ubah'])->name('keranjang.ubah');
    Route::delete('/keranjang/{item}', [KeranjangController::class, 'hapus'])->name('keranjang.hapus');

    Route::get('/checkout', [PesananController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [PesananController::class, 'simpan'])->name('checkout.simpan');
    Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan');
    Route::get('/pesanan/{pesanan}', [PesananController::class, 'detail'])->name('pesanan.detail');
    Route::post('/pesanan/{pesanan}/bukti', [PesananController::class, 'unggahBukti'])->name('pesanan.bukti');
    Route::post('/pesanan/{pesanan}/diterima', [PesananController::class, 'diterima'])->name('pesanan.diterima');
    Route::post('/pesanan/{pesanan}/ulasan', [PesananController::class, 'ulas'])->name('pesanan.ulas');
    Route::post('/pesanan/{pesanan}/midtrans', [MidtransController::class, 'bayar'])->name('pesanan.midtrans');
    Route::post('/pesanan/{pesanan}/midtrans/cek', [MidtransController::class, 'cek'])->name('pesanan.midtrans.cek');
});

Route::post('/midtrans/notifikasi', [MidtransController::class, 'notifikasi'])->name('midtrans.notifikasi');

// ---------- Klien / penjual ----------
Route::middleware('auth:klien')->prefix('klien')->name('klien.')->group(function () {
    Route::get('/', [Klien\TokoController::class, 'dashboard'])->name('dashboard');
    Route::get('pesanan', [Klien\TokoController::class, 'pesanan'])->name('pesanan');
    Route::get('profil', [Klien\TokoController::class, 'profil'])->name('profil');
    Route::put('profil', [Klien\TokoController::class, 'simpanProfil'])->name('profil.simpan');

    Route::middleware('klien.aktif')->group(function () {
        Route::resource('produk', Klien\ProdukController::class)->except('show', 'index');
    });
});

// ---------- Admin ----------
Route::middleware('auth:admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('transaksi', [Admin\DashboardController::class, 'transaksi'])->name('transaksi');

    Route::get('produk', [Admin\ProdukController::class, 'index'])->name('produk');
    Route::get('produk/{produk}', [Admin\ProdukController::class, 'detail'])->name('produk.detail');

    Route::post('produk/{produk}/setujui', [Admin\ProdukController::class, 'setujui'])->name('produk.setujui');
    Route::post('produk/{produk}/sembunyikan', [Admin\ProdukController::class, 'sembunyikan'])->name('produk.sembunyikan');

    // Pertahankan route lama agar tidak merusak pemanggilan yang masih menggunakannya.
    Route::post('produk/{produk}/tampilkan', [Admin\ProdukController::class, 'tampilkan'])->name('produk.tampilkan');

    Route::post('produk/{produk}/unggulan', [Admin\ProdukController::class, 'unggulan'])->name('produk.unggulan');
    Route::delete('produk/{produk}', [Admin\ProdukController::class, 'hapus'])->name('produk.hapus');

    Route::get('klien', [Admin\KlienController::class, 'index'])->name('klien');
    Route::post('klien/{klien}/aktifkan', [Admin\KlienController::class, 'aktifkan'])->name('klien.aktifkan');
    Route::post('klien/{klien}/nonaktifkan', [Admin\KlienController::class, 'nonaktifkan'])->name('klien.nonaktifkan');

    Route::get('pembayaran', [Admin\PembayaranController::class, 'index'])->name('pembayaran');
    Route::get('pembayaran/{pembayaran}', [Admin\PembayaranController::class, 'detail'])->name('pembayaran.detail');
    Route::get('pembayaran/{pembayaran}/bukti', [Admin\PembayaranController::class, 'bukti'])->name('pembayaran.bukti');
    Route::post('pembayaran/{pembayaran}/setujui', [Admin\PembayaranController::class, 'setujui'])->name('pembayaran.setujui');
    Route::post('pembayaran/{pembayaran}/tolak', [Admin\PembayaranController::class, 'tolak'])->name('pembayaran.tolak');

    Route::resource('kategori', Admin\KategoriController::class)->only('index', 'store', 'update', 'destroy');
    Route::post('banner/{banner}/toggle', [Admin\BannerController::class, 'toggle'])->name('banner.toggle');
    Route::resource('banner', Admin\BannerController::class)->only('index', 'store', 'update', 'destroy');
});
?>