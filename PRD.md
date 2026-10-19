# PRD — SIAKAD Absensi QR

> **Document type**: Product Requirements Document (UI/UX + Data Model)
> **Version**: 1.0
> **Created**: 2026-10-18
> **Stack**: Laravel 13 (backend + auth JWT) + SvelteKit (frontend) + MySQL (XAMPP, environment demo)

---

## 1. Overview

### App Purpose

Sistem presensi digital berbasis QR Code untuk sekolah, menggantikan pencatatan manual (kertas) khusus untuk siswa. Siswa generate QR Code per mata pelajaran, guru memindainya untuk mencatat kehadiran, dan ketiga role (siswa, guru/wali kelas, admin) mendapat rekap sesuai kewenangannya.

### Core Problem Solved

Sekolah saat ini sudah punya web presensi digital tapi hanya untuk guru — presensi siswa masih manual pakai kertas per kelas, rawan hilang/rusak, dan sulit direkap per mata pelajaran. Sistem ini mendigitalkan presensi siswa secara end-to-end: per mata pelajaran, real-time, dan terpusat.

### Target User

- **Primary**: Siswa (generate & lihat rekap absen sendiri), Guru/Wali Kelas (scan QR, kelola status kehadiran, lihat rekap sesuai kewenangan)
- **Secondary**: Admin/Superadmin (kelola data master: user, mapel, jadwal, pengecualian jadwal)

---

## 2. Design Principles

1. **Cepat & minim friksi** — proses generate QR dan scan harus selesai dalam hitungan detik; siswa dan guru sering melakukannya berkali-kali sehari (tiap pergantian jam pelajaran).
2. **Jelas status-nya** — hasil scan (berhasil/gagal/kedaluwarsa/duplikat) harus langsung terlihat tanpa ambigu, pakai warna semantik yang konsisten.
3. **Rekap sesuai kewenangan** — setiap role hanya melihat data yang relevan dengannya (siswa → diri sendiri, guru → mapel yang diampu, wali kelas → seluruh kelas yang diwalikan, admin → semua), jangan tampilkan noise data yang tidak relevan.
4. **Mobile-first untuk aksi harian, desktop-friendly untuk data berat** — generate QR & scan dipakai di HP; rekap tabel besar & manajemen master data lebih nyaman di layar besar, tapi tetap harus bisa dipakai di HP.

---

## 3. Pages & Features

### Sitemap

```
SIAKAD Absensi QR/
├── /login
├── siswa/
│   ├── /siswa/absen          (generate QR per mapel)
│   └── /siswa/rekap          (riwayat & analisis absen pribadi)
├── guru/
│   ├── /guru/scan            (scanner QR)
│   ├── /guru/siswa           (edit status: masuk/terlambat/izin/sakit/alpa)
│   └── /guru/rekap           (rekap mapel diampu, atau rekap kelas penuh jika wali kelas)
└── admin/
    ├── /admin/pengguna       (kelola akun siswa & guru, reset password)
    ├── /admin/kelas          (kelola kelas & jurusan)
    ├── /admin/mata-pelajaran (kelola mapel + penugasan guru pengampu)
    ├── /admin/jadwal         (jadwal mapel per kelas per hari)
    └── /admin/operasional    (jam masuk/pulang default + pengecualian/dispensasi manual)
```

### Page Inventory

| Page                   | Purpose                               | Primary Action                 | Priority |
| ---------------------- | ------------------------------------- | ------------------------------ | -------- |
| Login                  | Autentikasi semua role                | Submit NIS/NIP + password      | High     |
| Siswa — Absen          | Generate & tampilkan QR per mapel     | Pilih mapel → lihat QR         | High     |
| Siswa — Rekap          | Lihat riwayat & statistik kehadiran   | Filter per mapel/periode       | High     |
| Guru — Scan            | Scan QR siswa                         | Scan via kamera                | High     |
| Guru — Kelola Siswa    | Edit status kehadiran manual          | Pilih siswa → ubah status      | High     |
| Guru — Rekap           | Lihat rekap mapel/kelas               | Filter per mapel/kelas/periode | High     |
| Admin — Pengguna       | CRUD akun + reset password            | Tambah/edit/reset user         | Mid      |
| Admin — Kelas          | CRUD kelas & jurusan                  | Tambah/edit kelas              | Mid      |
| Admin — Mata Pelajaran | CRUD mapel + assign guru pengampu     | Tambah mapel, assign guru      | Mid      |
| Admin — Jadwal         | Atur jadwal mapel per kelas           | Tambah/edit slot jadwal        | Mid      |
| Admin — Operasional    | Jam masuk/pulang default + dispensasi | Edit jam, tambah pengecualian  | Mid      |

