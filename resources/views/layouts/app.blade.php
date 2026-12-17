<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Hadiah dari UMKM lokal') · KaryaLokal</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($area = request()->is('admin', 'admin/*') ? 'admin' : (request()->is('klien', 'klien/*') ? 'klien' : 'pembeli'))
<header class="atas">
    <div class="wadah">
        <a class="merek" href="{{ $area === 'pembeli' ? route('katalog') : url($area) }}">Karya<span>Lokal</span></a>
        <nav>
            @if ($area === 'admin')
                @auth('admin')
                    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a href="{{ route('admin.produk') }}">Produk</a>
                    <a href="{{ route('admin.klien') }}">Klien</a>
                    <a href="{{ route('admin.pembayaran') }}">Pembayaran</a>
                    <a href="{{ route('admin.transaksi') }}">Transaksi</a>
                    <a href="{{ route('admin.kategori.index') }}">Kategori</a>
                    <a href="{{ route('admin.banner.index') }}">Banner</a>
                    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="tautan">Keluar ({{ auth('admin')->user()->nama }})</button></form>
                @endauth
            @elseif ($area === 'klien')
                @auth('klien')
                    <a href="{{ route('klien.dashboard') }}">Produk saya</a>
                    <a href="{{ route('klien.pesanan') }}">Pesanan masuk</a>
                    <a href="{{ route('klien.profil') }}">Profil toko</a>
                    <form method="post" action="{{ route('klien.logout') }}">@csrf<button class="tautan">Keluar</button></form>
                @else
                    <a href="{{ route('beranda') }}">Ke toko</a>
                @endauth
            @else
                <a href="{{ route('katalog') }}">Katalog</a>
                @auth('pembeli')
                    <a href="{{ route('keranjang') }}">Keranjang ({{ auth('pembeli')->user()->keranjang()->count() }})</a>
                    <a href="{{ route('pesanan') }}">Pesanan saya</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="tautan">Keluar</button></form>
                @else
                    <a href="{{ route('keranjang') }}">Keranjang</a>
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('daftar') }}">Daftar</a>
                    <a href="{{ route('klien.login') }}">Jual di sini</a>
                @endauth
            @endif
        </nav>
    </div>
</header>
<main class="wadah">
    @if (session('sukses'))<p class="pesan sukses" role="status">{{ session('sukses') }}</p>@endif
    @if (session('gagal'))<p class="pesan gagal" role="alert">{{ session('gagal') }}</p>@endif
    @if ($errors->any())
        <ul class="pesan gagal" role="alert">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    @endif
    @yield('isi')
</main>
<footer class="wadah">KaryaLokal — hadiah dan kerajinan dari UMKM lokal.</footer>
@stack('skrip')
</body>
</html>
