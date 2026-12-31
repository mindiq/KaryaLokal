<footer class="footer" aria-label="Footer KaryaLokal">
    <div class="wadah footer-dalam">
        <div class="footer-grid">
            {{-- Kolom 1: Brand dan tagline --}}
            <div class="footer-kolom footer-brand">
                <a class="merek footer-merek" href="{{ route('beranda') }}">Karya<span>Lokal</span></a>
                <p class="footer-tagline">
                    Hadiah kecil, cerita yang berarti. Temukan buket, hampers, dan kerajinan pilihan UMKM lokal untuk merayakan mereka yang istimewa.
                </p>
            </div>

            {{-- Kolom 2: Navigasi cepat --}}
            <div class="footer-kolom">
                <h2 class="footer-judul">Jelajahi</h2>
                <ul class="footer-tautan">
                    <li><a href="{{ route('beranda') }}">Beranda</a></li>
                    <li><a href="{{ route('katalog') }}">Katalog Produk</a></li>
                </ul>
            </div>

            {{-- Kolom 3: Akun pembeli --}}
            <div class="footer-kolom">
                <h2 class="footer-judul">Akun Anda</h2>
                <ul class="footer-tautan">
                    @auth('pembeli')
                        <li><a href="{{ route('profil') }}">Profil Pembeli</a></li>
                        <li><a href="{{ route('keranjang') }}">Keranjang Belanja</a></li>
                        <li><a href="{{ route('pesanan') }}">Pesanan Saya</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Masuk Pembeli</a></li>
                        <li><a href="{{ route('daftar') }}">Buat Akun Baru</a></li>
                        <li><a href="{{ route('keranjang') }}">Keranjang Belanja</a></li>
                    @endauth
                </ul>
            </div>
        </div>

        {{-- Bottom Bar --}}
        <div class="footer-bawah">
            <p>&copy; 2027 KaryaLokal. Semua hak dilindungi.</p>
            <nav class="footer-legal" aria-label="Tautan legal">
                <a href="{{ route('beranda') }}#kebijakan-privasi">Kebijakan Privasi</a>
                <a href="{{ route('beranda') }}#syarat-ketentuan">Syarat &amp; Ketentuan</a>
            </nav>
        </div>
    </div>
</footer>
