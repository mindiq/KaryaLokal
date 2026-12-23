@extends('layouts.app')
@section('judul', 'Banner')
@section('isi')
<h1>Banner beranda</h1>
<p class="redup">Banner aktif akan tampil sesuai urutan dan jadwal yang ditentukan.</p>
@if ($schemaBannerLegacy)
    <p class="pesan" role="status">
        Mode kompatibilitas database lama aktif. Banner dapat ditambah, diubah, diaktifkan, disembunyikan, dan dihapus. Urutan mengikuti ID; jadwal dan pengurutan manual memerlukan upgrade SQL.
    </p>
@elseif (! $schemaBannerLengkap)
    <p class="pesan gagal" role="alert">
        Skema banner tidak kompatibel. Halaman ditampilkan dalam mode baca saja.
    </p>
@endif

@forelse ($banner as $b)
    <article class="panel">
        <div class="dua">
            <div>
                <x-foto class="banner-admin-pratinjau" :path="$b->gambar" :alt="$b->judul" />
                <h2>{{ $b->judul }}</h2>
                <p>{{ $b->subjudul }}</p>
            </div>
            <div>
                <p>Urutan: {{ $schemaBannerLegacy ? 'Otomatis (ID)' : $b->urutan }}</p>
                <p>Status: <span class="status {{ $b->aktif ? 'aktif' : 'nonaktif' }}">{{ $b->aktif ? 'Aktif' : 'Disembunyikan' }}</span></p>
                @unless ($schemaBannerLegacy)
                    <p>Mulai: {{ $b->tanggal_mulai?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</p>
                    <p>Selesai: {{ $b->tanggal_selesai?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</p>
                @endunless
                @if ($schemaBannerLengkap || $schemaBannerLegacy)
                    <div class="aksi">
                        <details>
                            <summary class="tombol garis">Ubah</summary>
                            @include('admin.partials.form-banner', ['b' => $b, 'schemaBannerLegacy' => $schemaBannerLegacy])
                        </details>
                        <form method="post" action="{{ route('admin.banner.toggle', $b) }}">
                            @csrf
                            <button class="tombol garis" type="submit">{{ $b->aktif ? 'Sembunyikan' : 'Aktifkan' }}</button>
                        </form>
                        <form method="post" action="{{ route('admin.banner.destroy', $b) }}">
                            @csrf
                            @method('delete')
                            <button class="tombol bahaya" type="submit">Hapus</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </article>
@empty
    <p class="panel">Belum ada banner.</p>
@endforelse

@if ($schemaBannerLengkap || $schemaBannerLegacy)
    <h2>Tambah banner</h2>
    @include('admin.partials.form-banner', ['b' => null, 'schemaBannerLegacy' => $schemaBannerLegacy])
@endif
@endsection
