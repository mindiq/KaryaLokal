<?php

namespace App\Http\Controllers;

use App\Models\Klien;
use App\Models\Pembeli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    public function formLogin(Request $request)
    {
        return view('auth.login', ['peran' => $request->route('peran')]);
    }

    public function login(Request $request)
    {
        $peran = $request->route('peran');
        $kunci = $peran === 'admin' ? 'username' : 'email';
        $data = $request->validate([$kunci => 'required|string', 'password' => 'required|string']);
        $data[$kunci] = trim($data[$kunci]);

        $guard = Auth::guard($peran);
        $akun = $guard->getProvider()->retrieveByCredentials([$kunci => $data[$kunci]]);

        // password_get_info menolak hash placeholder dari SQL tanpa error 500
        if (! $akun) {
            Log::warning('Login gagal: akun tidak ditemukan', [
                'peran' => $peran,
                'identifier' => $data[$kunci],
                'database' => DB::getDatabaseName(),
            ]);
            throw ValidationException::withMessages([$kunci => 'Data login tidak cocok.']);
        }

        if (! password_get_info($akun->password)['algo'] || ! Hash::check($data['password'], $akun->password)) {
            Log::warning('Login gagal: password tidak cocok atau hash tidak valid', [
                'peran' => $peran,
                'identifier' => $data[$kunci],
                'database' => DB::getDatabaseName(),
                'hash_valid' => (bool) password_get_info($akun->password)['algo'],
            ]);
            throw ValidationException::withMessages([$kunci => 'Data login tidak cocok.']);
        }

        $guard->login($akun);
        $request->session()->regenerate(true);

        return $this->redirectSetelahAuth($request, $peran);
    }

    public function formDaftar(Request $request)
    {
        return view('auth.daftar', ['peran' => $request->route('peran')]);
    }

    public function daftar(Request $request)
    {
        $peran = $request->route('peran');
        $aturan = [
            'email' => 'required|email|max:150|unique:'.($peran === 'klien' ? 'user_client' : 'pembeli').',email',
            'password' => 'required|string|min:8|confirmed',
            'no_hp' => 'required|string|max:20',
        ];
        $aturan += $peran === 'klien'
            ? ['nama_pemilik' => 'required|string|max:120', 'nama_toko' => 'required|string|max:120']
            : ['nama_pembeli' => 'required|string|max:120'];

        $data = $request->validate($aturan);
        $akun = $peran === 'klien' ? Klien::create($data) : Pembeli::create($data);

        Auth::guard($peran)->login($akun);
        $request->session()->regenerate(true);

        return $peran === 'klien'
            ? redirect()->route('klien.dashboard')->with('sukses', 'Pendaftaran terkirim. Tunggu verifikasi admin.')
            : $this->redirectSetelahAuth($request, $peran)->with('sukses', 'Akun berhasil dibuat.');
    }

    public function logout(Request $request)
    {
        Auth::guard($request->route('peran'))->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    public function redirectGoogle()
    {
        if (! $this->googleSiap()) {
            return redirect()->route('login')
                ->with('gagal', 'Login Google belum dikonfigurasi.');
        }

        return Socialite::driver('google')
            ->redirectUrl($this->googleRedirectUrl())
            ->redirect();
    }

    public function callbackGoogle(Request $request)
    {
        if (! $this->googleSiap()) {
            return redirect()->route('login')
                ->with('gagal', 'Login Google belum dikonfigurasi.');
        }

        if ($request->filled('error')) {
            return redirect()->route('login')
                ->with('gagal', 'Login dengan Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')
                ->redirectUrl($this->googleRedirectUrl())
                ->user();
        } catch (Throwable $e) {
            Log::warning('Login Google gagal pada callback OAuth', [
                'exception' => $e->getMessage(),
            ]);

            return redirect()->route('login')
                ->with('gagal', 'Login dengan Google gagal. Silakan coba lagi.');
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : ($googleUser->user ?? []);
        $emailVerified = is_array($raw)
            ? filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN)
            : false;

        if ($email === '' || ! $emailVerified) {
            return redirect()->route('login')
                ->with('gagal', 'Email Google Anda belum terverifikasi.');
        }

        $akun = Pembeli::where('email', $email)->first();
        $akunBaru = false;

        if (! $akun) {
            $nama = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: Str::before($email, '@')));
            $akun = Pembeli::create([
                'nama_pembeli' => Str::limit($nama !== '' ? $nama : 'Pembeli KaryaLokal', 120, ''),
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'no_hp' => '',
            ]);
            $akunBaru = true;
        }

        Auth::guard('pembeli')->login($akun);
        $request->session()->regenerate(true);

        if ($akunBaru && trim((string) $akun->no_hp) === '') {
            return redirect()->route('profil')
                ->with('sukses', 'Akun Google berhasil terhubung. Lengkapi nomor HP/WhatsApp Anda untuk checkout.');
        }

        return $this->redirectSetelahAuth($request, 'pembeli');
    }

    private function googleSiap(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    private function googleRedirectUrl(): string
    {
        $configured = trim((string) config('services.google.redirect'));

        return $configured !== '' ? $configured : route('login.google.callback');
    }

    private function redirectSetelahAuth(Request $request, string $peran)
    {
        $tujuanDefault = route($peran === 'pembeli' ? 'beranda' : "$peran.dashboard");
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return redirect()->to($tujuanDefault);
        }

        $parsed = parse_url($intended);
        if ($parsed === false) {
            return redirect()->to($tujuanDefault);
        }

        // Hanya izinkan redirect ke host yang sama (atau path relatif)
        if (isset($parsed['host']) && strcasecmp($parsed['host'], $request->getHost()) !== 0) {
            return redirect()->to($tujuanDefault);
        }

        $path = '/' . ltrim($parsed['path'] ?? '/', '/');
        $cocokArea = match ($peran) {
            'admin' => $path === '/admin' || str_starts_with($path, '/admin/'),
            'klien' => $path === '/klien' || str_starts_with($path, '/klien/'),
            default => $path !== '/admin'
                && ! str_starts_with($path, '/admin/')
                && $path !== '/klien'
                && ! str_starts_with($path, '/klien/'),
        };

        return redirect()->to($cocokArea ? $intended : $tujuanDefault);
    }
}
