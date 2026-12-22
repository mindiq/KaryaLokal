@extends('layouts.app')
@section('judul', $produk->nama_produk)
@section('isi')
@php
    $galeriProduk = $produk->fotos
        ->pluck('file_foto')
        ->filter(function ($path) {
            if (str_starts_with((string) $path, 'http://')
                || str_starts_with((string) $path, 'https://')
                || str_starts_with((string) $path, 'data:image/')) {
                return true;
            }
            return is_string($path) && is_file(public_path(ltrim($path, '/')));
        })
        ->unique()
        ->values();
@endphp
<article class="dua">
    <div>
        <div class="produk-carousel" id="produk-carousel" aria-label="Galeri foto {{ $produk->nama_produk }}">
            <div class="produk-carousel-track">
                @foreach ($galeriProduk as $foto)
                    <div class="produk-carousel-slide" aria-label="Foto {{ $loop->iteration }} dari {{ $galeriProduk->count() }}">
                        <x-foto :path="$foto" :alt="'Foto '.$loop->iteration.' '.$produk->nama_produk" />
                    </div>
                @endforeach
            </div>
            @if ($galeriProduk->count() > 1)
                <button type="button" class="produk-carousel-panah produk-carousel-sebelumnya" aria-label="Foto sebelumnya">&#8249;</button>
                <button type="button" class="produk-carousel-panah produk-carousel-berikutnya" aria-label="Foto berikutnya">&#8250;</button>
                <div class="produk-carousel-indikator" aria-label="Pilih foto">
                    @foreach ($galeriProduk as $foto)
                        <button type="button" class="produk-carousel-titik" aria-label="Tampilkan foto {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif></button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    <div>
        <p class="redup">{{ $produk->kategori->nama_kategori }}</p>
        <h1>{{ $produk->nama_produk }}</h1>
        <p class="harga besar"><x-rupiah :n="$produk->harga" /></p>
        <p>{{ $produk->deskripsi }}</p>
        <p>Stok: {{ $produk->stok }}</p>
        @if ($produk->stok > 0)
            @auth('pembeli')
                <form method="post" action="{{ route('keranjang.tambah', $produk) }}" class="saring">
                    @csrf
                    <input type="number" name="jumlah" value="1" min="1" max="{{ $produk->stok }}" aria-label="Jumlah">
                    <button class="tombol garis">Masukkan keranjang</button>
                    <button class="tombol" name="beli" value="1">Beli sekarang</button>
                </form>
            @else
                <a class="tombol" href="{{ route('login') }}">Masuk untuk membeli</a>
            @endauth
        @else
            <p><strong>Stok habis.</strong></p>
        @endif
        <p class="panel">Dibuat oleh <a href="{{ route('toko', $produk->klien) }}">{{ $produk->klien->nama_toko }}</a>, {{ $produk->klien->kota }} ·
            <a href="https://wa.me/{{ $produk->klien->nomorWa() }}" target="_blank" rel="noopener">Tanya lewat WhatsApp</a></p>
    </div>
</article>
<h2>Ulasan pembeli</h2>
@forelse ($produk->ulasan as $u)
    <div class="panel"><strong>{{ $u->nama_pembeli }}</strong> <span class="bintang">{{ str_repeat('★', $u->rating) }}</span><p>{{ $u->komentar }}</p></div>
@empty
    <p>Belum ada ulasan.</p>
@endforelse
@push('skrip')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const carousel = document.getElementById('produk-carousel');
        if (!carousel) return;

        const track = carousel.querySelector('.produk-carousel-track');
        const slides = Array.from(carousel.querySelectorAll('.produk-carousel-slide'));
        const dots = Array.from(carousel.querySelectorAll('.produk-carousel-titik'));
        const previous = carousel.querySelector('.produk-carousel-sebelumnya');
        const next = carousel.querySelector('.produk-carousel-berikutnya');

        if (!track || slides.length < 2) return;

        let index = 0;
        let timer = null;
        let touchStartX = 0;

        function tampilkan(indeks) {
            index = (indeks + slides.length) % slides.length;
            track.style.transform = `translateX(-${index * 100}%)`;
            slides.forEach((slide, urutan) => slide.setAttribute('aria-hidden', urutan === index ? 'false' : 'true'));
            dots.forEach((dot, urutan) => {
                if (urutan === index) {
                    dot.setAttribute('aria-current', 'true');
                } else {
                    dot.removeAttribute('aria-current');
                }
            });
        }

        function mulaiOtomatis() {
            clearInterval(timer);
            timer = setInterval(() => tampilkan(index + 1), 5000);
        }

        previous?.addEventListener('click', () => {
            tampilkan(index - 1);
            mulaiOtomatis();
        });
        next?.addEventListener('click', () => {
            tampilkan(index + 1);
            mulaiOtomatis();
        });
        dots.forEach((dot, urutan) => dot.addEventListener('click', () => {
            tampilkan(urutan);
            mulaiOtomatis();
        }));

        carousel.addEventListener('mouseenter', () => clearInterval(timer));
        carousel.addEventListener('mouseleave', mulaiOtomatis);
        carousel.addEventListener('touchstart', event => {
            touchStartX = event.changedTouches[0].clientX;
        }, { passive: true });
        carousel.addEventListener('touchend', event => {
            const jarak = event.changedTouches[0].clientX - touchStartX;
            if (Math.abs(jarak) > 40) {
                tampilkan(index + (jarak < 0 ? 1 : -1));
                mulaiOtomatis();
            }
        }, { passive: true });

        tampilkan(0);
        mulaiOtomatis();
    });
</script>
@endpush
@endsection
