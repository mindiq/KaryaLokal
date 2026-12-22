<?php

namespace Tests\Feature;

use App\Models\Pembeli;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pembeli', function (Blueprint $table): void {
            $table->id('id_pembeli');
            $table->string('nama_pembeli');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('no_hp');
            $table->text('foto_pembeli')->nullable();
            $table->string('alamat', 300)->nullable();
            $table->string('kota_kecamatan', 120)->nullable();
            $table->string('kode_pos', 5)->nullable();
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
        Schema::dropIfExists('pembeli');
        parent::tearDown();
    }

    public function test_customer_can_view_and_update_own_profile_and_photo(): void
    {
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli Lama',
            'email' => 'lama@example.test',
            'password' => 'password123',
            'no_hp' => '081111111111',
        ]);

        $this->actingAs($pembeli, 'pembeli')
            ->get(route('profil'))
            ->assertOk()
            ->assertSee('Nama pengguna')
            ->assertSee('Email')
            ->assertSee('/images/avatar-default.svg', false)
            ->assertDontSee('profil-pembeli-inisial', false);

        $response = $this->actingAs($pembeli, 'pembeli')->put(route('profil.simpan'), [
            'nama_pembeli' => 'Pembeli Baru',
            'email' => 'baru@example.test',
            'no_hp' => '082222222222',
            'foto' => UploadedFile::fake()->image('foto-profil.jpg'),
        ]);

        $response->assertRedirect();
        $pembeli = $pembeli->fresh();
        $this->assertSame('Pembeli Baru', $pembeli->nama_pembeli);
        $this->assertSame('baru@example.test', $pembeli->email);
        $this->assertSame('082222222222', $pembeli->no_hp);
        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $pembeli->foto_pembeli);
        $this->assertNotNull($pembeli->fotoUrl());

        $this->actingAs($pembeli, 'pembeli')
            ->put(route('profil.simpan'), [
                'nama_pembeli' => 'Pembeli Baru',
                'email' => 'baru@example.test',
                'no_hp' => '082222222222',
                'hapus_foto' => '1',
            ])
            ->assertRedirect();

        $this->assertNull($pembeli->fresh()->foto_pembeli);
    }

    public function test_customer_can_save_primary_address(): void
    {
        Storage::fake('local');

        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli Alamat',
            'email' => 'alamat@example.test',
            'password' => 'password123',
            'no_hp' => '081111111111',
        ]);

        $this->actingAs($pembeli, 'pembeli')
            ->put(route('profil.simpan'), [
                'nama_pembeli' => 'Pembeli Alamat',
                'email' => 'alamat@example.test',
                'no_hp' => '081111111111',
                'alamat' => 'Jl. Melati No. 10',
                'kota_kecamatan' => 'Bandung',
                'kode_pos' => '40111',
            ])
            ->assertRedirect();

        $path = 'profil/'.$pembeli->id_pembeli.'.json';
        Storage::disk('local')->assertExists($path);
        $this->assertSame(
            ['alamat' => 'Jl. Melati No. 10', 'kota_kecamatan' => 'Bandung', 'kode_pos' => '40111'],
            $pembeli->alamatUtama(),
        );
    }

    public function test_customer_cannot_use_another_customers_email(): void
    {
        Pembeli::create([
            'nama_pembeli' => 'Pembeli A',
            'email' => 'dipakai@example.test',
            'password' => 'password123',
            'no_hp' => '081111111111',
        ]);
        $pembeli = Pembeli::create([
            'nama_pembeli' => 'Pembeli B',
            'email' => 'pembeli-b@example.test',
            'password' => 'password123',
            'no_hp' => '082222222222',
        ]);

        $this->actingAs($pembeli, 'pembeli')
            ->from(route('profil'))
            ->put(route('profil.simpan'), [
                'nama_pembeli' => 'Pembeli B',
                'email' => 'dipakai@example.test',
                'no_hp' => '082222222222',
            ])
            ->assertSessionHasErrors('email');
    }
}