---

## 4. UI Requirements — Per Page

### Login

**URL**: `/login`
**Layout**: Centered
**Responsive**: Form tetap centered, full-width di mobile dengan padding 16px

#### Apa yang dilihat user:

- Logo sekolah + nama sistem
- Form input NIS/NIP + password
- Tombol submit

#### Apa yang dilakukan user:

- Input NIS/NIP dan password, submit → redirect otomatis ke dashboard sesuai role

#### States:

- **Loading**: tombol berubah jadi spinner saat submit
- **Error**: pesan inline di bawah form ("NIS/NIP atau password salah")

---

### Siswa — Absen (Generate QR)

**URL**: `/siswa/absen`
**Layout**: Centered (mobile-first)
**Responsive**: Full width di mobile, QR tetap proporsional

#### Apa yang dilihat user:

- Dropdown/selector mata pelajaran yang sedang berlangsung sesuai jadwal hari itu
- QR Code besar di tengah layar setelah mapel dipilih
- Countdown timer visual (QR berlaku 60 detik) — progress ring atau bar
- Status terakhir (badge: "Menunggu discan" / "Berhasil" / "Kedaluwarsa")

#### Apa yang dilakukan user:

- Pilih mata pelajaran → sistem generate QR baru
- QR otomatis refresh tiap 60 detik selama halaman dibuka
- Melihat notifikasi real-time ketika guru berhasil scan

#### States:

- **Empty state**: belum ada jadwal mapel aktif saat ini → tampilkan pesan "Tidak ada mata pelajaran aktif saat ini"
- **Loading**: skeleton saat generate QR
- **Error**: QR gagal dibuat → tombol retry

---

### Siswa — Rekap

**URL**: `/siswa/rekap`
**Layout**: Full-width dengan filter di atas
**Responsive**: Tabel jadi card list di mobile

#### Apa yang dilihat user:

- Ringkasan statistik (kartu: total hadir, izin, sakit, alpa, terlambat — dengan persentase)
- Grafik sederhana (bar chart per mata pelajaran atau per minggu)
- Tabel riwayat detail: tanggal, mapel, status, jam scan

#### Apa yang dilakukan user:

- Filter berdasarkan rentang tanggal dan/atau mata pelajaran
- Export/lihat detail satu baris (opsional, low priority)

#### States:

- **Empty state**: "Belum ada riwayat absensi"
- **Loading**: skeleton tabel + skeleton kartu statistik

---

### Guru — Scan

**URL**: `/guru/scan`
**Layout**: Centered (mobile-first, kamera full-bleed)
**Responsive**: Viewfinder kamera full-width di mobile

#### Apa yang dilihat user:

- Viewfinder kamera aktif dengan overlay target scan
- Hasil scan terakhir muncul sebagai toast/banner (nama siswa, mapel, status: berhasil/gagal + alasan)
- Counter jumlah siswa yang sudah discan untuk sesi mapel saat ini

#### Apa yang dilakukan user:

- Arahkan kamera ke QR siswa → sistem otomatis proses begitu QR terbaca

#### States:

- **Loading**: indikator kecil saat validasi token ke server
- **Error**: toast merah untuk token kedaluwarsa/terpakai/duplikat, dengan alasan singkat
- **Success**: toast hijau dengan nama siswa

---

### Guru — Kelola Siswa (Edit Status)

**URL**: `/guru/siswa`
**Layout**: Sidebar filter + tabel/list content
**Responsive**: Filter jadi dropdown collapsible, tabel jadi card list

#### Apa yang dilihat user:

- Daftar siswa (per kelas yang diampu/diwalikan) dengan status hari ini
- Badge warna status: Hadir (hijau), Terlambat (kuning), Izin (biru), Sakit (ungu/info), Alpa (merah)

#### Apa yang dilakukan user:

- Pilih siswa → ubah status (masuk/terlambat/izin/sakit/alpa) + keterangan opsional
- Bulk action (opsional): tandai beberapa siswa izin sekaligus (misal acara kelas)

#### States:

- **Empty state**: belum ada data kelas untuk hari ini
- **Loading**: skeleton list
- **Error**: toast gagal simpan

---

### Guru — Rekap

**URL**: `/guru/rekap`
**Layout**: Full-width dengan filter
**Responsive**: Tabel jadi card list di mobile

#### Apa yang dilihat user:

- **Jika guru biasa**: rekap untuk mata pelajaran yang diampu, lintas kelas
- **Jika wali kelas**: toggle/tab tambahan "Rekap Kelas Saya" — menampilkan seluruh siswa di kelas yang diwalikan lintas semua mata pelajaran
- Matriks/tabel: siswa × tanggal/mapel dengan status

