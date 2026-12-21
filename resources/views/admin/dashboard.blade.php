@extends('layouts.app')
@section('judul', 'Dashboard admin')
@section('isi')
<h1>Dashboard</h1>
<div class="angka">
    @foreach (['total_klien' => 'Total klien', 'klien_aktif' => 'Klien aktif', 'klien_menunggu' => 'Klien menunggu', 'klien_nonaktif' => 'Klien nonaktif', 'total_produk' => 'Total produk', 'produk_aktif' => 'Produk aktif', 'produk_disembunyikan' => 'Produk disembunyikan', 'bukti_menunggu' => 'Bukti menunggu'] as $k => $l)
        <div class="panel"><b>{{ $laporan->$k }}</b>{{ $l }}</div>
    @endforeach
</div>

<div class="panel dashboard-grafik dashboard-grafik-garis">
    <h2>Pesanan per hari (30 hari terakhir)</h2>
    @if ($pesananChart['total'] > 0)
        <div class="dashboard-canvas"><canvas id="grafikPesanan" aria-label="Pesanan per hari selama 30 hari terakhir"></canvas></div>
        <p class="redup dashboard-ringkas">Total {{ $pesananChart['total'] }} pesanan dalam 30 hari</p>
    @else
        <p class="dashboard-kosong">Belum ada data</p>
    @endif
</div>

<div class="dashboard-bawah">
    <div class="panel dashboard-grafik">
        <h2>Produk terlaris</h2>
        @if (! empty($produkTerlarisChart['data']))
            <div class="dashboard-canvas"><canvas id="grafikProdukTerlaris" aria-label="Lima produk terlaris berdasarkan jumlah pembelian terverifikasi"></canvas></div>
            <p class="redup dashboard-ringkas">Terlaris: {{ $produkTerlarisChart['nama_terlaris'] }}, {{ $produkTerlarisChart['total_terlaris'] }} terjual</p>
        @else
            <p class="dashboard-kosong">Belum ada data</p>
        @endif
    </div>

    <div class="panel dashboard-aktivitas">
        <h2>Aktivitas terbaru</h2>
        <div class="gulir"><table>
            @forelse ($aktivitas as $a)
                <tr><td>{{ $a->created_at->format('d-m-Y H:i') }}</td><td>{{ $a->keterangan }}@if ($a->catatan)<br><small class="redup">{{ $a->catatan }}</small>@endif</td></tr>
            @empty
                <tr><td colspan="2" class="redup">Belum ada data</td></tr>
            @endforelse
        </table></div>
    </div>
</div>
@endsection

@push('skrip')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const pesananChart = @json($pesananChart);
    const produkTerlarisChart = @json($produkTerlarisChart);

    if (pesananChart.total > 0) {
        new Chart(document.getElementById('grafikPesanan'), {
            type: 'line',
            data: {
                labels: pesananChart.labels,
                datasets: [{
                    label: 'Pesanan',
                    data: pesananChart.data,
                    borderColor: '#2f5d46',
                    backgroundColor: 'rgba(47, 93, 70, 0.12)',
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#2f5d46',
                    tension: 0.2,
                    fill: true,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, stepSize: 1 },
                    },
                },
            },
        });
    }

    if (produkTerlarisChart.data.length > 0) {
        new Chart(document.getElementById('grafikProdukTerlaris'), {
            type: 'bar',
            data: {
                labels: produkTerlarisChart.labels,
                datasets: [{
                    label: 'Jumlah terjual',
                    data: produkTerlarisChart.data,
                    backgroundColor: '#b4536a',
                    borderRadius: 5,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0, stepSize: 1 },
                    },
                },
            },
        });
    }
</script>
@endpush
