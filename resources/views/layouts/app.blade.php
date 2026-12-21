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
        <a class="merek" href="{{ route('beranda') }}">Karya<span>Lokal</span></a>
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
                    <a href="{{ route('admin.logout') }}">Keluar ({{ auth('admin')->user()->nama }})</a>
                @endauth
            @elseif ($area === 'klien')
                @auth('klien')
                    <a href="{{ route('klien.dashboard') }}">Produk saya</a>
                    <a href="{{ route('klien.pesanan') }}">Pesanan masuk</a>
                    <a href="{{ route('klien.profil') }}">Profil toko</a>
                    <a href="{{ route('klien.logout') }}">Keluar</a>
                @else
                    <a href="{{ route('beranda') }}">Ke toko</a>
                @endauth
            @else
                <a href="{{ route('katalog') }}">Katalog</a>
                @auth('pembeli')
                    <a href="{{ route('keranjang') }}">Keranjang ({{ auth('pembeli')->user()->keranjang()->count() }})</a>
                    <a href="{{ route('pesanan') }}">Pesanan saya</a>
                    <a href="{{ route('profil') }}" class="profil-summary-link" aria-label="Buka profil pembeli">
                        @if (auth('pembeli')->user()->fotoUrl())
                            <img class="profil-summary-foto" src="{{ auth('pembeli')->user()->fotoUrl() }}" alt="">
                        @else
                            <span class="profil-summary-inisial">{{ auth('pembeli')->user()->inisial() }}</span>
                        @endif
                        <span>Profil</span>
                    </a>
                    <details class="profil" id="menu-profil-pembeli">
                        <summary aria-label="Menu profil" title="Menu profil">⌄</summary>
                        <div class="profil-panel">
                            <strong>{{ auth('pembeli')->user()->nama_pembeli }}</strong>
                            <small class="redup">{{ auth('pembeli')->user()->email }}</small>
                            <small class="redup">{{ auth('pembeli')->user()->no_hp }}</small>
                            <hr>
                            <a href="{{ route('profil') }}">Profil saya</a>
                            <form method="post" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="tautan profil-keluar">Keluar</button>
                            </form>
                        </div>
                    </details>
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
@auth('pembeli')
@push('skrip')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const menuProfil = document.getElementById('menu-profil-pembeli');
        if (!menuProfil) return;

        document.addEventListener('click', function (event) {
            if (!menuProfil.contains(event.target)) {
                menuProfil.open = false;
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                menuProfil.open = false;
                menuProfil.querySelector('summary')?.focus();
            }
        });
    });
</script>
@endpush
@endauth
@stack('skrip')
</body>
</html>
