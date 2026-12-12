# NusaBank — Demo Mobile Banking

Aplikasi demonstrasi Laravel 12 untuk pendaftaran, login, ringkasan rekening, riwayat transaksi, dan transfer simulasi antar rekening. Tidak terhubung ke bank atau layanan pembayaran sungguhan.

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
