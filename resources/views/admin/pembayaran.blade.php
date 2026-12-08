@extends('layouts.app')
@section('judul', 'Verifikasi pembayaran')
@section('isi')
<h1>Bukti menunggu verifikasi</h1>
<div class="gulir"><table>
    <tr><th>Pesanan</th><th>Pembeli</th><th>Metode</th><th>Total</th><th>Diunggah</th></tr>
    @forelse ($pembayaran as $b)
        <tr>
            <td><a href="{{ route('admin.pembayaran.detail', $b) }}">{{ $b->pesanan->kode_pesanan }}</a></td>
            <td>{{ $b->pesanan->nama_pembeli }}</td><td>{{ $b->metode_bayar }}</td>
            <td><x-rupiah :n="$b->pesanan->total_harga" /></td><td>{{ $b->waktu_bayar?->format('d-m-Y H:i') }}</td>
        </tr>
    @empty
        <tr><td colspan="5">Tidak ada bukti yang menunggu.</td></tr>
    @endforelse
</table></div>
{{ $pembayaran->links('partials.halaman') }}
@endsection
