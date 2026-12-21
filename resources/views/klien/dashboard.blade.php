@extends('layouts.app')
@section('judul', 'Dashboard toko')
@section('isi')
<div class="profil-klien panel">
    <x-foto class="logo" :path="$klien->logo_toko" :alt="'Foto '.$klien->nama_toko" />
    <div>
        <h1>{{ $klien->nama_toko }}</h1>
        <p><x-status :s="$klien->status_akun" /></p>
        <p class="redup">{{ $klien->deskripsi_usaha ?: 'Belum ada deskripsi toko.' }}</p>
    </div>
</div>
@if ($klien->status_akun === 'Menunggu Verifikasi')<p class="pesan">Akun Anda menunggu verifikasi admin. Sambil menunggu, lengkapi profil toko.</p>@endif
@if ($klien->status_akun === 'Nonaktif')<p class="pesan gagal">Akun nonaktif: {{ $klien->alasan_nonaktif }}</p>@endif
<div class="angka">
    <div class="panel"><b>{{ $produk->where('status_produk', 'Aktif')->count() }}</b>Produk aktif</div>
    <div class="panel"><b>{{ $produk->where('status_produk', 'Disembunyikan')->count() }}</b>Disembunyikan admin</div>
    <div class="panel"><b>{{ $pesananDiproses }}</b>Pesanan perlu disiapkan</div>
</div>
@if ($klien->aktif())<p><a class="tombol" href="{{ route('klien.produk.create') }}">Tambah produk</a></p>@endif
<div class="gulir"><table>
    <tr><th>Produk</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr>
    @foreach ($produk as $p)
        <tr>
            <td>{{ $p->nama_produk }}@if ($p->status_produk === 'Disembunyikan')<br><small class="redup">{{ $p->catatan_admin }}</small>@endif</td>
            <td><x-rupiah :n="$p->harga" /></td>
            <td>{{ $p->stok }}</td>
            <td><x-status :s="$p->status_produk" /></td>
            <td class="aksi">
                @if ($klien->aktif())
                    <a href="{{ route('klien.produk.edit', $p) }}">Ubah</a>
                    <form method="post" action="{{ route('klien.produk.destroy', $p) }}" onsubmit="return confirm('Hapus produk ini?')">@csrf @method('delete')<button class="tautan">Hapus</button></form>
                @endif
            </td>
        </tr>
    @endforeach
</table></div>
@endsection
