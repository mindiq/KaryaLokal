
@extends('layouts.app')
@section('judul', $produk->nama_produk)
@section('isi')

<h1>{{ $produk->nama_produk }}</h1>

<p>
    <x-status :s="$produk->status_produk" />
    {{ $produk->klien->nama_toko }}
    · {{ $produk->kategori->nama_kategori }}
</p>

<div class="dua">
    <div class="galeri besar">
        @foreach ($produk->fotos as $f)
            <x-foto :path="$f->file_foto" :alt="'Foto '.$loop->iteration" />
        @endforeach
    </div>

    <div>
        <p class="harga besar">
            <x-rupiah :n="$produk->harga" />
        </p>

        <p>{{ $produk->deskripsi }}</p>
        <p>Stok: {{ $produk->stok }}</p>

        @if ($produk->status_produk === 'Pending')
            <form method="post"
                  action="{{ route('admin.produk.setujui', $produk) }}">
                @csrf
                <button class="tombol">Setujui produk</button>
            </form>

            <form method="post"
                  action="{{ route('admin.produk.sembunyikan', $produk) }}"
                  class="panel">
                @csrf
                <label>
                    Alasan penolakan
                    <textarea name="catatan_admin" required></textarea>
                </label>
                <button class="tombol garis">Tolak produk</button>
            </form>

        @elseif ($produk->status_produk === 'Aktif')
            <form method="post"
                  action="{{ route('admin.produk.unggulan', $produk) }}">
                @csrf
                <button class="tombol garis">
                    {{ $produk->unggulan
                        ? 'Lepas dari unggulan'
                        : 'Jadikan pilihan minggu ini' }}
                </button>
            </form>

            <form method="post"
                  action="{{ route('admin.produk.sembunyikan', $produk) }}"
                  class="panel">
                @csrf
                <label>
                    Alasan penolakan atau penyembunyian
                    <textarea name="catatan_admin" required></textarea>
                </label>
                <button class="tombol garis">Tolak / sembunyikan produk</button>
            </form>

        @elseif ($produk->status_produk === 'Ditolak')
            <p class="pesan gagal">
                Produk ditolak.
                Alasan: {{ $produk->catatan_admin }}
            </p>

            <form method="post"
                  action="{{ route('admin.produk.setujui', $produk) }}">
                @csrf
                <button class="tombol">Setujui dan tampilkan kembali</button>
            </form>
        @endif

        <form method="post"
              action="{{ route('admin.produk.hapus', $produk) }}"
              class="panel"
              onsubmit="return confirm('Hapus produk ini?')">
            @csrf
            @method('delete')

            <label>
                Alasan hapus
                <input name="alasan_hapus" required>
            </label>

            <button class="tombol bahaya">Hapus produk</button>
        </form>
    </div>
</div>

@endsection
