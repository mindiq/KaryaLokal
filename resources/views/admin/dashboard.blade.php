@extends('layouts.app')
@section('judul', 'Dashboard admin')
@section('isi')
<h1>Dashboard</h1>
<div class="angka">
    @foreach (['total_klien' => 'Total klien', 'klien_aktif' => 'Klien aktif', 'klien_menunggu' => 'Klien menunggu', 'klien_nonaktif' => 'Klien nonaktif', 'total_produk' => 'Total produk', 'produk_aktif' => 'Produk aktif', 'produk_pending' => 'Produk pending', 'produk_ditolak' => 'Produk ditolak', 'bukti_menunggu' => 'Bukti menunggu'] as $k => $l)
        <div class="panel"><b>{{ $laporan->$k }}</b>{{ $l }}</div>
    @endforeach
</div>
<h2>Aktivitas terbaru</h2>
<div class="gulir"><table>
    @foreach ($aktivitas as $a)
        <tr><td>{{ $a->created_at->format('d-m-Y H:i') }}</td><td>{{ $a->keterangan }}@if ($a->catatan)<br><small class="redup">{{ $a->catatan }}</small>@endif</td></tr>
    @endforeach
</table></div>
@endsection
