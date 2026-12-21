<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Klien;
use App\Models\Produk;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClientProductAndProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('user_client', function (Blueprint $table): void {
            $table->id('id_client');
            $table->string('nama_pemilik');
            $table->string('nama_toko');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status_akun')->default('Aktif');
            $table->string('no_hp');
            $table->string('logo_toko')->nullable();
            $table->text('deskripsi_usaha')->nullable();
            $table->string('alamat_usaha')->nullable();
            $table->string('kota')->nullable();
            $table->string('provinsi')->nullable();
            $table->unsignedSmallInteger('tahun_berdiri')->nullable();
            $table->string('hari_operasional')->nullable();
            $table->time('jam_buka')->nullable();
            $table->time('jam_tutup')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori', function (Blueprint $table): void {
            $table->id('id_kategori');
            $table->string('nama_kategori');
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id('id_produk');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('category_id');
            $table->string('nama_produk');
            $table->text('deskripsi');
            $table->integer('stok');
            $table->string('status_produk')->default('Aktif');
            $table->decimal('harga', 12, 0);
            $table->string('foto')->nullable();
            $table->timestamp('diajukan_pada')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->string('catatan_admin')->nullable();
            $table->boolean('unggulan')->default(false);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('produk_foto', function (Blueprint $table): void {
            $table->id('id_foto');
            $table->unsignedBigInteger('produk_id');
            $table->string('file_foto');
            $table->integer('urutan')->default(0);
            $table->boolean('is_utama')->default(false);
            $table->timestamps();
        });

        Schema::create('keranjang', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedBigInteger('produk_id');
            $table->integer('jumlah')->default(1);
            $table->boolean('dipilih')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('keranjang');
        Schema::dropIfExists('produk_foto');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('user_client');

        parent::tearDown();
    }

    public function test_new_product_is_active_and_edit_preserves_active_status(): void
    {
        $klien = $this->buatKlien();
        $kategori = Kategori::create(['nama_kategori' => 'Kerajinan']);

        $response = $this->actingAs($klien, 'klien')->post(route('klien.produk.store'), [
            'nama_produk' => 'Tas Rotan',
            'category_id' => $kategori->id_kategori,
            'deskripsi' => 'Tas anyaman rotan buatan lokal.',
            'harga' => 150000,
            'stok' => 5,
            'foto' => [UploadedFile::fake()->image('tas.jpg')],
        ]);

        $response->assertRedirect(route('klien.dashboard'));
        $produk = Produk::where('nama_produk', 'Tas Rotan')->firstOrFail();
        $this->assertSame('Aktif', $produk->status_produk);

        $this->actingAs($klien, 'klien')->put(route('klien.produk.update', $produk), [
            'nama_produk' => 'Tas Rotan Premium',
            'category_id' => $kategori->id_kategori,
            'deskripsi' => 'Tas anyaman rotan buatan lokal.',
            'harga' => 175000,
            'stok' => 4,
            'foto' => [],
        ]);

        $this->assertSame('Aktif', $produk->fresh()->status_produk);
    }

    public function test_store_profile_with_logo_updates_client_columns(): void
    {
        $klien = $this->buatKlien();

        $response = $this->actingAs($klien, 'klien')->put(route('klien.profil.simpan'), [
            'nama_pemilik' => 'Rani Putri',
            'nama_toko' => 'Effio Baru',
            'no_hp' => '081234567890',
            'deskripsi_usaha' => 'Produk kerajinan lokal.',
            'alamat_usaha' => 'Jl. Cempaka',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'tahun_berdiri' => 2022,
            'hari_operasional' => 'Senin-Sabtu',
            'jam_buka' => '09:00',
            'jam_tutup' => '17:00',
            'logo' => UploadedFile::fake()->image('logo.jpeg'),
        ]);

        $response->assertRedirect();
        $klien = $klien->fresh();
        $this->assertSame('Effio Baru', $klien->nama_toko);
        $this->assertNotNull($klien->logo_toko);
    }

    private function buatKlien(): Klien
    {
        return Klien::create([
            'nama_pemilik' => 'Rani Putri',
            'nama_toko' => 'Effio',
            'email' => 'rani@example.test',
            'password' => 'password123',
            'status_akun' => 'Aktif',
            'no_hp' => '081234567890',
        ]);
    }
}
