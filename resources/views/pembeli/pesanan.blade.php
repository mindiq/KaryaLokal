@extends('layouts.app')
@section('judul', 'Pesanan saya')
@section('isi')
<h1>Pesanan saya</h1>
@if ($pesanan->isEmpty())
    <p>Belum ada pesanan. <a href="{{ route('katalog') }}">Lihat katalog</a></p>
@else
<div class="gulir"><table>
    <tr><th>Kode</th><th>Produk</th><th>Total</th><th>Pembayaran</th><th>Pesanan</th></tr>
    @foreach ($pesanan as $o)
        <tr>
            <td><a href="{{ route('pesanan.detail', $o) }}">{{ $o->kode_pesanan }}</a></td>
            <td>{{ $o->nama_produk }} × {{ $o->jumlah }}</td>
            <td><x-rupiah :n="$o->total_harga" /></td>
            <td>
                <x-status :s="$o->pembayaran->status_bayar" />
                @if ($o->pembayaran->metode_bayar === 'Midtrans')
                    <div class="redup">Pembayaran: Midtrans</div>
                @endif
            </td>
            <td><x-status :s="$o->status_pesanan" /></td>
        </tr>
    @endforeach
</table></div>
{{ $pesanan->links('partials.halaman') }}
@endif
@endsection