#### Apa yang dilakukan user:

- Filter per kelas/mapel/periode
- Switch tab antara "Mapel Saya" dan "Kelas Saya" (khusus wali kelas)

#### States:

- **Empty state**: belum ada data pada periode terpilih
- **Loading**: skeleton tabel

---

### Admin — Pengguna

**URL**: `/admin/pengguna`
**Layout**: Sidebar nav + tabel content
**Responsive**: Sidebar collapse ke dock nav, tabel jadi card list

#### Apa yang dilihat user:

- Tabel siswa & guru (tab terpisah) dengan kolom nama, NIS/NIP, kelas/mapel, status aktif
- Search & filter

#### Apa yang dilakukan user:

- Tambah/edit/nonaktifkan user
- Reset password (generate password baru atau set manual)

#### States:

- **Empty state**: belum ada data
- **Loading**: skeleton tabel
- **Error**: toast gagal simpan/validasi (NIS/NIP duplikat, dll)

---

### Admin — Kelas

**URL**: `/admin/kelas`
**Layout**: Sidebar nav + tabel content

#### Apa yang dilihat user:

- Tabel kelas: nama kelas, jurusan, wali kelas, jumlah siswa, jam masuk/pulang default
- Tabel jurusan (sub-tab)

#### Apa yang dilakukan user:

- CRUD kelas & jurusan, assign wali kelas, assign siswa ke kelas

#### States:

Empty/Loading/Error standar seperti di atas.

---

### Admin — Mata Pelajaran

**URL**: `/admin/mata-pelajaran`
**Layout**: Sidebar nav + tabel content

#### Apa yang dilihat user:

- Tabel mata pelajaran: nama, kode, daftar guru pengampu
- Panel assign guru ke mapel (multi-select)

#### Apa yang dilakukan user:

- CRUD mata pelajaran
- Assign/unassign guru pengampu per mapel

#### States:

Empty/Loading/Error standar.

---

### Admin — Jadwal

**URL**: `/admin/jadwal`
**Layout**: Kalender mingguan atau tabel per kelas

#### Apa yang dilihat user:

- Grid jadwal mingguan per kelas: hari × jam, isi mapel + guru pengampu

#### Apa yang dilakukan user:

- Tambah/edit/hapus slot jadwal (kelas, mapel, guru, hari, jam mulai-selesai)
- Validasi bentrok jadwal (guru/kelas sudah ada jadwal di jam yang sama)

#### States:

- **Error**: tampilkan konflik jadwal secara jelas sebelum simpan

---

### Admin — Operasional

**URL**: `/admin/operasional`
**Layout**: Form + tabel pengecualian

#### Apa yang dilihat user:

- Form jam masuk/pulang default per kelas (atau global)
- Tabel hari libur
- Tabel **dispensasi/pengecualian jadwal** (mis. pulang lebih awal untuk tanggal & kelas tertentu) — diinput manual oleh admin sebelum kejadian

#### Apa yang dilakukan user:

- Edit jam operasional default
- Tambah hari libur
- Tambah dispensasi: pilih kelas (atau semua kelas), tanggal, jam pulang pengganti, keterangan

#### States:

- **Empty state**: belum ada dispensasi terjadwal
- **Loading/Error**: standar

---

## 5. Design Constraints

### Responsive Breakpoints

- **Mobile**: < 768px — navigasi primer memakai **dock/bottom tab bar** (bukan navbar atas), konten single column, tabel besar berubah jadi card list
- **Tablet**: 768px–1024px — sidebar admin collapse jadi icon-only, 2 kolom untuk card grid
- **Desktop**: > 1024px — sidebar penuh untuk admin/guru, layout multi-kolom untuk dashboard & rekap

### Accessibility

- Minimum contrast ratio: 4.5:1 untuk body text
- Semua interactive element harus punya focus state yang terlihat jelas
- Icon-only button (termasuk item dock nav) wajib `aria-label`
- Status badge (hadir/izin/sakit/alpa/terlambat) tidak hanya mengandalkan warna — sertakan label teks/ikon untuk yang buta warna

### Browser Support

Chrome, Edge, Safari, Firefox versi terbaru (2 versi terakhir). Kamera scan QR butuh izin akses kamera browser (HTTPS wajib di produksi; untuk demo lokal via XAMPP bisa pakai localhost yang dikecualikan).

---

## 6. Out of Scope

