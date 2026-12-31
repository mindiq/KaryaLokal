<footer class="footer" aria-label="Footer KaryaLokal">
    <div class="wadah footer-dalam">
        <div class="footer-grid">
            {{-- Kolom 1: Brand, tagline, dan media sosial --}}
            <div class="footer-kolom footer-brand">
                <a class="merek footer-merek" href="{{ route('beranda') }}">Karya<span>Lokal</span></a>
                <p class="footer-tagline">
                    Hadiah kecil, cerita yang berarti. Temukan buket, hampers, dan kerajinan pilihan UMKM lokal untuk merayakan mereka yang istimewa.
                </p>
                {{-- Ganti atribut href dengan tautan akun media sosial resmi KaryaLokal --}}
                <div class="footer-sosial" aria-label="Media sosial KaryaLokal">
                    <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram KaryaLokal" title="Instagram">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
                        </svg>
                    </a>
                    <a href="https://tiktok.com" target="_blank" rel="noopener noreferrer" aria-label="TikTok KaryaLokal" title="TikTok">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"></path>
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Kolom 2: Navigasi cepat --}}
            <div class="footer-kolom">
                <h2 class="footer-judul">Jelajahi</h2>
                <ul class="footer-tautan">
                    <li><a href="{{ route('beranda') }}">Beranda</a></li>
                    <li><a href="{{ route('katalog') }}">Katalog Produk</a></li>
                    <li><a href="{{ route('keranjang') }}">Keranjang Belanja</a></li>
                    <li><a href="{{ route('pesanan') }}">Pesanan Saya</a></li>
                </ul>
            </div>

            {{-- Kolom 3: Informasi & kemitraan --}}
            <div class="footer-kolom">
                <h2 class="footer-judul">Untuk Anda</h2>
                <ul class="footer-tautan">
                    @auth('pembeli')
                        <li><a href="{{ route('profil') }}">Profil Pembeli</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Masuk Pembeli</a></li>
                        <li><a href="{{ route('daftar') }}">Buat Akun Baru</a></li>
                    @endauth
                    <li><a href="{{ route('klien.login') }}">Jual di KaryaLokal</a></li>
                    <li><a href="{{ route('klien.daftar') }}">Daftarkan Toko UMKM</a></li>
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
