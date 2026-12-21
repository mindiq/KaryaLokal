<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('banner', function (Blueprint $table): void {
            $table->id();
            $table->string('judul');
            $table->text('teks')->nullable();
            $table->string('url_cta')->nullable();
            $table->string('teks_cta')->nullable();
            $table->text('gambar')->nullable();
            $table->string('status')->default('Dipublikasikan');
            $table->timestamps();
        });

        Schema::create('kategori', function (Blueprint $table): void {
            $table->id('id_kategori');
            $table->string('nama_kategori');
            $table->timestamps();
        });

        Schema::create('user_client', function (Blueprint $table): void {
            $table->id('id_client');
            $table->string('nama_pemilik');
            $table->string('nama_toko');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status_akun')->default('Aktif');
            $table->string('no_hp');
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
            $table->text('foto')->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->boolean('unggulan')->default(false);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ulasan', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('pembeli_id');
            $table->unsignedInteger('rating');
            $table->text('komentar')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('ulasan');
        Schema::dropIfExists('produk');
        Schema::dropIfExists('user_client');
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('banner');
        parent::tearDown();
    }

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
