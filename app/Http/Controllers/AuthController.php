<?php

namespace App\Http\Controllers;

use App\Models\Klien;
use App\Models\Pembeli;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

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
            Log::warning('Admin login gagal: akun tidak ditemukan', [
                'username' => $data[$kunci],
                'database' => DB::getDatabaseName(),
            ]);
            throw ValidationException::withMessages([$kunci => 'Data login tidak cocok.']);
        }

        if (! password_get_info($akun->password)['algo'] || ! Hash::check($data['password'], $akun->password)) {
            Log::warning('Admin login gagal: password tidak cocok atau hash tidak valid', [
                'username' => $data[$kunci],
                'database' => DB::getDatabaseName(),
                'hash_valid' => (bool) password_get_info($akun->password)['algo'],
            ]);
            throw ValidationException::withMessages([$kunci => 'Data login tidak cocok.']);
        }

        $guard->login($akun);
        $request->session()->regenerate();

        return redirect()->intended(route($peran === 'pembeli' ? 'katalog' : "$peran.dashboard"));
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
        $request->session()->regenerate();

        return $peran === 'klien'
            ? redirect()->route('klien.dashboard')->with('sukses', 'Pendaftaran terkirim. Tunggu verifikasi admin.')
            : redirect()->intended(route('katalog'))->with('sukses', 'Akun berhasil dibuat.');
    }

    public function logout(Request $request)
    {
        Auth::guard($request->route('peran'))->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('katalog');
    }
}
