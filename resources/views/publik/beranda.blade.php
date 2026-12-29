@extends('layouts.app')
@section('isi')
@if ($dataBerandaGagal)
    <p class="pesan" role="status">Sebagian data beranda sementara tidak dapat dimuat.</p>
@endif
<section class="hero">
    <div>
        <h1>Hadiah kecil. Cerita yang berarti.</h1>
        <p>Temukan buket, hampers, dan kerajinan pilihan UMKM lokal. Untuk merayakan mereka yang istimewa.</p>
        <a class="tombol" href="{{ route('katalog') }}">Temukan hadiah</a>
    </div>
    <div class="hero-banner-frame">
        <img class="hero-banner" src="{{ asset('images/banner.jpeg') }}" alt="Hadiah dari UMKM lokal">
    </div>
</section>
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
