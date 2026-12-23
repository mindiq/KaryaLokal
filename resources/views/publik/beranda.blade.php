@extends('layouts.app')
@section('isi')
@if ($dataBerandaGagal)
    <p class="pesan gagal" role="alert">
        Sebagian data katalog sementara tidak dapat dimuat. Data yang berhasil dibaca tetap ditampilkan.
    </p>
@endif
@if ($banner->isEmpty())
    <section class="banner">
        <div>
            <h1>Hadiah kecil. Cerita yang berarti.</h1>
            <p>Temukan buket, hampers, dan kerajinan pilihan UMKM lokal. Untuk merayakan mereka yang istimewa.</p>
            <a class="tombol" href="{{ route('katalog') }}">Temukan hadiah</a>
        </div>
        <span class="foto kosong" role="img" aria-label="Hadiah dari UMKM lokal">Hadiah dari UMKM lokal</span>
    </section>
@elseif ($banner->count() === 1)
    @php($item = $banner->first())
    <section class="banner">
        <div>
            <h1>{{ $item->judul }}</h1>
            <p>{{ $item->subjudul }}</p>
            <a class="tombol" href="{{ $item->tautan_tombol }}">{{ $item->teks_tombol }}</a>
        </div>
        <x-foto :path="$item->gambar" :alt="$item->judul" />
    </section>
@else
    <div class="banner-carousel" data-banner-carousel>
        @foreach ($banner as $indeks => $item)
            <section class="banner banner-slide" data-banner-slide @if ($indeks > 0) hidden @endif aria-hidden="{{ $indeks > 0 ? 'true' : 'false' }}">
                <div>
                    <h1>{{ $item->judul }}</h1>
                    <p>{{ $item->subjudul }}</p>
                    <a class="tombol" href="{{ $item->tautan_tombol }}">{{ $item->teks_tombol }}</a>
                </div>
                <x-foto :path="$item->gambar" :alt="$item->judul" />
            </section>
        @endforeach
        @if ($banner->count() > 1)
            <div class="banner-carousel-kontrol" aria-label="Kontrol banner">
                <button class="banner-carousel-panah" type="button" data-banner-prev aria-label="Banner sebelumnya">&larr;</button>
                <div class="banner-carousel-titik">
                    @foreach ($banner as $indeks => $item)
                        <button type="button" data-banner-dot="{{ $indeks }}" aria-label="Tampilkan banner {{ $indeks + 1 }}" aria-current="{{ $indeks === 0 ? 'true' : 'false' }}"></button>
                    @endforeach
                </div>
                <button class="banner-carousel-panah" type="button" data-banner-next aria-label="Banner berikutnya">&rarr;</button>
            </div>
            @push('skrip')
                <script>
                    (function () {
                        const carousel = document.querySelector('[data-banner-carousel]');
                        if (!carousel) return;

                        const slides = Array.from(carousel.querySelectorAll('[data-banner-slide]'));
                        const dots = Array.from(carousel.querySelectorAll('[data-banner-dot]'));
                        let current = 0;
                        let timer;

                        function show(index) {
                            current = (index + slides.length) % slides.length;
                            slides.forEach(function (slide, slideIndex) {
                                slide.hidden = slideIndex !== current;
                                slide.setAttribute('aria-hidden', slideIndex === current ? 'false' : 'true');
                            });
                            dots.forEach(function (dot, dotIndex) {
                                dot.setAttribute('aria-current', dotIndex === current ? 'true' : 'false');
                            });
                        }

                        function restart() {
                            window.clearInterval(timer);
                            timer = window.setInterval(function () {
                                show(current + 1);
                            }, 5000);
                        }

                        carousel.querySelector('[data-banner-prev]').addEventListener('click', function () {
                            show(current - 1);
                            restart();
                        });
                        carousel.querySelector('[data-banner-next]').addEventListener('click', function () {
                            show(current + 1);
                            restart();
                        });
                        dots.forEach(function (dot) {
                            dot.addEventListener('click', function () {
                                show(Number(dot.dataset.bannerDot));
                                restart();
                            });
                        });
                        restart();
                    })();
                </script>
            @endpush
        @endif
    </div>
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
