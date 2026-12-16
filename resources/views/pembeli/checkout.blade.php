@extends('layouts.app')
@section('judul', 'Checkout')
@section('isi')
<h1>Checkout</h1>
<div class="dua">
    <form method="post" action="{{ route('checkout.simpan') }}" class="panel">
        @csrf
        <label>Nama penerima <input name="nama_penerima" value="{{ old('nama_penerima', $pembeli->nama_pembeli) }}" required></label>
        <label>Nomor HP penerima <input name="no_hp_penerima" value="{{ old('no_hp_penerima', $pembeli->no_hp) }}" required></label>
        <label>Alamat <textarea name="alamat" required>{{ old('alamat') }}</textarea></label>
        <label>Kota / kecamatan <input name="kota_kecamatan" value="{{ old('kota_kecamatan') }}" required></label>
        <label>Kode pos <input name="kode_pos" value="{{ old('kode_pos') }}" inputmode="numeric" required></label>
        <label>Kartu ucapan (opsional) <textarea name="catatan_hadiah" maxlength="250">{{ old('catatan_hadiah') }}</textarea></label>
        <label>Metode pembayaran
            <select name="metode_bayar">
                <option value="Midtrans" @selected(old('metode_bayar', 'Midtrans') === 'Midtrans')>Midtrans (QRIS, Virtual Account, e-wallet)</option>
                <option value="Transfer Bank" @selected(old('metode_bayar') === 'Transfer Bank')>Transfer Bank</option>
                <option value="QRIS" @selected(old('metode_bayar') === 'QRIS')>QRIS</option>
            </select>
        </label>
        <button class="tombol">Buat pesanan</button>
    </form>
    <aside class="panel">
        <h2>Ringkasan</h2>
        @php($ongkir = config('karyalokal.ongkir'))
        @foreach ($items as $i)
            <p>{{ $i->produk->nama_produk }} × {{ $i->jumlah }}<br>
                <x-rupiah :n="$i->produk->harga * $i->jumlah" /> + ongkir <x-rupiah :n="$ongkir" /></p>
        @endforeach
        <p class="harga besar">Total <x-rupiah :n="$items->sum(fn ($i) => $i->produk->harga * $i->jumlah + $ongkir)" /></p>
        <p class="redup">{{ config('karyalokal.metode_kirim') }}. Setiap produk menjadi satu pesanan dengan pembayaran sendiri.</p>
    </aside>
</div>
@endsection
