@extends('layouts.app')
@section('judul', 'Daftar')
@section('isi')
<form method="post" action="{{ route($peran === 'klien' ? 'klien.daftar' : 'daftar', [], false) }}" class="panel sempit">
    @csrf
    <h1>{{ $peran === 'klien' ? 'Daftarkan toko' : 'Buat akun' }}</h1>
    @if ($peran === 'klien')
        <label>Nama pemilik <input name="nama_pemilik" value="{{ old('nama_pemilik') }}" required></label>
        <label>Nama toko <input name="nama_toko" value="{{ old('nama_toko') }}" required></label>
    @else
        <label>Nama lengkap <input name="nama_pembeli" value="{{ old('nama_pembeli') }}" required></label>
    @endif
    <label>Email <input type="email" name="email" value="{{ old('email') }}" required></label>
    <label>Nomor HP / WhatsApp <input name="no_hp" value="{{ old('no_hp') }}" required></label>
    <label>Password (minimal 8 karakter) <input type="password" name="password" required></label>
    <label>Ulangi password <input type="password" name="password_confirmation" required></label>
    <button type="submit" class="tombol">Daftar</button>
</form>
@endsection
