@extends('layouts.app')
@section('judul', 'Periksa bukti')
@section('isi')
<h1>{{ $bayar->pesanan->kode_pesanan }}</h1>
<p><x-status :s="$bayar->status_bayar" /> {{ $bayar->pesanan->nama_pembeli }} · {{ $bayar->metode_bayar }}</p>
<p class="harga besar">Total tagihan <x-rupiah :n="$bayar->pesanan->total_harga" /></p>
@if ($adaBerkas)
    <p><a class="tombol garis" href="{{ route('admin.pembayaran.bukti', $bayar) }}" target="_blank">Buka bukti transfer</a></p>
@else
    <p class="pesan">Berkas bukti tidak tersedia (data contoh hanya berisi nama berkas).</p>
@endif
@if ($bayar->status_bayar === 'Menunggu Verifikasi')
<div class="dua">
    <form method="post" action="{{ route('admin.pembayaran.setujui', $bayar) }}" class="panel">
        @csrf
        <label>Nominal pada bukti (Rp) <input type="number" name="nominal_bukti" value="{{ old('nominal_bukti') }}" required></label>
        <label class="centang"><input type="checkbox" name="cek_nominal" value="1"> Nominal sesuai</label>
        <label class="centang"><input type="checkbox" name="cek_referensi" value="1"> Referensi sesuai</label>
        <label class="centang"><input type="checkbox" name="cek_terbaca" value="1"> Bukti terbaca jelas</label>
        <button class="tombol">Verifikasi pembayaran</button>
    </form>
    <form method="post" action="{{ route('admin.pembayaran.tolak', $bayar) }}" class="panel">
        @csrf<label>Alasan penolakan <textarea name="alasan_tolak" required></textarea></label><button class="tombol bahaya">Tolak bukti</button>
    </form>
</div>
@endif
@endsection
