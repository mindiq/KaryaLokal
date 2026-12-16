@extends('layouts.app')
@section('judul', $pesanan->kode_pesanan)
@section('isi')
@php($bayar = $pesanan->pembayaran)
<h1>Pesanan {{ $pesanan->kode_pesanan }}</h1>
<p><x-status :s="$pesanan->status_pesanan" /> <x-status :s="$bayar->status_bayar" /></p>
<div class="dua">
    <section class="panel">
        <p><strong>{{ $pesanan->nama_produk }}</strong> × {{ $pesanan->jumlah }}<br><span class="redup">{{ $pesanan->produk->klien->nama_toko }}</span></p>
        <p>Harga satuan <x-rupiah :n="$pesanan->harga_satuan" /><br>Ongkir <x-rupiah :n="$pesanan->ongkir" /></p>
        <p class="harga besar">Total <x-rupiah :n="$pesanan->total_harga" /></p>
        <p>{{ $pesanan->nama_penerima }} · {{ $pesanan->no_hp_penerima }}<br>{{ $pesanan->alamat }}, {{ $pesanan->kota_kecamatan }} {{ $pesanan->kode_pos }}</p>
        @if ($pesanan->catatan_hadiah)<p><em>“{{ $pesanan->catatan_hadiah }}”</em></p>@endif
    </section>
    <section class="panel">
        @if ($bayar->metode_bayar === 'Midtrans' && $bayar->status_bayar === 'Belum Dibayar')
            <h2>Pembayaran: Midtrans</h2>
            <p>Bayar dengan QRIS, Virtual Account bank, atau e-wallet.</p>
            @if ($pesanan->batas_bayar)<p class="redup">Bayar sebelum {{ $pesanan->batas_bayar->format('d-m-Y H:i') }} WIB</p>@endif
            <button type="button" class="tombol" id="bayar-midtrans">Bayar sekarang</button>
        @elseif (in_array($bayar->status_bayar, ['Belum Dibayar', 'Bukti Ditolak']))
            <h2>Pembayaran: {{ $bayar->metode_bayar }}</h2>
            @if ($bayar->alasan_tolak)<p class="pesan gagal">Bukti ditolak: {{ $bayar->alasan_tolak }}</p>@endif
            @if ($bayar->metode_bayar === 'QRIS')
                <x-foto :path="config('karyalokal.qris')" alt="Gambar QRIS belum dipasang" />
            @else
                <p>{{ config('karyalokal.rekening') }}</p>
            @endif
            @if ($pesanan->batas_bayar)<p class="redup">Bayar sebelum {{ $pesanan->batas_bayar->format('d-m-Y H:i') }} WIB</p>@endif
            <form method="post" action="{{ route('pesanan.bukti', $pesanan) }}" enctype="multipart/form-data">
                @csrf
                <label>Bukti pembayaran (JPG/PNG/PDF, maks. 5 MB) <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></label>
                <button class="tombol">Unggah bukti</button>
            </form>
        @elseif ($bayar->status_bayar === 'Menunggu Verifikasi')
            <p>Bukti Anda sedang diperiksa admin.</p>
        @elseif ($pesanan->status_pesanan === 'Diproses')
            <p>Pembayaran sah. Penjual sedang menyiapkan pesanan Anda.</p>
            <form method="post" action="{{ route('pesanan.diterima', $pesanan) }}">@csrf<button class="tombol">Pesanan sudah diterima</button></form>
        @elseif ($pesanan->ulasan)
            <h2>Ulasan Anda</h2>
            <p class="bintang">{{ str_repeat('★', $pesanan->ulasan->rating) }}</p><p>{{ $pesanan->ulasan->komentar }}</p>
        @else
            <h2>Beri ulasan</h2>
            <form method="post" action="{{ route('pesanan.ulas', $pesanan) }}">
                @csrf
                <label>Rating <select name="rating">@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} bintang</option>@endfor</select></label>
                <label>Komentar (minimal 10 karakter) <textarea name="komentar" minlength="10" maxlength="500" required>{{ old('komentar') }}</textarea></label>
                <button class="tombol">Kirim ulasan</button>
            </form>
        @endif
    </section>
</div>
@push('skrip')
@if ($bayar->metode_bayar === 'Midtrans' && $bayar->status_bayar === 'Belum Dibayar')
<script src="{{ config('midtrans.production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
document.getElementById('bayar-midtrans').addEventListener('click', async () => {
    const h = {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'};
    const r = await fetch('{{ route('pesanan.midtrans', $pesanan) }}', {method: 'POST', headers: h});
    if (!r.ok) { alert('Gagal menghubungi Midtrans. Coba lagi.'); return; }
    const {token} = await r.json();
    const selesai = async () => {
        await fetch('{{ route('pesanan.midtrans.cek', $pesanan) }}', {method: 'POST', headers: h});
        location.reload();
    };
    window.snap.pay(token, {onSuccess: selesai, onPending: selesai, onClose: selesai});
});
</script>
@endif
@endpush
@endsection