- Notifikasi push/SMS ke orang tua (belum diminta)
- Export laporan ke PDF/Excel otomatis (bisa ditambahkan belakangan)
- Multi-sekolah/multi-tenant (sistem ini untuk satu sekolah)
- Geofencing/lokasi GPS saat scan (sengaja tidak dipakai, sesuai keputusan awal: scan oleh guru yang sudah login cukup sebagai validasi)

---

## 7. Data Model (MySQL via XAMPP, konvensi Laravel 13)

> Penamaan tabel & kolom mengikuti konvensi Laravel: `snake_case`, primary key `id` (bigint unsigned, auto increment), `created_at`/`updated_at` di setiap tabel, foreign key `..._id`. Autentikasi JWT disarankan pakai package `php-open-source-saver/jwt-auth` (penerus `tymon/jwt-auth` yang aktif maintenance untuk Laravel 11+/13).

### `users`

| Kolom                  | Tipe                                      | Keterangan                          |
| ---------------------- | ----------------------------------------- | ----------------------------------- |
| id                     | bigint unsigned, PK                       |                                     |
| name                   | varchar(100)                              |                                     |
| email                  | varchar(150), nullable                    | opsional, tidak dipakai untuk login |
| nis                    | varchar(20), unique, nullable             | login siswa                         |
| nip                    | varchar(20), unique, nullable             | login guru/admin                    |
| password               | varchar(255)                              | hashed (bcrypt)                     |
| role                   | enum('superadmin','admin','guru','siswa') |                                     |
| is_wali_kelas          | boolean, default false                    |                                     |
| is_active              | boolean, default true                     |                                     |
| created_at, updated_at | timestamp                                 |                                     |

### `jurusan`

id, nama, kode, timestamps

### `kelas`

id, nama, tingkat, jurusan_id (FK), wali_kelas_id (FK → users.id), jam_masuk_default (time), jam_pulang_default (time), timestamps

### `kelas_siswa` (pivot)

id, kelas_id (FK), siswa_id (FK → users.id), tahun_ajaran (varchar(9)), timestamps

### `mata_pelajaran` _(tabel baru)_

id, nama, kode, timestamps

### `guru_mapel` _(tabel baru, pivot)_

id, guru_id (FK → users.id), mapel_id (FK → mata_pelajaran.id), timestamps

### `jadwal_pelajaran` _(tabel baru)_

id, kelas_id (FK), mapel_id (FK), guru_id (FK), hari (enum: senin..minggu), jam_mulai (time), jam_selesai (time), timestamps

- Unique constraint: `(kelas_id, hari, jam_mulai)` — cegah bentrok jadwal di kelas yang sama
- Index tambahan: `(guru_id, hari, jam_mulai)` — bantu validasi bentrok jadwal guru

### `absensi_tokens`

id, siswa_id (FK), jadwal_id (FK → jadwal_pelajaran.id), token (varchar(255), unique), tanggal (date), expires_at (timestamp), is_used (boolean, default false), timestamps

### `absensi`

id, siswa_id (FK), jadwal_id (FK → jadwal_pelajaran.id), tanggal (date), status (enum: hadir, terlambat, izin, sakit, alpa), keterangan (varchar(255), nullable), metode (enum: qr, manual, default qr), waktu_scan (timestamp, nullable), diubah_oleh (FK → users.id, nullable — guru yang edit manual), timestamps

- Unique constraint: `(siswa_id, jadwal_id, tanggal)` — cegah duplikat presensi per siswa per sesi mapel per hari

### `scan_logs`

id, siswa_id (FK, nullable jika token tidak valid), guru_id (FK → users.id, yang melakukan scan), status_scan (enum: success, expired, used, duplicate, invalid), ip_address (varchar(45)), raw_payload (json), created_at

### `holidays`

id, tanggal (date), keterangan, timestamps

### `dispensasi_jadwal` _(tabel baru — untuk "pulang pagi tidak sesuai jadwal")_

id, kelas_id (FK, nullable → berlaku untuk semua kelas jika null), tanggal (date), jam_pulang_pengganti (time), keterangan, dibuat_oleh (FK → users.id, admin), timestamps

- Diinput manual oleh admin **sebelum** tanggal berlaku, sesuai keputusan: bukan deteksi otomatis + approval, melainkan admin set jadwal pengganti langsung.

### JWT Auth (catatan implementasi)

- Package: `php-open-source-saver/jwt-auth` (fork aktif dari `tymon/jwt-auth`, kompatibel Laravel 13)
- Login via NIS/NIP → cari user berdasarkan kolom sesuai role → `Auth::attempt` → issue JWT
- Tidak perlu tabel tambahan untuk access token (JWT stateless), tapi pertimbangkan tabel `token_blacklist` bawaan package untuk logout/invalidasi jika dibutuhkan.

---

_— End of PRD.md —_
