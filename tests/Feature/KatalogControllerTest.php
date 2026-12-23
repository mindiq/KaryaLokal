<?php

namespace Tests\Feature;

use App\Models\Banner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KatalogControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('banner', function (Blueprint $table): void {
            $table->id('id_banner');
            $table->string('judul', 160);
            $table->string('subjudul', 300);
            $table->string('teks_tombol', 60);
            $table->string('tautan_tombol', 500);
            $table->string('gambar', 500);
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(false);
            $table->dateTime('tanggal_mulai')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori', function (Blueprint $table): void {
            $table->id('id_kategori');
            $table->string('nama_kategori');
            $table->timestamps();
        });

        Schema::create('user_client', function (Blueprint $table): void {
            $table->id('id_client');
            $table->string('status_akun')->default('Aktif');
            $table->timestamps();
        });

        Schema::create('produk', function (Blueprint $table): void {
            $table->id('id_produk');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('category_id');
            $table->string('status_produk')->default('Aktif');
            $table->boolean('unggulan')->default(false);
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ulasan', function (Blueprint $table): void {
            $table->id('id_ulasan');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('rating');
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

    public function test_homepage_renders_active_banners_in_order_and_skips_out_of_schedule_banners(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 23)->setTime(12, 0));
        $this->buatBanner([
            'judul' => 'Banner urutan satu',
            'urutan' => 1,
        ]);
        $this->buatBanner([
            'judul' => 'Banner urutan dua',
            'urutan' => 2,
            'tanggal_mulai' => '2026-12-23 12:00:00',
            'tanggal_selesai' => '2026-12-23 12:00:00',
        ]);
        $this->buatBanner([
            'judul' => 'Banner disembunyikan',
            'aktif' => false,
            'urutan' => 0,
        ]);
        $this->buatBanner([
            'judul' => 'Banner belum mulai',
            'urutan' => 0,
            'tanggal_mulai' => '2026-12-23 12:00:01',
        ]);
        $this->buatBanner([
            'judul' => 'Banner sudah selesai',
            'urutan' => 0,
            'tanggal_selesai' => '2026-12-23 11:59:59',
        ]);

        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertSeeInOrder(['Banner urutan satu', 'Banner urutan dua']);
        $response->assertDontSee('Banner disembunyikan');
        $response->assertDontSee('Banner belum mulai');
        $response->assertDontSee('Banner sudah selesai');
        $response->assertSee('data-banner-carousel', false);
        $response->assertSee('data-banner-next', false);
        $response->assertSee('5000', false);
    }

    public function test_homepage_renders_a_single_active_banner_without_carousel_controls(): void
    {
        $this->buatBanner(['judul' => 'Banner tunggal']);

        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertSee('Banner tunggal');
        $response->assertDontSee('data-banner-carousel', false);
        $response->assertDontSee('data-banner-next', false);
    }

    public function test_homepage_shows_default_hero_when_no_banner_is_active(): void
    {
        $this->buatBanner([
            'judul' => 'Banner tersembunyi',
            'aktif' => false,
        ]);

        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertSee('Hadiah kecil. Cerita yang berarti.');
        $response->assertSee('Temukan hadiah');
        $response->assertDontSee('Banner tersembunyi');
    }

    public function test_homepage_preserves_loaded_banner_when_catalog_data_cannot_load(): void
    {
        $this->buatBanner(['judul' => 'Banner tetap tampil']);
        Schema::drop('kategori');

        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertSee('Sebagian data katalog sementara tidak dapat dimuat.');
        $response->assertSee('Banner tetap tampil');
        $response->assertDontSee('Hadiah kecil. Cerita yang berarti.');
    }

    public function test_homepage_stays_available_with_legacy_banner_columns(): void
    {
        Schema::drop('banner');
        Schema::create('banner', function (Blueprint $table): void {
            $table->id('id_banner');
            $table->string('judul', 160);
            $table->string('teks', 300);
            $table->string('teks_cta', 60);
            $table->string('url_cta', 200);
            $table->string('gambar', 500);
            $table->string('status');
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->timestamps();
        });
        DB::table('banner')->insert([
            'judul' => 'Hero lama',
            'teks' => 'Salinan banner lama',
            'teks_cta' => 'Lihat hadiah',
            'url_cta' => '/katalog',
            'gambar' => 'hero-lama.jpg',
            'status' => 'Dipublikasikan',
            'created_at' => now(),
            'updated_at' => now()->subMinute(),
        ]);
        DB::table('banner')->insert([
            'judul' => 'Hero lama terbaru',
            'teks' => 'Salinan banner terbaru',
            'teks_cta' => 'Lihat katalog',
            'url_cta' => '/katalog',
            'gambar' => 'hero-lama-terbaru.jpg',
            'status' => 'Dipublikasikan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get(route('beranda'));

        $response->assertOk();
        $response->assertSeeInOrder(['Hero lama', 'Hero lama terbaru']);
        $response->assertSee('Salinan banner lama');
        $response->assertSee('Lihat hadiah');
        $response->assertSee('data-banner-carousel', false);
    }

    private function buatBanner(array $overrides = []): Banner
    {
        return Banner::create(array_merge([
            'judul' => 'Banner uji',
            'subjudul' => 'Deskripsi banner',
            'teks_tombol' => 'Lihat katalog',
            'tautan_tombol' => '/katalog',
            'gambar' => 'banner-uji.jpg',
            'urutan' => 1,
            'aktif' => true,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ], $overrides));
    }
}
