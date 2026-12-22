@extends('layouts.app')
@section('judul', 'Checkout')
@section('isi')
<h1>Checkout</h1>
<div class="dua">
    <form method="post" action="{{ route('checkout.simpan') }}" class="panel">
        @csrf
        @php
            $pilihanAwal = old('pilihan_alamat', $alamatUtama ? 'utama' : '');
            $namaAwal = old('nama_penerima', $pembeli->nama_pembeli);
            $hpAwal = old('no_hp_penerima', $pembeli->no_hp);
            $alamatAwal = old('alamat', $alamatUtama['alamat'] ?? '');
            $kotaAwal = old('kota_kecamatan', $alamatUtama['kota_kecamatan'] ?? '');
            $kodeAwal = old('kode_pos', $alamatUtama['kode_pos'] ?? '');
        @endphp

        <fieldset class="pilihan-alamat">
            <legend>Pilih alamat</legend>
            @if ($alamatUtama)
                <label class="centang pilihan-alamat-item">
                    <input type="radio" name="pilihan_alamat" value="utama"
                           data-nama="{{ $pembeli->nama_pembeli }}"
                           data-hp="{{ $pembeli->no_hp }}"
                           data-alamat="{{ $alamatUtama['alamat'] }}"
                           data-kota="{{ $alamatUtama['kota_kecamatan'] }}"
                           data-pos="{{ $alamatUtama['kode_pos'] }}"
                           @checked($pilihanAwal === 'utama')>
                    <span>Alamat utama <span class="lencana">Utama</span></span>
                </label>
            @endif

            @foreach ($alamatSebelumnya as $i => $alamat)
                <label class="centang pilihan-alamat-item">
                    <input type="radio" name="pilihan_alamat" value="sebelumnya-{{ $i }}"
                           data-nama="{{ $alamat->nama_penerima }}"
                           data-hp="{{ $alamat->no_hp_penerima }}"
                           data-alamat="{{ $alamat->alamat }}"
                           data-kota="{{ $alamat->kota_kecamatan }}"
                           data-pos="{{ $alamat->kode_pos }}"
                           @checked($pilihanAwal === 'sebelumnya-'.$i)>
                    <span>
                        {{ $alamat->alamat }}, {{ $alamat->kota_kecamatan }} {{ $alamat->kode_pos }}
                        <small class="redup">{{ $alamat->nama_penerima }} · {{ $alamat->no_hp_penerima }}</small>
                    </span>
                </label>
            @endforeach

            <label class="centang pilihan-alamat-item">
                <input type="radio" name="pilihan_alamat" value="lain"
                       data-nama="{{ $pembeli->nama_pembeli }}"
                       data-hp="{{ $pembeli->no_hp }}"
                       data-alamat=""
                       data-kota=""
                       data-pos=""
                       @checked($pilihanAwal === 'lain')>
                <span>Gunakan alamat lain</span>
            </label>

            <label class="centang" id="pilihan-simpan-utama" @if ($pilihanAwal !== 'lain') style="display:none" @endif>
                <input type="checkbox" name="simpan_utama" value="1" @checked(old('simpan_utama'))>
                Jadikan alamat utama di profil
            </label>
        </fieldset>

        @if (! $alamatUtama)
            <p class="redup">
                Belum ada alamat utama.
                <a href="{{ route('profil') }}">Isi alamat utama di profil</a>
            </p>
        @endif

        <label>Nama penerima <input name="nama_penerima" value="{{ $namaAwal }}" required></label>
        <label>Nomor HP penerima <input name="no_hp_penerima" value="{{ $hpAwal }}" required></label>
        <label>Alamat <textarea name="alamat" required>{{ $alamatAwal }}</textarea></label>
        <label>Kota / kecamatan <input name="kota_kecamatan" value="{{ $kotaAwal }}" required></label>
        <label>Kode pos <input name="kode_pos" value="{{ $kodeAwal }}" inputmode="numeric" required></label>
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
@push('skrip')
<script>
    document.querySelectorAll('input[name="pilihan_alamat"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (!this.checked) return;

            document.querySelector('[name="nama_penerima"]').value = this.dataset.nama || '';
            document.querySelector('[name="no_hp_penerima"]').value = this.dataset.hp || '';
            document.querySelector('[name="alamat"]').value = this.dataset.alamat || '';
            document.querySelector('[name="kota_kecamatan"]').value = this.dataset.kota || '';
            document.querySelector('[name="kode_pos"]').value = this.dataset.pos || '';

            const simpanUtama = document.getElementById('pilihan-simpan-utama');
            if (simpanUtama) {
                simpanUtama.style.display = this.value === 'lain' ? 'flex' : 'none';
                if (this.value !== 'lain') {
                    simpanUtama.querySelector('input').checked = false;
                }
            }
        });
    });

    const pilihanTerpilih = document.querySelector('input[name="pilihan_alamat"]:checked');
    if (pilihanTerpilih) {
        pilihanTerpilih.dispatchEvent(new Event('change'));
    }
</script>
@endpush
@endsection
