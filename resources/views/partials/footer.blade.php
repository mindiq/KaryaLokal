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
                    <a href="https://wa.me/" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp KaryaLokal" title="WhatsApp">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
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

            {{-- Kolom 4: Kontak cepat & informasi layanan --}}
            <div class="footer-kolom">
                <h2 class="footer-judul">Kontak &amp; Layanan</h2>
                <div class="footer-kartu-kontak">
                    <ul class="footer-kontak">
                        <li>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                            </svg>
                            <a href="mailto:halo@karyalokal.id">halo@karyalokal.id</a>
                        </li>
                        <li>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Setiap hari, 09.00 – 21.00 WIB</span>
                        </li>
                        <li>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <span>Indonesia — Dukung UMKM Lokal</span>
                        </li>
                    </ul>
                    <p class="footer-catatan">Pengiriman diatur langsung bersama penjual via WhatsApp setelah pembayaran terverifikasi.</p>
                </div>
            </div>
        </div>

        {{-- Bottom Bar --}}
        <div class="footer-bawah">
            <p>&copy; {{ date('Y') }} KaryaLokal. Semua hak dilindungi.</p>
            <nav class="footer-legal" aria-label="Tautan legal">
                <a href="{{ route('beranda') }}#kebijakan-privasi">Kebijakan Privasi</a>
                <a href="{{ route('beranda') }}#syarat-ketentuan">Syarat &amp; Ketentuan</a>
            </nav>
        </div>
    </div>
</footer>
