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
    @if ($peran === 'pembeli')<p>Belum punya akun? <a href="{{ route('daftar') }}">Daftar</a></p>@endif
    @if ($peran === 'klien')<p>Ingin berjualan? <a href="{{ route('klien.daftar') }}">Daftarkan toko</a></p>@endif
</form>
@endsection
