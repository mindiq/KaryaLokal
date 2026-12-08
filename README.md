# KaryaLokal (Laravel 12 + MySQL)

## Yang dibutuhkan
Laragon dengan PHP 8.2 atau lebih baru, MySQL 8 / MariaDB 10.5+, dan Composer.

## Cara menjalankan
1. Ekstrak folder ini ke `C:\laragon\www\karyalokal`, lalu buka di VS Code (File > Open Folder).
2. Nyalakan Laragon (Start All).
3. Impor database: buka HeidiSQL, pilih File > Run SQL file, lalu pilih `database/karyalokal.sql`.
   **Perhatian:** file ini menghapus database `karyalokal` yang sudah ada.
4. Di terminal VS Code:

       composer install
       copy .env.example .env
       php artisan key:generate
       php artisan karyalokal:set-password
       php artisan serve

5. Buka http://localhost:8000

Jangan jalankan `php artisan migrate`. Tabel dibuat oleh file SQL.

## Akun contoh (password: password123)
| Peran | Alamat | Login |
|---|---|---|
| Pembeli | /login | nadia.amalia@email.com |
| Klien (penjual) | /klien/login | rani@effio.contoh.id |
| Admin | /admin/login | admin.dewi |

## Yang perlu Anda lengkapi
- Rekening tujuan transfer di `config/karyalokal.php` (sekarang masih contoh). Ongkir juga diatur di sana.
- Gambar QRIS: simpan sebagai `public/uploads/qris.png`.
- Foto data contoh tidak ada di SQL, jadi tampil sebagai kotak bernama. Unggah foto lewat akun klien.
- Unggahan sampai 5 MB: pastikan `upload_max_filesize` di php.ini minimal 6M dan `post_max_size` minimal 30M.

## Aturan yang dipakai
- Stok berkurang saat admin memverifikasi pembayaran, bukan saat pesanan dibuat.
- Perubahan produk selain stok membuat produk kembali Pending.
- Pembeli yang menandai pesanan sudah diterima (status Selesai).
- Batas bayar 8 jam hanya ditampilkan; pesanan tidak dibatalkan otomatis.

## Struktur
- `routes/web.php` : semua alamat halaman
- `app/Http/Controllers/` : logika (publik, `Klien/`, `Admin/`)
- `app/Models/` : satu model per tabel
- `resources/views/` : tampilan Blade
- `public/css/app.css` : warna dan gaya (tidak perlu npm)
