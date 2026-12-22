<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminBannerControllerTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('banner');
        Schema::dropIfExists('admin');

        parent::tearDown();
    }

    public function test_guest_cannot_create_banner(): void
    {
        $response = $this->post(route('admin.banner.store'), []);

        $response->assertRedirect(route('admin.login'));
        $this->assertDatabaseCount('banner', 0);
    }

    public function test_admin_sees_existing_banner_preview_and_replacement_guidance(): void
    {
        $admin = Admin::create([
            'username' => 'admin.karyalokal',
            'password' => 'password123',
            'nama' => 'Administrator KaryaLokal',
        ]);

        Banner::create([
            'judul' => 'Banner uji',
            'teks' => 'Deskripsi banner',
            'teks_cta' => 'Lihat katalog',
            'url_cta' => '/katalog',
            'gambar' => 'gambar-tidak-ada.jpg',
            'status' => 'Dipublikasikan',
            'admin_id' => $admin->id_admin,
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.banner.index'));

        $response->assertOk();
        $response->assertSee('Gambar saat ini');
        $response->assertSee('banner-admin-pratinjau', false);
        $response->assertSee('Jika preview hanya menampilkan placeholder, gambar tidak dapat diakses. Unggah gambar baru untuk menggantinya.');
    }
}
