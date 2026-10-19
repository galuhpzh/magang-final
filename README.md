# SIAKAD Absensi QR

Sistem presensi digital berbasis QR Code untuk siswa. Siswa generate QR per mata pelajaran, guru memindainya, dan ketiga role (siswa, guru/wali kelas, admin) mendapat rekap sesuai kewenangannya.

Stack: **Laravel 13 + Inertia + Svelte 5 + Tailwind CSS 4** (satu aplikasi), database **MySQL dari XAMPP**, autentikasi session/Fortify (login **NIS/NIP**), test dengan Pest.

## Prasyarat

- **XAMPP** dengan modul **Apache** dan **MySQL** aktif
- **PHP 8.3+** (dikembangkan dengan PHP 8.5) beserta ekstensi yang dibutuhkan Laravel (`pdo_mysql`, `mbstring`, `openssl`, `dom`, `fileinfo`)
- **Node.js 20+** dan **npm**
- **Composer 2**

## Setup

### 1. Nyalakan XAMPP

Buka XAMPP Control Panel, start **Apache** dan **MySQL**.

### 2. Clone & dependensi PHP

```bash
composer install
```

### 3. Salin & isi `.env`

```bash
cp .env.example .env
php artisan key:generate
```

Pastikan blok database mengarah ke MySQL XAMPP:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siakad_absensi
DB_USERNAME=root
DB_PASSWORD=
```

> `DB_PASSWORD` mengikuti password MySQL root XAMPP Anda (default: kosong). Zona waktu sudah `Asia/Jakarta` dan locale `id` lewat `APP_TIMEZONE` / `APP_LOCALE`.

### 4. Buat database kosong

Lewat **phpMyAdmin** (http://localhost/phpmyadmin): tab *Import* tidak perlu — cukup buat database baru bernama `siakad_absensi` dengan collation `utf8mb4_unicode_ci`.

Atau lewat terminal:

```bash
mysql -u root -e "CREATE DATABASE siakad_absensi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Dependensi frontend

```bash
npm install
```

### 6. Migrasi + data awal

```bash
php artisan migrate --seed
```

Saat pengembangan, `php artisan migrate:fresh --seed` boleh dijalankan berapa kali pun.

## Menjalankan Aplikasi

Satu perintah untuk menjalankan server Laravel, Vite, queue, dan log sekaligus:

```bash
composer run dev
```

Aturannya bisa juga dijalankan terpisah:

```bash
php artisan serve   # http://localhost:8000
npm run dev         # dev server Vite
```

Bangun aset untuk mode demo/produksi lokal:

```bash
npm run build
```

## Akses dari HP (jaringan lokal)

Agar HP bisa membuka aplikasi, jalankan server pada `0.0.0.0` dan akses lewat IP komputer:

```bash
php artisan serve --host=0.0.0.0
npm run dev -- --host     # agar aset Vite juga terakses dari IP lokal
```

Cari IP komputer (`ipconfig` di Windows / `ip a` di Linux), lalu buka dari HP: `http://192.168.x.x:8000`.

**Catatan kamera:** browser hanya mengizinkan kamera pada konteks aman (`https://` atau `localhost`). Melalui IP lokal ber-`http://`, permission kamera biasanya ditolak — untuk demo scan QR di HP gunakan `https://localhost` (mis. lewat port-forwarding ADB/DevTools) atau tambahkan HTTPS lokal. Detailnya dicatat di `QA.md`.

## Akun Demo

Akun demo (superadmin, guru, wali kelas, siswa) dibuat oleh seeder. Daftarnya melengkapi bagian ini setelah seeder demo selesai dibuat (Phase 0d).

## Reset Data Demo

Untuk mengembalikan database ke kondisi awal berisi data demo:

```bash
php artisan migrate:fresh --seed
```

> Jalankan hanya saat yakin — seluruh data di database `siakad_absensi` akan hilang.

## Verifikasi (untuk pengembang)

```bash
php artisan test        # Pest (SQLite in-memory, bukan MySQL)
composer lint:check     # Pint (gaya PHP)
composer types:check    # PHPStan/Larastan
npm run check           # lint + format (vite-plus)
npm run types:check     # svelte-check
npm run build
```

Dokumen acuan pengembangan: `ISSUE.md` (urutan fase), `DESIGN.md` (sistem desain), `PRD.md` (produk & model data) — ketiganya sengaja tidak masuk repo.
