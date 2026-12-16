# KaryaLokal (Laravel 12 + MySQL)

## Deploy ke Vercel

Vercel membangun aset frontend dengan `npm run build` dan menangani request Laravel melalui `api/index.php`. `.env` dan database SQLite lokal tidak disertakan dalam deployment, jadi atur variabel berikut di **Vercel Project Settings → Environment Variables** untuk environment Production:

- `APP_KEY` — buat dengan `php artisan key:generate --show`, lalu simpan nilainya di Vercel; jangan commit key ke repository.
- `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai URL deployment.
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` untuk database MySQL produksi.

Entry point Vercel menggunakan session cookie dan log `stderr` jika `SESSION_DRIVER` atau `LOG_CHANNEL` tidak diatur. Sertifikat `config/aiven-ca.pem` dipakai otomatis untuk koneksi Aiven saat tersedia.
