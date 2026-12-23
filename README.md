# BinusCourt — Sistem Pemesanan Fasilitas Olahraga Kampus BINUS
## Tentang Project BinusCourt
**BinusCourt** adalah aplikasi web pemesanan fasilitas olahraga kampus BINUS University. Aplikasi ini mengelola **satu fasilitas lapangan fisik bersama** (*single shared physical court*, contoh: *University Sports Hall*) untuk empat cabang olahraga: **Futsal**, **Badminton**, **Basket**, dan **Voli**.

Karena keempat olahraga berbagi lapangan fisik yang sama, sistem memastikan **anti-double-booking**: jika slot pukul 08.00–09.00 WIB sudah dipesan untuk Futsal, slot yang sama otomatis terkunci dan tidak dapat dipesan untuk Badminton, Basket, maupun Voli.

---

## Tujuan Project
1. **Digitalisasi & Transparansi Jadwal**: Memudahkan civitas akademika BINUS (Mahasiswa, Dosen, Staf) melihat ketersediaan slot lapangan secara real-time.
2. **Mencegah Bentrok Jadwal**: Menerapkan penguncian slot atomik di level database (`transaction` + `lockForUpdate`) sehingga tidak ada dua booking aktif pada jam yang sama.
3. **Alur Persetujuan Terstruktur**: Memisahkan peran operasional secara jelas antara **User** (pemesan), **Facilitator** (pengelola fasilitas, approval, jadwal, & laporan), dan **Admin** (administrasi akun & role).
4. **Otomatisasi Status**: Booking `pending` otomatis kedaluwarsa (`expired`) setelah 30 menit jika belum diproses, dan booking `confirmed` yang telah melewati tanggal jadwalnya otomatis berubah menjadi **Booking Finished**.

---

## Fitur Utama

### Halaman Publik & Autentikasi
- **Landing Page Customable** (`/`): Halaman depan informatif yang mudah dikustomisasi (logo, gambar hero, teks, daftar olahraga, kontak) melalui [landingConfig.js](frontend/src/config/landingConfig.js).
- **Login & Register `@binus.ac.id`** (`/login`, `/register`): Validasi ketat domain email `@binus.ac.id` pada frontend dan backend.
- **Light Mode & Dark Mode**: Menggunakan font **Poppins** dan palet warna `#123458`, `#FFD758`, `#F0F0F0`, `#FFFFFF`.

### Portal User
- **Dashboard User**: Ringkasan booking pending/confirmed, jadwal booking terdekat, jam operasional, dan riwayat terbaru.
- **Find a Court / Book**: Pilih tanggal & cabang olahraga, lihat status slot per jam (`Tersedia`, `Pending`, `Terpesan`, `Ditutup`), ajukan booking.
- **My Bookings & Detail**: Cari/filter booking, lihat timeline riwayat status, batalkan booking sebelum waktu mulai.
- **Profil User**: Edit data diri (nama, NIM/University ID, tipe civitas, nomor telepon) serta upload/hapus foto profil.

### Portal Facilitator
- **Dashboard Operasional**: Statistik pending, confirmed hari ini, slot tersedia, utilisasi harian, dan antrean approval.
- **Booking Management**: Approve atau Reject booking `pending` (alasan penolakan wajib diisi).
- **Booking Calendar / Schedule**: Tampilan jadwal harian, mingguan, dan bulanan.
- **Facility Management & Operating Hours**: Kelola fasilitas, cabang olahraga, jam buka/tutup per hari, dan generate slot 1 jam.
- **Availability / Blocked Slots**: Blokir/buka blokir slot untuk maintenance atau acara kampus.
- **Reports & Activity History**: Laporan berbasis `slot_date`, tingkat utilisasi fasilitas, dan riwayat status.

### Portal Admin
- **Admin Dashboard**: Ringkasan total pengguna, akun aktif/nonaktif, distribusi role, serta **Audit Log Akun & Role** yang ringkas dan mudah dibaca.
- **User & Role Management**: Ubah role (`user`, `facilitator`, `admin`) dan aktif/nonaktifkan akun (dengan proteksi agar Admin aktif terakhir tidak terkunci).

---

## Teknologi yang Digunakan
- **Frontend**: Vue 3 (`<script setup>`), Vite, Vue Router, Pinia, Axios, Lucide Icons.
- **Backend**: Laravel 12 (PHP 8.3+), REST API dengan session cookie & CSRF protection.
- **Database**: MySQL 8.

---

## Struktur Direktori
```text
SportCourt-BINUS/
├── backend/                  # Laravel 12 REST API, migrations, seeders, services, tests
├── frontend/                 # Vue 3 + Vite SPA
│   └── src/config/
│       └── landingConfig.js  # Konfigurasi konten, logo, & gambar Landing Page
├── docs/
│   ├── IMPLEMENTATION_NOTES.md
│   └── SPEC_PANDUAN.md       # Spesifikasi arsitektur & aturan bisnis lengkap
└── README.md                 # Dokumentasi utama proyek ini
```

---

## Cara Menjalankan Proyek (Local Development)

### 1. Prasyarat
- PHP 8.3+ & Composer
- Node.js & npm
- MySQL 8

### 2. Setup Backend
```bash
cd backend
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```
*(Opsional di terminal terpisah untuk menjalankan scheduler auto-expire & auto-finish setiap menit)*:
```bash
cd backend
php artisan schedule:work
```

### 3. Setup Frontend
```bash
cd frontend
npm install
npm run dev
```
Aplikasi frontend berjalan di `http://localhost:5173` dan mem-proxy `/api` serta `/storage` ke `http://127.0.0.1:8000`.

---

## Akun Awal (Hasil Seeder)
| Role | Email | Password |
|---|---|---|
| **Facilitator** | `facilitator@binus.ac.id` | `facilitator123` |
| **Admin** | `admin@binus.ac.id` | `admin123` |
| **User** | Daftar melalui halaman `/register` dengan email `@binus.ac.id` | *(sesuai input)* |

---

## Pengujian (Testing)
Jalankan seluruh Unit & Feature Test backend:
```bash
cd backend
php artisan test
```
Build produksi frontend:
```bash
cd frontend
npm run build
```
