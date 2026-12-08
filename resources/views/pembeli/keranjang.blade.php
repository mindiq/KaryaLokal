@extends('layouts.app')
@section('judul', 'Keranjang')
@section('isi')
<h1>Keranjang</h1>
@forelse ($items as $item)
    <div class="panel baris">
        <x-foto class="kecil" :path="$item->produk->foto" :alt="$item->produk->nama_produk" />
        <div class="isi">
            <strong>{{ $item->produk->nama_produk }}</strong><br>
            <span class="redup">{{ $item->produk->klien->nama_toko }}</span> · <x-rupiah :n="$item->produk->harga" />
            @unless ($item->tersedia())<br><span class="status ditolak">Tidak tersedia / stok kurang</span>@endunless
        </div>
        <form method="post" action="{{ route('keranjang.ubah', $item) }}" class="saring">
            @csrf @method('patch')
            <label class="centang"><input type="checkbox" name="dipilih" value="1" @checked($item->dipilih)> Pilih</label>
            <input type="number" name="jumlah" value="{{ $item->jumlah }}" min="1" max="{{ $item->produk->stok }}" aria-label="Jumlah">
            <button class="tombol garis">Simpan</button>
        </form>
        <form method="post" action="{{ route('keranjang.hapus', $item) }}">@csrf @method('delete')<button class="tautan">Hapus</button></form>
    </div>
@empty
    <p>Keranjang masih kosong. <a href="{{ route('katalog') }}">Lihat katalog</a></p>
@endforelse
@if ($dipilih->isNotEmpty())
    <p class="harga">Subtotal dipilih: <x-rupiah :n="$dipilih->sum(fn ($i) => $i->produk->harga * $i->jumlah)" /></p>
    <a class="tombol" href="{{ route('checkout') }}">Checkout</a>
@endif
@endsection
