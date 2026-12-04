# SIREKAP DLH Majalengka

Aplikasi web untuk pencatatan dan rekapitulasi penerimaan retribusi.

## Persyaratan

- PHP 8.2 atau lebih baru
- Composer
- Node.js dan npm
- MariaDB

## Menyiapkan lingkungan lokal

1. Salin `.env.example` menjadi `.env`.
2. Atur koneksi MariaDB pada `.env`.
3. Isi `ADMIN_DEFAULT_PASSWORD` dengan kata sandi admin yang kuat dan simpan hanya di `.env` lokal. Jangan commit `.env`.
4. Pasang dependensi PHP dan frontend:

   ```powershell
   composer install
   npm ci
   ```

5. Siapkan aplikasi:

   ```powershell
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

6. Jalankan aplikasi:

   ```powershell
   php artisan serve
   ```

Seeder membuat akun admin awal hanya jika `ADMIN_DEFAULT_PASSWORD` telah diisi. Akun tersebut menggunakan email `admin@dlhmajalengka.go.id`. Nilai kata sandinya tidak disimpan di repositori.

## Pengujian

```powershell
php artisan test
```

## Alur kerja GitHub

Kerjakan perubahan pada branch fitur, lalu ajukan Pull Request ke branch dasar yang disepakati tim. Jangan memasukkan `.env`, kredensial, data produksi, `vendor`, atau `node_modules` ke commit.
