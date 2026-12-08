@extends('layouts.app')
@section('judul', 'Transaksi')
@section('isi')
<h1>Transaksi</h1>
<div class="gulir"><table>
    <tr><th>Kode</th><th>Pembeli</th><th>Toko</th><th>Produk</th><th>Total</th><th>Pembayaran</th><th>Pesanan</th></tr>
    @foreach ($transaksi as $t)
        <tr>
            <td>{{ $t->kode_pesanan }}</td><td>{{ $t->nama_pembeli }}</td><td>{{ $t->nama_toko }}</td><td>{{ $t->nama_produk }}</td>
            <td><x-rupiah :n="$t->total_harga" /></td><td><x-status :s="$t->status_bayar" /><br>{{ $t->metode_bayar }}</td><td><x-status :s="$t->status_pesanan" /></td>
        </tr>
    @endforeach
</table></div>
{{ $transaksi->links('partials.halaman') }}
@endsection
