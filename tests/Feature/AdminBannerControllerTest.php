<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Banner;
use App\Models\Klien;
use App\Models\Pembeli;
use App\Support\Unggah;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
            $table->string('subjudul', 300);
            $table->string('teks_tombol', 60);
            $table->string('tautan_tombol', 500);
            $table->string('gambar', 500);
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('aktif')->default(false);
            $table->dateTime('tanggal_mulai')->nullable();
            $table->dateTime('tanggal_selesai')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable();
            $table->timestamps();
        });

        Schema::create('log_aktivitas_admin', function (Blueprint $table): void {
            $table->id('id_log');
            $table->unsignedBigInteger('admin_id');
            $table->string('aksi', 60);
            $table->string('entitas', 30);
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->string('keterangan', 300)->nullable();
            $table->string('catatan', 500)->nullable();
            $table->dateTime('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('log_aktivitas_admin');
        Schema::dropIfExists('banner');
        Schema::dropIfExists('admin');

        parent::tearDown();
    }

    public function test_guest_cannot_access_admin_banner_pages(): void
    {
        $response = $this->get(route('admin.banner.index'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_pembeli_and_klien_cannot_access_admin_banner_pages(): void
    {
        $this->actingAs(new Pembeli, 'pembeli')
            ->get(route('admin.banner.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs(new Klien, 'klien')
            ->get(route('admin.banner.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_banner_and_activity_is_logged(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());

        $response = $this->actingAs($admin, 'admin')->post(
            route('admin.banner.store'),
            $this->data(['gambar' => UploadedFile::fake()->image('hero.jpg')]),
        );

        $response->assertSessionHas('sukses', 'Banner disimpan.');
        $this->assertDatabaseHas('banner', [
            'judul' => 'Banner uji',
            'subjudul' => 'Deskripsi banner',
            'teks_tombol' => 'Lihat katalog',
            'tautan_tombol' => '/katalog',
            'urutan' => 3,
            'aktif' => true,
            'admin_id' => $admin->id_admin,
        ]);
        $banner = Banner::firstOrFail();
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.tambah',
            'entitas_id' => $banner->id_banner,
        ]);
        Storage::disk(Unggah::disk())->assertExists('banner/'.basename($banner->gambar));
    }

    public function test_admin_can_update_banner_and_replacement_removes_old_image(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());
        $gambarLama = 'banner/lama.jpg';
        Storage::disk(Unggah::disk())->put($gambarLama, 'gambar lama');
        $banner = $this->buatBanner($admin, ['gambar' => $this->urlGambar($gambarLama)]);

        $response = $this->actingAs($admin, 'admin')->put(
            route('admin.banner.update', $banner),
            $this->data([
                'judul' => 'Banner diperbarui',
                'gambar' => UploadedFile::fake()->image('baru.jpg'),
            ]),
        );

        $response->assertSessionHas('sukses', 'Banner disimpan.');
        $this->assertDatabaseHas('banner', [
            'id_banner' => $banner->id_banner,
            'judul' => 'Banner diperbarui',
        ]);
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.ubah',
            'entitas_id' => $banner->id_banner,
        ]);
        Storage::disk(Unggah::disk())->assertMissing('banner/lama.jpg');
        Storage::disk(Unggah::disk())->assertExists('banner/'.basename($banner->fresh()->gambar));
    }

    public function test_admin_can_hide_banner_and_activity_is_logged(): void
    {
        $admin = $this->buatAdmin();
        $banner = $this->buatBanner($admin, ['aktif' => true]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.banner.toggle', $banner));

        $response->assertSessionHas('sukses', 'Banner disembunyikan.');
        $this->assertDatabaseHas('banner', [
            'id_banner' => $banner->id_banner,
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.sembunyikan',
            'entitas_id' => $banner->id_banner,
        ]);
    }

    public function test_admin_can_activate_banner_and_activity_is_logged(): void
    {
        $admin = $this->buatAdmin();
        $banner = $this->buatBanner($admin, ['aktif' => false]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.banner.toggle', $banner));

        $response->assertSessionHas('sukses', 'Banner diaktifkan.');
        $this->assertDatabaseHas('banner', [
            'id_banner' => $banner->id_banner,
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.aktifkan',
            'entitas_id' => $banner->id_banner,
        ]);
    }

    public function test_admin_can_delete_banner_and_stored_image(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());
        $gambar = 'banner/hapus.jpg';
        Storage::disk(Unggah::disk())->put($gambar, 'gambar lama');
        $banner = $this->buatBanner($admin, ['gambar' => $this->urlGambar($gambar)]);

        $response = $this->actingAs($admin, 'admin')->delete(route('admin.banner.destroy', $banner));

        $response->assertSessionHas('sukses', 'Banner dihapus.');
        $this->assertDatabaseMissing('banner', ['id_banner' => $banner->id_banner]);
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.hapus',
            'entitas_id' => $banner->id_banner,
        ]);
        Storage::disk(Unggah::disk())->assertMissing($gambar);
    }

    public function test_banner_end_date_cannot_be_before_start_date(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());

        $response = $this->actingAs($admin, 'admin')->from(route('admin.banner.index'))->post(
            route('admin.banner.store'),
            $this->data([
                'tanggal_mulai' => '2026-12-25T10:00',
                'tanggal_selesai' => '2026-12-24T10:00',
                'gambar' => UploadedFile::fake()->image('hero.jpg'),
            ]),
        );

        $response->assertRedirect(route('admin.banner.index'));
        $response->assertSessionHasErrors('tanggal_selesai');
        $this->assertDatabaseCount('banner', 0);
        $this->assertDatabaseCount('log_aktivitas_admin', 0);
    }

    public function test_banner_can_have_an_end_date_without_a_start_date(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());

        $response = $this->actingAs($admin, 'admin')->post(
            route('admin.banner.store'),
            $this->data([
                'tanggal_selesai' => '2026-12-24T10:00',
                'gambar' => UploadedFile::fake()->image('hero.jpg'),
            ]),
        );

        $response->assertSessionHas('sukses', 'Banner disimpan.');
        $this->assertDatabaseHas('banner', [
            'tanggal_mulai' => null,
            'tanggal_selesai' => '2026-12-24 10:00:00',
        ]);
    }

    public function test_admin_cannot_upload_unsupported_image_format(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());

        $response = $this->actingAs($admin, 'admin')->from(route('admin.banner.index'))->post(
            route('admin.banner.store'),
            $this->data(['gambar' => UploadedFile::fake()->create('hero.gif', 1, 'image/gif')]),
        );

        $response->assertRedirect(route('admin.banner.index'));
        $response->assertSessionHasErrors('gambar');
        $this->assertDatabaseCount('banner', 0);
    }

    public function test_admin_cannot_upload_a_file_of_four_megabytes_or_more(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());

        $response = $this->actingAs($admin, 'admin')->from(route('admin.banner.index'))->post(
            route('admin.banner.store'),
            $this->data(['gambar' => UploadedFile::fake()->image('hero.jpg')->size(4096)]),
        );

        $response->assertRedirect(route('admin.banner.index'));
        $response->assertSessionHasErrors('gambar');
        $this->assertDatabaseCount('banner', 0);
    }

    public function test_admin_page_shows_banner_preview_and_edit_controls(): void
    {
        $admin = $this->buatAdmin();
        $this->buatBanner($admin, ['gambar' => 'gambar-tidak-ada.jpg']);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.banner.index'));

        $response->assertOk();
        $response->assertSee('banner-admin-pratinjau', false);
        $response->assertSee('Ubah');
        $response->assertSee('Sembunyikan');
        $response->assertSee('Hapus');
        $response->assertSee('Tanggal mulai (opsional)');
    }

    public function test_admin_can_manage_banners_with_legacy_columns(): void
    {
        $admin = $this->buatAdmin();
        Storage::fake(Unggah::disk());
        Schema::drop('banner');
        $this->buatSkemaBannerLegacy();
        DB::table('banner')->insert([
            'judul' => 'Banner lama',
            'teks' => 'Subjudul lama',
            'teks_cta' => 'CTA lama',
            'url_cta' => '/katalog',
            'gambar' => 'gambar-lama.jpg',
            'status' => 'Dipublikasikan',
            'admin_id' => $admin->id_admin,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.banner.index'));

        $response->assertOk();
        $response->assertSee('Banner lama');
        $response->assertSee('Subjudul lama');
        $response->assertSee('Mode kompatibilitas database lama');
        $response->assertSee('Tambah banner');
        $response->assertSee('Ubah');
        $response->assertSee('Sembunyikan');
        $response->assertSee('Hapus');
        $response->assertDontSee('Tanggal mulai (opsional)');

        $response = $this->actingAs($admin, 'admin')->post(
            route('admin.banner.store'),
            $this->data([
                'judul' => 'Banner baru',
                'subjudul' => 'Deskripsi baru',
                'teks_tombol' => 'Lihat cerita',
                'tautan_tombol' => '/cerita',
                'gambar' => UploadedFile::fake()->image('banner-baru.jpg'),
            ]),
        );

        $response->assertSessionHas('sukses', 'Banner disimpan.');
        $this->assertDatabaseHas('banner', [
            'judul' => 'Banner baru',
            'teks' => 'Deskripsi baru',
            'teks_cta' => 'Lihat cerita',
            'url_cta' => '/cerita',
            'status' => 'Dipublikasikan',
            'admin_id' => $admin->id_admin,
        ]);

        $banner = Banner::where('judul', 'Banner baru')->firstOrFail();
        $response = $this->actingAs($admin, 'admin')->put(
            route('admin.banner.update', $banner),
            $this->data([
                'judul' => 'Banner diubah',
                'subjudul' => 'Deskripsi diubah',
                'teks_tombol' => 'Lihat katalog',
                'tautan_tombol' => '/katalog',
                'aktif' => 0,
            ]),
        );

        $response->assertSessionHas('sukses', 'Banner disimpan.');
        $this->assertDatabaseHas('banner', [
            'id_banner' => $banner->id_banner,
            'judul' => 'Banner diubah',
            'teks' => 'Deskripsi diubah',
            'status' => 'Draft',
        ]);

        $response = $this->actingAs($admin, 'admin')->post(route('admin.banner.toggle', $banner));

        $response->assertSessionHas('sukses', 'Banner diaktifkan.');
        $this->assertDatabaseHas('banner', [
            'id_banner' => $banner->id_banner,
            'status' => 'Dipublikasikan',
        ]);
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.aktifkan',
            'entitas_id' => $banner->id_banner,
        ]);

        $gambar = $banner->fresh()->gambar;
        $response = $this->actingAs($admin, 'admin')->delete(route('admin.banner.destroy', $banner));

        $response->assertSessionHas('sukses', 'Banner dihapus.');
        $this->assertDatabaseMissing('banner', ['id_banner' => $banner->id_banner]);
        Storage::disk(Unggah::disk())->assertMissing('banner/'.basename($gambar));
        $this->assertDatabaseHas('log_aktivitas_admin', [
            'aksi' => 'banner.hapus',
            'entitas_id' => $banner->id_banner,
        ]);
    }

    private function buatSkemaBannerLegacy(): void
    {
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

    private function buatAdmin(): Admin
    {
        return Admin::create([
            'username' => 'admin.karyalokal',
            'password' => 'password123',
            'nama' => 'Administrator KaryaLokal',
        ]);
    }

    private function buatBanner(Admin $admin, array $overrides = []): Banner
    {
        return Banner::create($this->data(array_merge([
            'gambar' => 'gambar-uji.jpg',
            'admin_id' => $admin->id_admin,
        ], $overrides)));
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Banner uji',
            'subjudul' => 'Deskripsi banner',
            'teks_tombol' => 'Lihat katalog',
            'tautan_tombol' => '/katalog',
            'urutan' => 3,
            'aktif' => 1,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ], $overrides);
    }

    private function urlGambar(string $path): string
    {
        return Unggah::disk() === 'uploads_lokal'
            ? '/uploads/'.$path
            : Storage::disk('s3')->url($path);
    }
}
