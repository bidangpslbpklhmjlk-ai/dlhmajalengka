# SIPERIT - Sistem Informasi Pencatatan Ritasi

SIPERIT merupakan aplikasi berbasis web yang dikembangkan untuk membantu proses pengelolaan pencatatan ritasi armada pengangkut sampah, mulai dari pencatatan aktivitas pengangkutan hingga pengelolaan dan rekapitulasi data ritasi serta tonase.

## Teknologi yang Digunakan

- Laravel
- PHP
- MySQL
- HTML
- CSS
- JavaScript

## Fitur Aplikasi

- Pengelolaan data armada dan sopir.
- Pengelolaan kategori sampah.
- Pencatatan ritasi pengangkutan sampah.
- Pengelolaan data tonase.
- Rekapitulasi akumulasi ritasi dan tonase.
- Filter data berdasarkan periode.
- Ekspor laporan ke Excel.
- Pengelolaan profil pengguna.

## Instalasi

1. Clone repository:

   ```bash
   git clone https://github.com/mrhilman/RITASI-SAMPAH.git
   ```

2. Masuk ke direktori proyek:

   ```bash
   cd RITASI-SAMPAH
   ```

3. Instal dependency:

   ```bash
   composer install
   npm install
   ```

4. Salin konfigurasi environment:

   ```bash
   cp .env.example .env
   ```

5. Generate application key:

   ```bash
   php artisan key:generate
   ```

6. Atur konfigurasi database pada file `.env`.

7. Jalankan migrasi:

   ```bash
   php artisan migrate
   ```

8. Buat akun administrator pertama. Masukkan password saat diminta; input password tidak ditampilkan di terminal:

   ```bash
   php artisan ritasi:create-admin
   ```

   Perintah ini hanya dapat membuat admin jika instalasi belum memiliki akun administrator.

9. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

## Penutupan Periode Otomatis

Periode lampau ditutup saat petugas login atau memulihkan sesi ketika membuka aplikasi sebagai mekanisme catch-up. Untuk pemrosesan harian meskipun aplikasi tidak dibuka, workflow GitHub Actions memanggil endpoint cron sekitar pukul 00.07 WIB.

Atur environment variable `CRON_SECRET` di aplikasi produksi dan GitHub Actions dengan nilai acak yang sama. Tambahkan GitHub Actions secrets berikut di repository yang menjalankan workflow:

- `CRON_ENDPOINT_URL`: URL lengkap endpoint, misalnya `https://domain-aplikasi.example/api/cron/close-periods`.
- `CRON_SECRET`: secret yang sama dengan `CRON_SECRET` aplikasi.

Workflow terjadwal hanya berjalan jika file workflow berada di branch default repository. Jalankan `php artisan schedule:run` setiap menit melalui cron server juga tetap didukung.

## Pengembang

Aplikasi SIPERIT dikembangkan untuk mendukung pengelolaan pencatatan ritasi dan tonase pengangkutan sampah.
