@props(['p'])
<a class="kartu" href="{{ route('produk.detail', $p) }}">
    <x-foto :path="$p->foto" :alt="$p->nama_produk" />
    <strong>{{ $p->nama_produk }}</strong>
    <span class="redup">{{ $p->klien->nama_toko }}</span>
    <span class="harga"><x-rupiah :n="$p->harga" /></span>
    @if ($p->ulasan_count)<span class="redup">★ {{ number_format($p->ulasan_avg_rating, 1) }} ({{ $p->ulasan_count }})</span>@endif
</a>
