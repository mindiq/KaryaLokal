@extends('layouts.app')
@section('judul', 'Banner')
@section('isi')
<h1>Banner beranda</h1>
<p class="redup">Banner aktif akan tampil sesuai urutan dan jadwal yang ditentukan.</p>

@forelse ($banner as $b)
    <article class="panel">
        <div class="dua">
            <div>
                <x-foto class="banner-admin-pratinjau" :path="$b->gambar" :alt="$b->judul" />
                <h2>{{ $b->judul }}</h2>
                <p>{{ $b->subjudul }}</p>
            </div>
            <div>
                <p>Urutan: {{ $b->urutan }}</p>
                <p>Status: <span class="status {{ $b->aktif ? 'aktif' : 'nonaktif' }}">{{ $b->aktif ? 'Aktif' : 'Disembunyikan' }}</span></p>
                <p>Mulai: {{ $b->tanggal_mulai?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</p>
                <p>Selesai: {{ $b->tanggal_selesai?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</p>
                <div class="aksi">
                    <details>
                        <summary class="tombol garis">Ubah</summary>
                        @include('admin.partials.form-banner', ['b' => $b])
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
            </div>
        </div>
    </article>
@empty
    <p class="panel">Belum ada banner.</p>
@endforelse

<h2>Tambah banner</h2>
@include('admin.partials.form-banner', ['b' => null])
@endsection
