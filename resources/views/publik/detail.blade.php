@extends('layouts.app')
@section('judul', $produk->nama_produk)
@section('isi')
<article class="dua">
    <div>
        <x-foto id="utama" :path="$produk->foto" :alt="$produk->nama_produk" />
        @if ($produk->fotos->count() > 1)
            <div class="galeri">@foreach ($produk->fotos as $f)<x-foto :path="$f->file_foto" :alt="'Foto '.$loop->iteration" />@endforeach</div>
        @endif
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
@endsection
