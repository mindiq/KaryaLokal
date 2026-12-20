# KaryaLokal (Laravel 12 + MySQL)

## Deploy ke Vercel

Vercel membangun aset frontend dengan `npm run build` dan menangani request Laravel melalui `api/index.php`. `.env` dan database SQLite lokal tidak disertakan dalam deployment, jadi atur variabel berikut di **Vercel Project Settings → Environment Variables** untuk environment Production:

- `APP_KEY` — buat dengan `php artisan key:generate --show`, lalu simpan nilainya di Vercel; jangan commit key ke repository.
- `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` sesuai URL deployment.
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` untuk database MySQL produksi.
- Gunakan kredensial database Aiven yang sama untuk build dan runtime. Jangan menggunakan database lokal atau database dengan nama/schema berbeda pada environment Vercel.
- `SESSION_DRIVER=cookie` direkomendasikan untuk Vercel agar sesi tidak bergantung pada tabel database atau filesystem serverless.
- Sertifikat Aiven tersedia di `config/aiven-ca.pem` dan dipakai otomatis saat koneksi MySQL dijalankan di Vercel.

Entry point Vercel selalu menggunakan `cookie` sebagai session driver, sehingga token CSRF dan sesi tetap konsisten meskipun setiap request ditangani oleh instance serverless yang berbeda.

Entry point Vercel menggunakan session cookie dan log `stderr` jika `SESSION_DRIVER` atau `LOG_CHANNEL` tidak diatur. Sertifikat `config/aiven-ca.pem` dipakai otomatis untuk koneksi Aiven saat tersedia.

Variabel alternatif yang juga dikenali entry point Vercel: `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQL_URL`, `DATABASE_URL`, atau `AIVEN_DATABASE_URL`.
Konfigurasi Laravel juga mengenali nama variabel alternatif ini saat menjalankan `php artisan migrate`, bukan hanya pada request runtime.

Untuk memastikan API Aiven tidak tertutup firewall, tambahkan origin IP/Vercel atau pilih mode koneksi publik pada dashboard Aiven dan pastikan `MYSQL_ATTR_SSL_CA` tersedia melalui sertifikat `config/aiven-ca.pem`.

## Persiapan database Aiven

1. Buat database MySQL kosong pada Aiven.
2. Impor [karyalokal_aiven.sql](database/karyalokal_aiven.sql) melalui konsol MySQL Aiven.
3. Tambahkan kredensial database ke environment Production Vercel.
4. Redeploy proyek. Vercel akan menjalankan Composer, build aset, dan `php artisan migrate --force`.
5. Migrasi membuat/memperbarui akun admin utama dengan username `admin.karyalokal`.

Login admin:

- URL: `/admin/login`
- Username: `admin.karlok`
- Password: `karlok123`

Untuk sinkronisasi awal database Aiven pada Vercel, set environment variable rahasia
`ADMIN_RESET_TOKEN` di Vercel, redeploy, lalu panggil endpoint berikut dengan header
`X-Admin-Reset-Token` bernilai token yang sama:

```bash
curl -X POST https://karyalokal-eta.vercel.app/internal/admin-reset \
  -H "X-Admin-Reset-Token: <ADMIN_RESET_TOKEN>"
```

Endpoint tersebut menjalankan migrasi dan memastikan akun `admin.karyalokal` menggunakan
password `password123`. Jangan menyimpan `ADMIN_RESET_TOKEN` dalam repository atau mengeksposnya
pada file Blade, JavaScript, log, atau hasil screenshot.

Untuk mengganti password admin melalui Laravel:

```bash
php artisan tinker --execute 'App\Models\Admin::where("username", "admin.karyalokal")->update(["password" => Illuminate\Support\Facades\Hash::make("password-baru")]);'
```
