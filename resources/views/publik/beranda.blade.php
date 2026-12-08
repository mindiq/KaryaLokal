@extends('layouts.app')
@section('isi')
@if ($banner)
<section class="banner">
    <div>
        <h1>{{ $banner->judul }}</h1>
        <p>{{ $banner->teks }}</p>
        <a class="tombol" href="{{ url($banner->url_cta) }}">{{ $banner->teks_cta }}</a>
    </div>
    <x-foto :path="$banner->gambar" alt="KaryaLokal" />
</section>
@endif
<nav class="chip" aria-label="Kategori">
    @foreach ($kategori as $k)<a href="{{ route('katalog', ['kategori' => $k->id_kategori]) }}">{{ $k->nama_kategori }}</a>@endforeach
</nav>
@if ($unggulan->isNotEmpty())
    <h2>Pilihan minggu ini</h2>
    <div class="grid">@foreach ($unggulan as $p)<x-kartu :p="$p" />@endforeach</div>
@endif
<h2>Baru ditambahkan</h2>
<div class="grid">@foreach ($terbaru as $p)<x-kartu :p="$p" />@endforeach</div>
@endsection
