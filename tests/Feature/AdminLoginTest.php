<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminLoginTest extends TestCase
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
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('admin');

        parent::tearDown();
    }

    public function test_admin_can_login_with_valid_credentials_and_trimmed_username(): void
    {
        Admin::create([
            'username' => 'admin.karyalokal',
            'password' => Hash::make('password123'),
            'nama' => 'Administrator KaryaLokal',
        ]);

        $response = $this->post('/admin/login', [
            'username' => '  admin.karyalokal  ',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs(
            Admin::where('username', 'admin.karyalokal')->firstOrFail(),
            'admin',
        );
    }

    public function test_admin_cannot_login_with_wrong_password(): void
    {
        Admin::create([
            'username' => 'admin.karyalokal',
            'password' => Hash::make('password123'),
            'nama' => 'Administrator KaryaLokal',
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'username' => 'admin.karyalokal',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest('admin');
    }

    public function test_admin_reset_http_endpoint_is_not_available(): void
    {
        $response = $this->post('/internal/admin-reset');

        $response->assertStatus(404);
    }
}
