<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Klien;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminKlienDeleteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admin', function (Blueprint $table): void {
            $table->id('id_admin');
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('nama', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('user_client', function (Blueprint $table): void {
            $table->id('id_client');
            $table->string('nama_pemilik', 120);
            $table->string('nama_toko', 120);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('no_hp', 20)->nullable();
            $table->text('deskripsi_usaha')->nullable();
            $table->string('status_akun', 40)->default('Aktif');
            $table->text('alasan_nonaktif')->nullable();
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id('id_produk');
            $table->unsignedBigInteger('client_id');
            $table->string('nama_produk', 150);
            $table->string('status_produk', 40)->default('Aktif');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('produk_foto', function (Blueprint $table): void {
            $table->id('id_foto');
            $table->unsignedBigInteger('produk_id');
            $table->text('file_foto');
        });

        Schema::create('keranjang', function (Blueprint $table): void {
            $table->id('id_keranjang');
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedBigInteger('produk_id');
            $table->integer('jumlah')->default(1);
        });

        Schema::create('pesanan', function (Blueprint $table): void {
            $table->id('id_pesanan');
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('jumlah')->default(1);
        });

        Schema::create('pembayaran', function (Blueprint $table): void {
            $table->id('id_pembayaran');
            $table->unsignedBigInteger('order_id');
            $table->string('status_bayar', 50)->default('Belum Dibayar');
        });

        Schema::create('ulasan', function (Blueprint $table): void {
            $table->id('id_ulasan');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('pembeli_id');
            $table->integer('rating')->default(5);
            $table->text('komentar')->nullable();
        });

        Schema::create('log_aktivitas_admin', function (Blueprint $table): void {
            $table->id('id_log');
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('aksi', 100);
            $table->string('entitas', 100)->nullable();
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'log_aktivitas_admin',
            'ulasan',
            'pembayaran',
            'pesanan',
            'keranjang',
            'produk_foto',
            'produk',
            'user_client',
            'admin',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_guest_cannot_delete_klien(): void
    {
        $klien = Klien::create([
            'nama_pemilik' => 'Pemilik Uji',
            'nama_toko' => 'Toko Lain',
            'email' => 'lain@example.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'status_akun' => 'Aktif',
        ]);

        $this->delete(route('admin.klien.hapus', $klien))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('user_client', ['id_client' => $klien->id_client]);
    }

    public function test_admin_can_delete_klien_and_related_records_without_affecting_other_clients(): void
    {
        $admin = Admin::create([
            'username' => 'admin.karyalokal',
            'password' => Hash::make('password123'),
            'nama' => 'Admin',
        ]);

        $keep = Klien::create([
            'nama_pemilik' => 'Indah Kusuma',
            'nama_toko' => 'floristby.ayye',
            'email' => 'florist@example.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567891',
            'status_akun' => 'Aktif',
        ]);

        $target = Klien::create([
            'nama_pemilik' => 'Rani Putri',
            'nama_toko' => 'Effio',
            'email' => 'effio@example.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567892',
            'status_akun' => 'Aktif',
        ]);

        $keepProdukId = DB::table('produk')->insertGetId([
            'client_id' => $keep->id_client,
            'nama_produk' => 'Bucket Bunga Mawar',
        ]);
        $targetProdukId = DB::table('produk')->insertGetId([
            'client_id' => $target->id_client,
            'nama_produk' => 'Buket Senja',
        ]);
        $softDeletedProdukId = DB::table('produk')->insertGetId([
            'client_id' => $target->id_client,
            'nama_produk' => 'Buket Lama',
            'deleted_at' => now(),
        ]);

        DB::table('produk_foto')->insert([
            ['produk_id' => $keepProdukId, 'file_foto' => 'keep.jpg'],
            ['produk_id' => $targetProdukId, 'file_foto' => 'target.jpg'],
        ]);
        DB::table('keranjang')->insert([
            ['pembeli_id' => 1, 'produk_id' => $keepProdukId, 'jumlah' => 1],
            ['pembeli_id' => 1, 'produk_id' => $targetProdukId, 'jumlah' => 2],
        ]);
        $keepOrderId = DB::table('pesanan')->insertGetId(['pembeli_id' => 1, 'product_id' => $keepProdukId, 'jumlah' => 1]);
        $targetOrderId = DB::table('pesanan')->insertGetId(['pembeli_id' => 1, 'product_id' => $targetProdukId, 'jumlah' => 1]);

        DB::table('pembayaran')->insert([
            ['order_id' => $keepOrderId, 'status_bayar' => 'Terverifikasi'],
            ['order_id' => $targetOrderId, 'status_bayar' => 'Terverifikasi'],
        ]);
        DB::table('ulasan')->insert([
            ['order_id' => $keepOrderId, 'product_id' => $keepProdukId, 'pembeli_id' => 1, 'rating' => 5, 'komentar' => 'Bagus sekali!'],
            ['order_id' => $targetOrderId, 'product_id' => $targetProdukId, 'pembeli_id' => 1, 'rating' => 4, 'komentar' => 'Cukup bagus!'],
        ]);

        $response = $this
            ->actingAs($admin, 'admin')
            ->from(route('admin.klien'))
            ->delete(route('admin.klien.hapus', $target));

        $response->assertRedirect(route('admin.klien'));
        $response->assertSessionHas('sukses');

        $this->assertDatabaseMissing('user_client', ['id_client' => $target->id_client]);
        $this->assertDatabaseMissing('produk', ['id_produk' => $targetProdukId]);
        $this->assertDatabaseMissing('produk', ['id_produk' => $softDeletedProdukId]);
        $this->assertDatabaseMissing('produk_foto', ['produk_id' => $targetProdukId]);
        $this->assertDatabaseMissing('keranjang', ['produk_id' => $targetProdukId]);
        $this->assertDatabaseMissing('pesanan', ['id_pesanan' => $targetOrderId]);
        $this->assertDatabaseMissing('pembayaran', ['order_id' => $targetOrderId]);
        $this->assertDatabaseMissing('ulasan', ['order_id' => $targetOrderId]);

        $this->assertDatabaseHas('user_client', ['id_client' => $keep->id_client]);
        $this->assertDatabaseHas('produk', ['id_produk' => $keepProdukId]);
        $this->assertDatabaseHas('produk_foto', ['produk_id' => $keepProdukId]);
        $this->assertDatabaseHas('keranjang', ['produk_id' => $keepProdukId]);
        $this->assertDatabaseHas('pesanan', ['id_pesanan' => $keepOrderId]);
        $this->assertDatabaseHas('pembayaran', ['order_id' => $keepOrderId]);
        $this->assertDatabaseHas('ulasan', ['order_id' => $keepOrderId]);

        $this->assertDatabaseHas('log_aktivitas_admin', [
            'admin_id' => $admin->id_admin,
            'aksi' => 'klien.hapus',
            'entitas' => 'user_client',
            'entitas_id' => $target->id_client,
        ]);
    }

    public function test_admin_klien_view_renders_delete_button_and_confirmation(): void
    {
        $klien = new Klien([
            'nama_pemilik' => 'Rani Putri',
            'nama_toko' => 'Effio',
            'email' => 'effio@example.com',
            'no_hp' => '081234567892',
            'status_akun' => 'Aktif',
        ]);
        $klien->id_client = 1;

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(collect([$klien]), 1, 20);
        $this->withViewErrors([]);
        $view = $this->view('admin.klien', ['klien' => $paginator]);

        $view->assertSee('action="'.route('admin.klien.hapus', $klien).'"', false);
        $view->assertSee('<input type="hidden" name="_method" value="delete">', false);
        $view->assertSee('class="tombol bahaya">Hapus</button>', false);
    }
}
