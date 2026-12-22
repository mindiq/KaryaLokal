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
        @if ($bayar->status_bayar === 'Terverifikasi')
            <div class="pesan sukses">
                <strong>Pembayaran berhasil</strong>
                <p>Jenis pembayaran: {{ $bayar->jenis_pembayaran ?? $bayar->metode_bayar }}</p>
                <p>Waktu pembayaran: {{ $bayar->waktu_bayar?->format('d-m-Y H:i') ?? 'Tidak tercatat' }}</p>
                @if ($pesanan->status_pesanan === 'Diproses')
                    <p>Penjual sedang menyiapkan pesanan Anda.</p>
                @endif
            </div>
        @endif
        @if ($bayar->metode_bayar === 'Midtrans' && $bayar->status_bayar === 'Belum Dibayar')
            <h2>Pembayaran: Midtrans</h2>
            <p>Bayar dengan QRIS, Virtual Account bank, atau e-wallet.</p>
            @if ($pesanan->batas_bayar)<p class="redup">Bayar sebelum {{ $pesanan->batas_bayar->format('d-m-Y H:i') }} WIB</p>@endif
            <button type="button" class="tombol" id="bayar-midtrans">Bayar sekarang</button>
            <button type="button" class="tombol garis" id="cek-midtrans">Periksa status pembayaran</button>
            <p class="redup">Jangan bayar lebih dari sekali untuk pesanan yang sama.</p>
            <div class="pesan" id="status-midtrans" role="status" aria-live="polite" hidden></div>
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
const h = {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'};
const cekUrl = '{{ route('pesanan.midtrans.cek', $pesanan) }}';
const statusBox = document.getElementById('status-midtrans');
let pengecekanBerjalan = false;

async function cekMidtrans() {
    if (pengecekanBerjalan) return false;
    pengecekanBerjalan = true;

    try {
        const r = await fetch(cekUrl, {method: 'POST', headers: h});
        const data = await r.json();
        statusBox.hidden = false;
        statusBox.textContent = [
            data.pesan || 'Status pembayaran berhasil diperiksa.',
            data.midtrans_status ? `Status Midtrans: ${data.midtrans_status}` : ''
        ].filter(Boolean).join(' · ');

        if (data.status === 'Terverifikasi') {
            location.reload();
            return true;
        }

        return false;
    } catch (e) {
        statusBox.hidden = false;
        statusBox.textContent = 'Gagal memeriksa status pembayaran. Coba lagi.';
        return false;
    } finally {
        pengecekanBerjalan = false;
    }
}

document.getElementById('cek-midtrans').addEventListener('click', async () => {
    const tombolCek = document.getElementById('cek-midtrans');
    tombolCek.disabled = true;
    try {
        await cekMidtrans();
    } finally {
        tombolCek.disabled = false;
    }
});

document.getElementById('bayar-midtrans').addEventListener('click', async () => {
    const tombol = document.getElementById('bayar-midtrans');
    tombol.disabled = true;
    tombol.textContent = 'Memuat pembayaran...';

    try {
        const r = await fetch('{{ route('pesanan.midtrans', $pesanan) }}', {method: 'POST', headers: h});
        const hasil = await r.json();

        if (hasil.lunas) {
            location.reload();
            return;
        }
        if (!r.ok || !hasil.token) {
            statusBox.hidden = false;
            statusBox.textContent = hasil.pesan || 'Gagal menghubungi Midtrans. Coba lagi.';
            tombol.disabled = false;
            tombol.textContent = 'Bayar sekarang';
            return;
        }

        tombol.textContent = 'Pembayaran dibuka';
        window.snap.pay(hasil.token, {
            onSuccess: () => cekMidtrans(),
            onPending: () => cekMidtrans(),
            onError: () => cekMidtrans(),
            onClose: () => {
                tombol.disabled = false;
                tombol.textContent = 'Bayar sekarang';
                cekMidtrans();
            }
        });
    } catch (e) {
        statusBox.hidden = false;
        statusBox.textContent = 'Gagal menghubungi Midtrans. Coba lagi.';
        tombol.disabled = false;
        tombol.textContent = 'Bayar sekarang';
    }
});

const url = new URL(window.location.href);
if (url.searchParams.get('bayar') === '1') {
    url.searchParams.delete('bayar');
    history.replaceState({}, '', url);
    document.getElementById('bayar-midtrans').click();
}

let percobaan = 0;
const polling = setInterval(async () => {
    percobaan++;
    if (await cekMidtrans() || percobaan >= 24) {
        clearInterval(polling);
    }
}, 5000);
</script>
@endif
@endpush
@endsection
