# BinusCourt — Catatan Implementasi & Asumsi (Menunggu Konfirmasi)

Dokumen ini mencatat keputusan implementasi sementara yang menunggu konfirmasi resmi sesuai Bagian 18 pada `README.md`.

## 1. Autentikasi Email `@binus.ac.id`
- Sesuai permintaan perubahan, sistem tidak menggunakan integrasi BINUS SSO eksternal maupun mock login switcher, melainkan autentikasi berbasis session & password dengan validasi domain `@binus.ac.id` (`POST /api/auth/register` dan `POST /api/auth/login`).
- Akun awal yang di-seed melalui `DatabaseSeeder`:
  - Facilitator: `facilitator@binus.ac.id` (role `facilitator`)
  - Admin: `admin@binus.ac.id` (role `admin`)
- Pengguna baru yang mendaftar melalui `/api/auth/register` wajib menggunakan email `@binus.ac.id` dan otomatis diberi role `user`.

## 2. Role & Hak Akses Booking
- Sesuai Bagian 3 (`README.md`), alur pembuatan booking saat ini dibatasi hanya untuk role `User` (`ReservationPolicy::create` mengembalikan `false` untuk `Facilitator` dan `Admin`).

## 3. Data Awal Fasilitas
- Fasilitas awal di-seed sebagai **University Sports Hall** (`BINUS University Campus (Menunggu konfirmasi detail resmi)`), dengan empat cabang olahraga bersama: **Futsal**, **Badminton**, **Basket**, dan **Voli**, jam operasional awal **06:00–19:00 WIB** setiap hari.

## 4. Formula Utilisasi Laporan
- Utilisasi dihitung berdasarkan `slot_date` pada `facility_slots`:
  - `operational_slots = total_slots - blocked_slots`
  - `occupied_slots` = jumlah slot dalam rentang tanggal yang memiliki reservasi berstatus `confirmed`, `completed`, atau `no_show`
  - `utilization_percent = (occupied_slots / operational_slots) * 100`

## 5. Penjadwalan Kedaluwarsa (Pending 30 Menit)
- Command `php artisan reservations:expire-pending` dijadwalkan setiap menit di `routes/console.php`. Di production, jalankan `php artisan schedule:work` atau cron `* * * * * php /path/to/backend/artisan schedule:run`.
