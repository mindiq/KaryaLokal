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
        parent::tearDown();
    }

    public function test_homepage_renders_static_hero_without_a_banner_table(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Hadiah kecil. Cerita yang berarti.');
        $response->assertSee('Temukan hadiah');
        $response->assertSee('images/hero-banner.svg');
    }

    public function test_homepage_stays_available_when_catalogue_query_fails(): void
    {
        Schema::drop('produk');

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Hadiah kecil. Cerita yang berarti.');
        $response->assertSee('Sebagian data beranda sementara tidak dapat dimuat.');
    }

    public function test_catalog_displays_empty_state_when_no_products_match(): void
    {
        $response = $this->get('/katalog');

        $response->assertOk();
        $response->assertSee('Tidak ada produk yang cocok. Coba kata kunci atau kategori lain.');
    }
}
