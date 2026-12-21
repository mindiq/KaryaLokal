@extends('layouts.app')
@section('judul', 'Profil pembeli')
@section('isi')
<h1>Profil pembeli</h1>
<form method="post" action="{{ route('profil.simpan') }}" enctype="multipart/form-data" class="panel sempit">
    @csrf
    @method('put')

    <div class="profil-pembeli-foto">
        @if ($pembeli->fotoUrl())
            <img class="profil-pembeli-avatar" src="{{ $pembeli->fotoUrl() }}" alt="Foto profil {{ $pembeli->nama_pembeli }}">
        @else
            <span class="profil-pembeli-avatar profil-pembeli-inisial" role="img" aria-label="Inisial {{ $pembeli->nama_pembeli }}">{{ $pembeli->inisial() }}</span>
        @endif
    </div>

    <label>Nama pengguna (username)
        <input name="nama_pembeli" value="{{ old('nama_pembeli', $pembeli->nama_pembeli) }}" maxlength="120" required>
    </label>
    <label>No. HP
        <input name="no_hp" value="{{ old('no_hp', $pembeli->no_hp) }}" maxlength="20" required>
    </label>
    <label>Email
        <input type="email" name="email" value="{{ old('email', $pembeli->email) }}" maxlength="150" required>
    </label>

    <label>Foto profil (JPG/PNG, maks. 2 MB)
        <input type="file" name="foto" accept=".jpg,.jpeg,.png">
    </label>
    @if ($pembeli->fotoUrl())
        <label class="centang">
            <input type="checkbox" name="hapus_foto" value="1" @checked(old('hapus_foto'))>
            Hapus foto
        </label>
    @endif

    <h2>Alamat utama</h2>
    <p class="redup">Alamat ini dipakai otomatis saat checkout, dan Anda tetap bisa memilih alamat lain saat membayar.</p>
    <label>Alamat
        <textarea name="alamat" maxlength="300" rows="3">{{ old('alamat', $alamatUtama['alamat'] ?? '') }}</textarea>
    </label>
    <label>Kota/kecamatan
        <input name="kota_kecamatan" value="{{ old('kota_kecamatan', $alamatUtama['kota_kecamatan'] ?? '') }}" maxlength="120">
    </label>
    <label>Kode pos
        <input name="kode_pos" value="{{ old('kode_pos', $alamatUtama['kode_pos'] ?? '') }}" inputmode="numeric" maxlength="5">
    </label>

    <button type="submit" class="tombol">Simpan profil</button>
</form>
@endsection
