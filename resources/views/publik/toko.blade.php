@extends('layouts.app')
@section('judul', $klien->nama_toko)
@section('isi')
<section class="panel">
    @if ($klien->logo_toko)<x-foto class="logo" :path="$klien->logo_toko" :alt="$klien->nama_toko" />@endif
    <h1>{{ $klien->nama_toko }}</h1>
    <p>{{ $klien->deskripsi_usaha }}</p>
    <p class="redup">{{ collect([$klien->alamat_usaha, $klien->kota, $klien->provinsi])->filter()->unique()->join(', ') }}
        @if ($klien->tahun_berdiri) · Sejak {{ $klien->tahun_berdiri }} @endif
        @if ($klien->jam_buka) · {{ $klien->hari_operasional }} {{ substr($klien->jam_buka, 0, 5) }}–{{ substr($klien->jam_tutup, 0, 5) }} @endif
    </p>
    <a class="tombol garis" href="https://wa.me/{{ $klien->nomorWa() }}" target="_blank" rel="noopener">WhatsApp</a>
</section>
<div class="grid">@foreach ($produk as $p)<x-kartu :p="$p" />@endforeach</div>
@endsection
