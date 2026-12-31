<?php

namespace Tests\Feature;

use App\Models\Pembeli;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleSsoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pembeli', function (Blueprint $table): void {
            $table->id('id_pembeli');
            $table->string('nama_pembeli', 120);
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->string('no_hp', 20)->default('');
            $table->string('foto_profil')->nullable();
            $table->timestamps();
        });

        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'https://karyalokal-eta.vercel.app/login/google/callback',
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pembeli');

        parent::tearDown();
    }

    public function test_google_button_renders_only_for_pembeli_auth_pages(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee(route('login.google'), false);

        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertSee(route('login.google'), false);

        $this->get('/klien/login')
            ->assertOk()
            ->assertDontSee('Masuk dengan Google');

        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee('Masuk dengan Google');
    }

    public function test_google_redirect_fails_gracefully_when_not_configured(): void
    {
        config([
            'services.google.client_id' => '',
            'services.google.client_secret' => '',
        ]);

        $this->get('/login/google')
            ->assertRedirect(route('login'))
            ->assertSessionHas('gagal', 'Login Google belum dikonfigurasi.');
    }

    private function bindGoogleProvider(GoogleProvider $provider): void
    {
        $factory = $this->createMock(SocialiteFactory::class);
        $factory->expects($this->once())
            ->method('driver')
            ->with('google')
            ->willReturn($provider);

        $this->app->instance(SocialiteFactory::class, $factory);
    }

    public function test_google_redirect_sends_user_to_google_oauth(): void
    {
        $provider = $this->createMock(GoogleProvider::class);
        $provider->expects($this->once())
            ->method('redirectUrl')
            ->with('https://karyalokal-eta.vercel.app/login/google/callback')
            ->willReturnSelf();
        $provider->expects($this->once())
            ->method('redirect')
            ->willReturn(new RedirectResponse('https://accounts.google.com/o/oauth2/auth'));

        $this->bindGoogleProvider($provider);

        $this->get('/login/google')
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_google_callback_creates_new_pembeli_and_redirects_to_profile(): void
    {
        $googleUser = (new SocialiteUser)->setRaw([
            'email' => 'Baru@Example.com',
            'email_verified' => true,
            'name' => 'Pembeli Google Baru',
        ])->map([
            'id' => 'google-123',
            'name' => 'Pembeli Google Baru',
            'email' => 'Baru@Example.com',
        ]);

        $provider = $this->createMock(GoogleProvider::class);
        $provider->expects($this->once())
            ->method('redirectUrl')
            ->willReturnSelf();
        $provider->expects($this->once())
            ->method('user')
            ->willReturn($googleUser);

        $this->bindGoogleProvider($provider);

        $response = $this->get('/login/google/callback');

        $response->assertRedirect(route('profil'));
        $response->assertSessionHas('sukses');
        $this->assertAuthenticated('pembeli');
        $this->assertDatabaseHas('pembeli', [
            'email' => 'baru@example.com',
            'nama_pembeli' => 'Pembeli Google Baru',
            'no_hp' => '',
        ]);
    }

    public function test_google_callback_logs_in_existing_pembeli_by_verified_email(): void
    {
        $existing = Pembeli::create([
            'nama_pembeli' => 'Budi Lama',
            'email' => 'budi@example.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
        ]);

        $googleUser = (new SocialiteUser)->setRaw([
            'email' => 'budi@example.com',
            'email_verified' => true,
            'name' => 'Budi Google',
        ])->map([
            'id' => 'google-456',
            'name' => 'Budi Google',
            'email' => 'budi@example.com',
        ]);

        $provider = $this->createMock(GoogleProvider::class);
        $provider->expects($this->once())
            ->method('redirectUrl')
            ->willReturnSelf();
        $provider->expects($this->once())
            ->method('user')
            ->willReturn($googleUser);

        $this->bindGoogleProvider($provider);

        $response = $this->get('/login/google/callback');

        $response->assertRedirect(route('beranda'));
        $this->assertAuthenticatedAs($existing, 'pembeli');
        $this->assertSame(1, Pembeli::count());
    }

    public function test_google_callback_rejects_unverified_email(): void
    {
        $googleUser = (new SocialiteUser)->setRaw([
            'email' => 'unverified@example.com',
            'email_verified' => false,
            'name' => 'Belum Verifikasi',
        ])->map([
            'id' => 'google-789',
            'name' => 'Belum Verifikasi',
            'email' => 'unverified@example.com',
        ]);

        $provider = $this->createMock(GoogleProvider::class);
        $provider->expects($this->once())
            ->method('redirectUrl')
            ->willReturnSelf();
        $provider->expects($this->once())
            ->method('user')
            ->willReturn($googleUser);

        $this->bindGoogleProvider($provider);

        $this->get('/login/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('gagal', 'Email Google Anda belum terverifikasi.');

        $this->assertGuest('pembeli');
        $this->assertDatabaseMissing('pembeli', ['email' => 'unverified@example.com']);
    }

    public function test_google_callback_handles_oauth_state_error_and_cancellation(): void
    {
        $this->get('/login/google/callback?error=access_denied')
            ->assertRedirect(route('login'))
            ->assertSessionHas('gagal', 'Login dengan Google dibatalkan.');

        $provider = $this->createMock(GoogleProvider::class);
        $provider->expects($this->once())
            ->method('redirectUrl')
            ->willReturnSelf();
        $provider->expects($this->once())
            ->method('user')
            ->willThrowException(new InvalidStateException);

        $this->bindGoogleProvider($provider);

        $this->get('/login/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('gagal', 'Login dengan Google gagal. Silakan coba lagi.');

        $this->assertGuest('pembeli');
    }
}
