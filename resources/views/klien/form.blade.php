@extends('layouts.app')
@section('judul', $produk->exists ? 'Ubah produk' : 'Tambah produk')
@section('isi')
<form method="post" enctype="multipart/form-data" class="panel sempit"
      action="{{ $produk->exists ? route('klien.produk.update', $produk) : route('klien.produk.store') }}">
    @csrf
    @if ($produk->exists) @method('put') @endif
    <h1>{{ $produk->exists ? 'Ubah produk' : 'Tambah produk' }}</h1>
    @if ($produk->catatan_admin)<p class="pesan gagal">Produk disembunyikan admin. Alasan: {{ $produk->catatan_admin }}</p>@endif
    <label>Nama produk <input name="nama_produk" value="{{ old('nama_produk', $produk->nama_produk) }}" required></label>
    <label>Kategori <select name="category_id">@foreach ($kategori as $k)<option value="{{ $k->id_kategori }}" @selected(old('category_id', $produk->category_id) == $k->id_kategori)>{{ $k->nama_kategori }}</option>@endforeach</select></label>
    <label>Deskripsi <textarea name="deskripsi" rows="5" required>{{ old('deskripsi', $produk->deskripsi) }}</textarea></label>
    <label>Harga (Rp) <input type="number" name="harga" min="1000" value="{{ old('harga', $produk->harga ? (int) $produk->harga : '') }}" required></label>
    <label>Stok <input type="number" name="stok" min="0" value="{{ old('stok', $produk->stok ?? 1) }}" required></label>
    @if ($produk->exists)
        <fieldset><legend>Foto saat ini</legend>
            @foreach ($produk->fotos as $f)
                <div class="baris">
                    <x-foto class="kecil" :path="$f->file_foto" :alt="'Foto '.$loop->iteration" />
                    <label class="centang"><input type="radio" name="utama" value="{{ $f->id_foto }}" @checked($f->is_utama)> Utama</label>
                    <label class="centang"><input type="checkbox" name="hapus_foto[]" value="{{ $f->id_foto }}"> Hapus</label>
                </div>
            @endforeach
        </fieldset>
    @endif
    <label>{{ $produk->exists ? 'Tambah foto' : 'Foto (foto pertama jadi utama)' }} — maks. 5, JPG/PNG
        <input type="file" name="foto[]" accept=".jpg,.jpeg,.png" multiple @required(! $produk->exists)></label>
    @foreach ($errors->get('foto') as $pesan)
        <p class="pesan gagal" role="alert">{{ $pesan }}</p>
    @endforeach
    @foreach ($errors->messages() as $kunci => $pesanPerBerkas)
        @if (str_starts_with($kunci, 'foto.'))
            @foreach ($pesanPerBerkas as $pesan)
                <p class="pesan gagal" role="alert">{{ $pesan }}</p>
            @endforeach
        @endif
    @endforeach
    <button class="tombol">Simpan</button>
</form>
@endsection
