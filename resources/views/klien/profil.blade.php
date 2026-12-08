@extends('layouts.app')
@section('judul', 'Profil toko')
@section('isi')
<form method="post" action="{{ route('klien.profil.simpan') }}" enctype="multipart/form-data" class="panel sempit">
    @csrf @method('put')
    <h1>Profil toko</h1>
    @foreach (['nama_pemilik' => 'Nama pemilik', 'nama_toko' => 'Nama toko', 'no_hp' => 'Nomor HP / WhatsApp', 'alamat_usaha' => 'Alamat usaha', 'kota' => 'Kota', 'provinsi' => 'Provinsi', 'tahun_berdiri' => 'Tahun berdiri', 'hari_operasional' => 'Hari operasional'] as $f => $l)
        <label>{{ $l }} <input name="{{ $f }}" value="{{ old($f, $klien->$f) }}"></label>
    @endforeach
    <label>Jam buka <input type="time" name="jam_buka" value="{{ old('jam_buka', substr((string) $klien->jam_buka, 0, 5)) }}"></label>
    <label>Jam tutup <input type="time" name="jam_tutup" value="{{ old('jam_tutup', substr((string) $klien->jam_tutup, 0, 5)) }}"></label>
    <label>Deskripsi usaha <textarea name="deskripsi_usaha" rows="5">{{ old('deskripsi_usaha', $klien->deskripsi_usaha) }}</textarea></label>
    <label>Logo toko (JPG/PNG, maks. 2 MB) <input type="file" name="logo" accept=".jpg,.jpeg,.png"></label>
    <button class="tombol">Simpan</button>
</form>
@endsection
