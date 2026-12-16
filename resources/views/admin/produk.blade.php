
@extends('layouts.app')
@section('judul', 'Verifikasi produk')
@section('isi')
<h1>Produk</h1>

<nav class="chip">
    @foreach (['Pending', 'Aktif', 'Ditolak'] as $s)
        <a href="{{ route('admin.produk', ['status' => $s]) }}"
           @class(['pilih' => $s === $status])>
            {{ $s }}
        </a>
    @endforeach
</nav>

<div class="gulir">
    <table>
        <tr>
            <th>Produk</th>
            <th>Toko</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Diperbarui</th>
        </tr>

        @forelse ($produk as $p)
            <tr>
                <td>
                    <a href="{{ route('admin.produk.detail', $p) }}">
                        {{ $p->nama_produk }}
                    </a>
                </td>
                <td>{{ $p->klien->nama_toko }}</td>
                <td>{{ $p->kategori->nama_kategori }}</td>
                <td><x-rupiah :n="$p->harga" /></td>
                <td>{{ $p->updated_at?->format('d-m-Y H:i') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    Tidak ada produk berstatus {{ $status }}.
                </td>
            </tr>
        @endforelse
    </table>
</div>

{{ $produk->links('partials.halaman') }}
@endsection
