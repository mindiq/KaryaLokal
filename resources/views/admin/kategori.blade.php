@extends('layouts.app')
@section('judul', 'Kategori')
@section('isi')
<h1>Kategori</h1>
<form method="post" action="{{ route('admin.kategori.store') }}" class="panel saring">
    @csrf<input name="nama_kategori" placeholder="Nama kategori" aria-label="Nama kategori" required>
    <input name="deskripsi" placeholder="Deskripsi" aria-label="Deskripsi" required><button class="tombol">Tambah</button>
</form>
@foreach ($kategori as $k)
    <div class="panel baris">
        <form method="post" action="{{ route('admin.kategori.update', $k) }}" class="saring isi">
            @csrf @method('put')
            <input name="nama_kategori" value="{{ $k->nama_kategori }}" aria-label="Nama kategori" required>
            <input name="deskripsi" value="{{ $k->deskripsi }}" aria-label="Deskripsi" required>
            <button class="tombol garis">Simpan</button>
        </form>
        <span class="redup">{{ $k->produk_count }} produk</span>
        <form method="post" action="{{ route('admin.kategori.destroy', $k) }}">@csrf @method('delete')<button class="tautan" @disabled($k->produk_count)>Hapus</button></form>
    </div>
@endforeach
@endsection
