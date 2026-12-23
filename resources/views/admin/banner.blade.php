@extends('layouts.app')
@section('judul', 'Banner')
@section('isi')
<h1>Banner beranda</h1>
<p class="redup">Beranda menampilkan banner “Dipublikasikan” yang terakhir disimpan.</p>
@foreach ($banner->push(new \App\Models\Banner) as $b)
    <div class="panel">
        <h2>{{ $b->exists ? $b->judul : 'Banner baru' }}</h2>
        @if ($b->exists)
            <div>
                <strong>Gambar saat ini</strong>
                <x-foto class="banner-admin-pratinjau" :path="$b->gambar" :alt="$b->judul" />
                <p class="redup">Jika preview hanya menampilkan placeholder, gambar tidak dapat diakses. Unggah gambar baru untuk menggantinya.</p>
            </div>
        @endif
        <form method="post" enctype="multipart/form-data" action="{{ $b->exists ? route('admin.banner.update', $b) : route('admin.banner.store') }}">
            @csrf @if ($b->exists) @method('put') @endif
            <label>Judul <input name="judul" value="{{ $b->judul }}" required></label>
            <label>Teks <textarea name="teks" required>{{ $b->teks }}</textarea></label>
            <label>Teks tombol <input name="teks_cta" value="{{ $b->teks_cta }}" required></label>
            <label>Tautan tombol <input name="url_cta" value="{{ $b->url_cta ?? '/katalog' }}" required></label>
            <label>Gambar <input type="file" name="gambar" accept=".jpg,.jpeg,.png" @required(! $b->exists)>@if ($b->exists)<small>Kosongkan untuk mempertahankan gambar saat ini.</small>@endif</label>
            <label>Status <select name="status"><option>Draft</option><option @selected($b->status === 'Dipublikasikan')>Dipublikasikan</option></select></label>
            <button class="tombol">Simpan</button>
        </form>
        @if ($b->exists)<form method="post" action="{{ route('admin.banner.destroy', $b) }}">@csrf @method('delete')<button class="tautan">Hapus banner</button></form>@endif
    </div>
@endforeach
@endsection
