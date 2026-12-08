@extends('layouts.app')
@section('judul', 'Katalog')
@section('isi')
<h1>Katalog</h1>
<form class="saring">
    <input type="search" name="cari" value="{{ $cari }}" placeholder="Cari buket, hampers, kerajinan" aria-label="Cari">
    <select name="kategori" aria-label="Kategori">
        <option value="">Semua kategori</option>
        @foreach ($kategori as $k)<option value="{{ $k->id_kategori }}" @selected(request('kategori') == $k->id_kategori)>{{ $k->nama_kategori }}</option>@endforeach
    </select>
    <select name="urut" aria-label="Urutkan">
        <option value="">Terbaru</option>
        <option value="termurah" @selected(request('urut') === 'termurah')>Harga terendah</option>
        <option value="termahal" @selected(request('urut') === 'termahal')>Harga tertinggi</option>
    </select>
    <button class="tombol">Terapkan</button>
</form>
<div class="grid">@foreach ($produk as $p)<x-kartu :p="$p" />@endforeach</div>
@if ($produk->isEmpty())<p>Tidak ada produk yang cocok. Coba kata kunci atau kategori lain.</p>@endif
{{ $produk->links('partials.halaman') }}
@endsection
