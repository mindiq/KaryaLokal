@extends('layouts.app')
@section('judul', 'Pesanan masuk')
@section('isi')
<h1>Pesanan masuk</h1>
<div class="gulir"><table>
    <tr><th>Kode</th><th>Produk</th><th>Penerima & alamat</th><th>Kartu ucapan</th><th>Total</th><th>Status</th></tr>
    @forelse ($pesanan as $o)
        <tr>
            <td>{{ $o->kode_pesanan }}<br><small class="redup">{{ $o->tgl_pesanan->format('d-m-Y') }}</small></td>
            <td>{{ $o->nama_produk }} × {{ $o->jumlah }}</td>
            <td>@if ($o->status_pesanan === 'Menunggu Pembayaran')<span class="redup">Tampil setelah dibayar</span>@else{{ $o->nama_penerima }}, {{ $o->no_hp_penerima }}<br>{{ $o->alamat }}, {{ $o->kota_kecamatan }}@endif</td>
            <td>{{ $o->catatan_hadiah }}</td>
            <td><x-rupiah :n="$o->total_harga" /></td>
            <td><x-status :s="$o->status_pesanan" /></td>
        </tr>
    @empty
        <tr><td colspan="6">Belum ada pesanan.</td></tr>
    @endforelse
</table></div>
{{ $pesanan->links('partials.halaman') }}
@endsection
