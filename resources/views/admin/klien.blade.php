@extends('layouts.app')
@section('judul', 'Akun klien')
@section('isi')
<h1>Akun klien</h1>
<div class="gulir"><table>
    <tr><th>Toko</th><th>Kontak</th><th>Status</th><th>Tindakan</th></tr>
    @foreach ($klien as $k)
        <tr>
            <td><strong>{{ $k->nama_toko }}</strong><br>{{ $k->nama_pemilik }}<br><small class="redup">{{ $k->deskripsi_usaha }}</small></td>
            <td>{{ $k->email }}<br>{{ $k->no_hp }}</td>
            <td><x-status :s="$k->status_akun" />@if ($k->alasan_nonaktif)<br><small>{{ $k->alasan_nonaktif }}</small>@endif</td>
            <td>
                @if (! $k->aktif())
                    <form method="post" action="{{ route('admin.klien.aktifkan', $k) }}">@csrf<button class="tombol">Aktifkan</button></form>
                @endif
                @if ($k->status_akun !== 'Nonaktif')
                    <form method="post" action="{{ route('admin.klien.nonaktifkan', $k) }}" class="saring">
                        @csrf<input name="alasan_nonaktif" placeholder="Alasan" aria-label="Alasan nonaktif" required><button class="tombol garis">Nonaktifkan</button>
                    </form>
                @endif
                <form method="post" action="{{ route('admin.klien.hapus', $k) }}" onsubmit="return confirm({{ Js::from('Hapus permanen toko ' . $k->nama_toko . ' beserta seluruh produk dan riwayat transaksinya?') }})">
                    @csrf
                    @method('delete')
                    <button type="submit" class="tombol bahaya">Hapus</button>
                </form>
            </td>
        </tr>
    @endforeach
</table></div>
{{ $klien->links('partials.halaman') }}
@endsection
