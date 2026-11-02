# SIAKAD Absensi QR

Sistem presensi digital berbasis QR Code untuk siswa. Siswa generate QR per mata pelajaran, guru memindainya, dan ketiga role (siswa, guru/wali kelas, admin) mendapat rekap sesuai kewenangannya.

Stack: **Laravel 13 + Inertia + Svelte 5 + Tailwind CSS 4** (satu aplikasi), database **MySQL dari XAMPP**, autentikasi session/Fortify (login **NIS/NIP**), test dengan Pest.

## Prasyarat

- **XAMPP** dengan modul **Apache** dan **MySQL** aktif
- **PHP 8.3+** (dikembangkan dengan PHP 8.5) beserta ekstensi yang dibutuhkan Laravel (`pdo_mysql`, `mbstring`, `openssl`, `dom`, `fileinfo`)
- **Node.js 20+** dan **pnpm 12.14** (dev tools memakai vite-plus; npm tidak lagi dipakai untuk dependensi frontend)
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

Lewat **phpMyAdmin** (http://localhost/phpmyadmin): tab _Import_ tidak perlu — cukup buat database baru bernama `siakad_absensi` dengan collation `utf8mb4_unicode_ci`.

Atau lewat terminal:

```bash
mysql -u root -e "CREATE DATABASE siakad_absensi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 5. Dependensi frontend

```bash
pnpm install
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
pnpm run dev        # dev server Vite
```

Bangun aset untuk mode demo/produksi lokal:

```bash
pnpm run build
```

## Akses dari HP (jaringan lokal)

Agar HP bisa membuka aplikasi, jalankan server pada `0.0.0.0` dan akses lewat IP komputer:

```bash
php artisan serve --host=0.0.0.0
pnpm run dev -- --host    # agar aset Vite juga terakses dari IP lokal
```

Cari IP komputer (`ipconfig` di Windows / `ip a` di Linux), lalu buka dari HP: `http://192.168.x.x:8000`.

**Catatan kamera:** browser hanya mengizinkan kamera pada konteks aman (`https://` atau `localhost`). Melalui IP lokal ber-`http://`, permission kamera biasanya ditolak — untuk demo scan QR di HP gunakan `https://localhost` (mis. lewat port-forwarding ADB/DevTools) atau tambahkan HTTPS lokal. Detailnya dicatat di `QA.md`.

## Akun Demo

Semua akun dibuat oleh seeder (`database/seeders/`) dengan **password: `password`**.
Login memakai NIS/NIP sesuai role (fitur login NIS/NIP diaktifkan pada Phase 1a).

| Role       | Nama            | NIS/NIP   | Keterangan                                                    |
| ---------- | --------------- | --------- | ------------------------------------------------------------- |
| Superadmin | Super Admin     | 100000001 | Akses penuh                                                   |
| Admin      | Admin Sekolah   | 100000002 | Data master & jadwal                                          |
| Guru       | Budi Santoso    | 100000011 | Wali kelas X TKJ 1, mapel Informatika & Sistem Jaringan       |
| Guru       | Siti Aminah     | 100000012 | Wali kelas XI TKJ 1, mapel Pemrograman Web                    |
| Guru       | Andi Pratama    | 100000013 | Mapel Matematika, Bahasa Inggris, PJOK                        |
| Guru       | Dewi Lestari    | 100000014 | Wali kelas X DKV 1, mapel Bahasa Indonesia, Agama, Basis Data |
| Siswa      | Ahmad Fauzi     | 20250001  | Kelas X TKJ 1                                                 |
| Siswa      | Bella Anindya   | 20250002  | Kelas X TKJ 1                                                 |
| Siswa      | Citra Dewi      | 20250003  | Kelas X TKJ 1                                                 |
| Siswa      | Dwi Saputra     | 20250004  | Kelas X TKJ 1                                                 |
| Siswa      | Eka Prasetyo    | 20250005  | Kelas XI TKJ 1                                                |
| Siswa      | Fitri Handayani | 20250006  | Kelas XI TKJ 1                                                |
| Siswa      | Galih Ramadhan  | 20250007  | Kelas XI TKJ 1                                                |
| Siswa      | Indah Sari      | 20250008  | Kelas XI TKJ 1                                                |
| Siswa      | Joko Susilo     | 20250009  | Kelas X DKV 1                                                 |
| Siswa      | Kartika Sari    | 20250010  | Kelas X DKV 1                                                 |
| Siswa      | Lutfi Hakim     | 20250011  | Kelas X DKV 1                                                 |
| Siswa      | Maya Putri      | 20250012  | Kelas X DKV 1                                                 |

Data demo lain yang dibuat seeder: 3 jurusan (TKJ, DKV, RPL), 3 kelas dengan wali kelas,
9 mata pelajaran, penugasan mengampu 4 guru, jadwal mingguan Senin–Sabtu dengan blok
2–3 JP (Senin–Kamis 9 JP, Jumat 5 JP, Sabtu 8 JP, tanpa bentrok), 3 hari libur, dan
tahun ajaran 2025/2026.

## Panduan Demo Cepat

Panduan ini memakai data seeder. Pastikan `php artisan migrate --seed` sudah dijalankan
dan aplikasi sudah berjalan (mis. `composer run dev`), lalu buka
`http://localhost:8000`.

### 1. Demo siswa generate QR

1. Login dengan **NIS `20250001`** dan password **`password`** (Ahmad Fauzi, X TKJ 1).
2. Pilih menu **Absen**.
3. QR hanya muncul saat ada jadwal kelas yang **sedang berlangsung** pada hari itu
   (hari Senin–Sabtu, sesuai jam pelajaran). QR berlaku **60 detik** dan hanya bisa
   dipakai sekali.
4. Biarkan halaman terbuka; status di samping QR akan berubah otomatis setelah discan guru.

### 2. Demo guru scan QR

1. Buka jendela **incognito/private** atau browser lain, lalu login dengan
   **NIP `100000011`** dan password **`password`** (Budi Santoso, guru sekaligus
   wali kelas X TKJ 1).
2. Pilih menu **Scan QR**, lalu klik **Aktifkan kamera** dan arahkan ke QR siswa.
   Alternatif tanpa kamera: gunakan input token manual bila token diketahui.
3. Setelah berhasil, status siswa tercatat **Hadir** atau **Terlambat** (toleransi
   15 menit setelah jam mulai) dan muncul di daftar hasil scan.

> Untuk demo scan paling mudah, gunakan dua jendela browser di komputer yang sama.
> Akses kamera lewat IP lokal ber-`http://` biasanya diblokir browser; lihat bagian
> **Akses dari HP** di atas untuk opsinya.

### 3. Demo guru kelola status siswa

1. Masih sebagai guru, pilih menu **Kelola Siswa**.
2. Pilih kelas/jadwal, lalu klik **Ubah** pada salah satu siswa.
3. Pilih status **Hadir / Terlambat / Izin / Sakit / Alpa**, isi keterangan bila perlu,
   lalu simpan. Perubahan tercatat sebagai absensi **manual** dan menyimpan nama guru
   yang mengubah.

### 4. Demo admin

1. Login dengan **NIP `100000002`** dan password **`password`** (Admin Sekolah).
2. Jelajahi menu **Pengguna**, **Kelas**, **Mata Pelajaran**, **Jadwal**, dan
   **Operasional**.
3. Akun **Superadmin** memakai **NIP `100000001`** dengan password yang sama.

> Kredensial di atas hanya untuk demo lokal. Jangan memakai password contoh ini pada
> lingkungan yang dapat diakses publik.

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
pnpm run check           # lint + format (vite-plus)
pnpm run types:check     # svelte-check
pnpm run build
```

Dokumen acuan pengembangan: `ISSUE.md` (urutan fase), `DESIGN.md` (sistem desain), `PRD.md` (produk & model data) — ketiganya sengaja tidak masuk repo.
