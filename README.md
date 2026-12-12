# NusaBank — Demo Mobile Banking

Aplikasi demonstrasi Laravel 12 untuk pendaftaran, login, ringkasan rekening, top up saldo simulasi, riwayat transaksi, transfer simulasi antarbank, serta simulasi pembayaran PDAM, BPJS, dan listrik dengan bukti struk. Tidak terhubung ke bank atau layanan pembayaran sungguhan.

## Persyaratan

- PHP 8.2 atau lebih baru dengan ekstensi PDO SQLite
- Composer

## Menjalankan aplikasi

Di folder proyek, jalankan:

```powershell
composer install
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`. Konfigurasi bawaan memakai SQLite pada `database/database.sqlite`; pengujian memakai SQLite in-memory.

### Akun demo

- Email: `demo@mbanking.test`
- Kata sandi: `password`
- Rekening penerima demo: `100000000002`

Jalankan `php artisan db:seed` untuk menambahkan atau memastikan data demo tersedia. Data ini hanya untuk lingkungan lokal demonstrasi.

## Pengujian

```powershell
php artisan test
```

## Deploy ke Neon dan Vercel

Deploy menggunakan container FrankenPHP di Vercel dan PostgreSQL Neon. Data aplikasi (`users`, `bank_accounts`, dan `bank_transactions`) disimpan di Neon; session, cache, dan queue tetap memakai tabel database. File SQLite lokal tidak disertakan dalam image.

### Persiapan Neon

1. Buat project Neon di region yang dekat dengan pengguna, misalnya Singapore (`aws-ap-southeast-1`), lalu ambil connection string pooled dan direct.
2. Buat `.env` lokal dari `.env.example`, kemudian isi:

   ```dotenv
   DB_CONNECTION=sqlite
   DB_DIRECT_URL="postgresql://.../...?sslmode=require"
   ```

   Simpan SQLite sebagai database lokal. Laravel menggunakan `DB_URL` untuk semua koneksi, termasuk SQLite, jadi jangan set `DB_URL` lokal selama memakai SQLite. Gunakan direct connection Neon hanya untuk migrasi/import. Connection string pooled disimpan sebagai `DB_URL` di Vercel untuk trafik production. Jangan commit `.env` atau membagikan connection string.
   Koneksi PostgreSQL aplikasi memakai PDO emulated prepares agar transaksi kompatibel dengan PgBouncer transaction mode pada Neon.
3. Gunakan PHP dengan ekstensi PDO PostgreSQL dan `libpq` versi 14 atau lebih baru (Neon memerlukan dukungan SNI). Periksa versi client dengan `php -d extension=php_pdo_pgsql.dll --ri pdo_pgsql`, lalu migrasikan schema dan data lokal. Perintah import menolak menimpa data jika tabel domain di Neon sudah berisi record:

   ```powershell
   php -d extension=php_pdo_pgsql.dll artisan migrate --database=pgsql_direct --force
   php -d extension=php_pdo_pgsql.dll artisan db:import-sqlite-to-neon
   ```

   Import hanya menyalin pengguna, rekening, dan transaksi. Session/cache/queue tidak dipindahkan. `database/database.sqlite` harus tersedia di mesin yang menjalankan perintah.

### Deploy Vercel

1. Login ke Vercel CLI dan link project dari root repository:

   ```powershell
   npx vercel login
   npx vercel link
   ```
2. Tambahkan environment variables pada project Vercel untuk Production:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://mbanking-laravel.vercel.app`
   - `APP_KEY` dari `php artisan key:generate --show`
   - `DB_CONNECTION=pgsql`
   - `DB_URL` connection string pooled Neon
   - `SESSION_DRIVER=database`
   - `CACHE_STORE=database`
   - `QUEUE_CONNECTION=sync`
   - `LOG_CHANNEL=stderr`
3. Deploy dari root repository:

   ```powershell
   npx vercel deploy --prod
   ```

   Hubungkan domain `mbanking-laravel.vercel.app` pada project Vercel jika belum otomatis dipasang. Vercel harus menyediakan slug tersebut agar URL persis yang diminta dapat digunakan. Jangan memasukkan `DB_DIRECT_URL` ke runtime Vercel; direct URL hanya diperlukan untuk langkah migrasi.

Vercel container tidak menyimpan file secara persisten. Upload berkas baru perlu memakai object storage eksternal.
