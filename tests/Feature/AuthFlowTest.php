<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Klien;
use App\Models\Pembeli;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthFlowTest extends TestCase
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

        Schema::create('pembeli', function (Blueprint $table): void {
            $table->id('id_pembeli');
            $table->string('nama_pembeli', 120);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('no_hp', 20)->nullable();
            $table->string('foto_profil')->nullable();
            $table->timestamps();
        });

        Schema::create('user_client', function (Blueprint $table): void {
            $table->id('id_client');
            $table->string('nama_pemilik', 120);
            $table->string('nama_toko', 120);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('no_hp', 20)->nullable();
            $table->string('status_akun', 40)->default('Menunggu Verifikasi');
            $table->timestamps();
        });

        Schema::create('kategori', function (Blueprint $table): void {
            $table->id('id_kategori');
            $table->string('nama_kategori', 100);
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id('id_produk');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('nama_produk', 150);
            $table->text('deskripsi')->nullable();
            $table->integer('harga')->default(0);
            $table->integer('stok')->default(0);
            $table->string('status_produk', 40)->default('Aktif');
            $table->boolean('unggulan')->default(false);
            $table->timestamp('disetujui_pada')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('keranjang', function (Blueprint $table): void {
            $table->id('id_keranjang');
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedBigInteger('produk_id');
            $table->integer('jumlah')->default(1);
            $table->boolean('dipilih')->default(true);
            $table->timestamps();
        });

        Schema::create('pesanan', function (Blueprint $table): void {
            $table->id('id_pesanan');
            $table->string('kode_pesanan', 50)->nullable();
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedBigInteger('product_id');
            $table->string('nama_produk', 150)->nullable();
            $table->integer('jumlah')->default(1);
            $table->integer('total_harga')->default(0);
            $table->string('status_pesanan', 50)->default('Menunggu Pembayaran');
            $table->timestamp('tgl_pesanan')->nullable();
            $table->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $table): void {
            $table->id('id_pembayaran');
            $table->unsignedBigInteger('order_id');
            $table->string('status_bayar', 50)->default('Belum Dibayar');
            $table->timestamps();
        });

        Schema::create('log_aktivitas_admin', function (Blueprint $table): void {
            $table->id('id_log');
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->string('aksi', 100);
            $table->string('entitas', 100)->nullable();
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->string('ringkasan', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('log_aktivitas_admin');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('pesanan');
        Schema::dropIfExists('keranjang');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('user_client');
        Schema::dropIfExists('pembeli');
        Schema::dropIfExists('admin');

        parent::tearDown();
    }

    public function test_routes_web_php_emits_no_output_when_loaded(): void
    {
        $code = 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();';
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, '-d', 'output_buffering=0', '-r', $code],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            base_path(),
        );

        $this->assertIsResource($process);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        $this->assertSame(0, $exitCode, "Bootstrap failed: {$stderr}");
        $this->assertSame('', $stdout, 'Bootstrap must not emit any premature output before HTTP headers.');
    }

    public function test_login_and_register_forms_have_explicit_action_and_submit_button(): void
    {
        $cases = [
            '/login' => '/login',
            '/klien/login' => '/klien/login',
            '/admin/login' => '/admin/login',
            '/daftar' => '/daftar',
            '/klien/daftar' => '/klien/daftar',
        ];

        foreach ($cases as $url => $expectedAction) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('action="'.$expectedAction.'"', false);
            $response->assertSee('<button type="submit" class="tombol">', false);
        }
    }

    public function test_pembeli_login_updates_navbar_and_logout_restores_guest_links(): void
    {
        Pembeli::create([
            'nama_pembeli' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
        ]);

        $login = $this->post('/login', [
            'email' => 'budi@example.com',
            'password' => 'password123',
        ]);

        $login->assertRedirect(route('beranda'));
        $this->assertAuthenticated('pembeli');

        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Profil saya');
        $home->assertDontSee('>Masuk<', false);

        $logout = $this->post('/logout');
        $logout->assertRedirect(route('beranda'));
        $this->assertGuest('pembeli');

        $guestHome = $this->get('/');
        $guestHome->assertOk();
        $guestHome->assertSee('>Masuk<', false);
        $guestHome->assertSee('>Daftar<', false);
    }

    public function test_klien_login_and_dashboard_ignore_pembeli_intended_url(): void
    {
        Klien::create([
            'nama_pemilik' => 'Siti Aminah',
            'nama_toko' => 'Toko Siti',
            'email' => 'siti@example.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567891',
            'status_akun' => 'Aktif',
        ]);

        $login = $this
            ->withSession(['url.intended' => url('/keranjang')])
            ->post('/klien/login', [
                'email' => 'siti@example.com',
                'password' => 'password123',
            ]);

        $login->assertRedirect(route('klien.dashboard'));
        $this->assertAuthenticated('klien');

        $this->get('/klien')->assertOk();
    }

    public function test_admin_login_and_dashboard_ignore_other_guard_intended_url(): void
    {
        Admin::create([
            'username' => 'admin.karyalokal',
            'password' => Hash::make('password123'),
            'nama' => 'Admin Uji',
        ]);

        $login = $this
            ->withSession(['url.intended' => url('/klien/profil')])
            ->post('/admin/login', [
                'username' => 'admin.karyalokal',
                'password' => 'password123',
            ]);

        $login->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');

        $this->get('/admin')->assertOk();
    }

    public function test_pembeli_and_klien_can_register_and_stay_authenticated(): void
    {
        $pembeliRes = $this->post('/daftar', [
            'nama_pembeli' => 'Pembeli Baru',
            'email' => 'pembeli.baru@example.com',
            'no_hp' => '081234567892',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $pembeliRes->assertRedirect(route('beranda'));
        $this->assertAuthenticated('pembeli');
        $this->get('/')->assertSee('Profil saya');

        $this->post('/logout')->assertRedirect(route('beranda'));

        $klienRes = $this->post('/klien/daftar', [
            'nama_pemilik' => 'Pemilik Baru',
            'nama_toko' => 'Toko Baru',
            'email' => 'toko.baru@example.com',
            'no_hp' => '081234567893',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $klienRes->assertRedirect(route('klien.dashboard'));
        $this->assertAuthenticated('klien');
        $this->get('/klien')->assertOk();
    }
}
