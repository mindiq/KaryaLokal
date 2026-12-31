@extends('layouts.app')
@section('judul', 'Masuk')
@section('isi')
<form method="post" action="{{ route($peran === 'pembeli' ? 'login' : "$peran.login", [], false) }}" class="panel sempit">
    @csrf
    <h1>Masuk {{ ['pembeli' => '', 'klien' => 'toko', 'admin' => 'admin'][$peran] }}</h1>
    @if ($peran === 'admin')
        <label>Username <input name="username" value="{{ old('username') }}" required autofocus></label>
    @else
        <label>Email <input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    @endif
    <label>Password <input type="password" name="password" required></label>
    <button type="submit" class="tombol">Masuk</button>
    @if ($peran === 'pembeli')
        <div class="auth-pemisah"><span>atau</span></div>
        <a href="{{ route('login.google') }}" class="tombol garis tombol-google">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.49 12.27c0-.85-.08-1.68-.22-2.48H12v4.69h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.82z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.44 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"/>
                <path fill="#FBBC05" d="M5.28 14.29a7.2 7.2 0 0 1 0-4.58v-3.1H1.28a12 12 0 0 0 0 10.78l4-3.1z"/>
                <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.61l4 3.1C6.23 6.87 8.88 4.76 12 4.76z"/>
            </svg>
            <span>Masuk dengan Google</span>
        </a>
        <p>Belum punya akun? <a href="{{ route('daftar') }}">Daftar</a></p>
    @endif
    @if ($peran === 'klien')<p>Ingin berjualan? <a href="{{ route('klien.daftar') }}">Daftarkan toko</a></p>@endif
</form>
@endsection
