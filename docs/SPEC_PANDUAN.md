# BinusCourt — README & Panduan Implementasi Antigravity AI

> **Instruksi utama:** Baca dokumen ini sebelum mengubah repository. Dokumen ini menjadi acuan kebutuhan produk, alur bisnis, arsitektur, halaman, UI/UX, database, dan implementasi. Jangan mengarang keputusan yang belum ditetapkan; tandai sebagai hal yang perlu dikonfirmasi.

## 1. Ringkasan

**BinusCourt** adalah aplikasi web pemesanan fasilitas olahraga kampus BINUS. Pengguna dapat melihat jadwal, memilih olahraga, mengajukan booking, dan memantau status. Facilitator mengelola persetujuan dan operasional fasilitas.

**Stack wajib**
- Frontend: Vue 3 + Vite, Vue Router, Pinia, Axios.
- Backend: Laravel 12, PHP 8.3+ sebagai REST API.
- Database: MySQL 8.
- Authentication: BINUS University SSO; protokol dan detail integrasi menunggu dokumentasi resmi BINUS IT.
- UI: Poppins, warna `#F0F0F0`, `#123458`, `#FFD758`, Light Mode dan Dark Mode.

Backend adalah *single source of truth* untuk autentikasi, role, ketersediaan slot, status booking, dan validasi aturan bisnis. Frontend bertanggung jawab atas tampilan dan interaksi, bukan penegakan aturan kritis.

## 2. Ruang Lingkup dan Aturan Bisnis

### 2.1 Fasilitas dan olahraga

Versi awal menggunakan **satu fasilitas fisik/lapangan bersama** untuk empat jenis olahraga:
- Futsal
- Badminton
- Basket
- Voli

Empat olahraga tersebut bukan empat lapangan berbeda. Jika slot 08.00–09.00 dipakai untuk Futsal, slot yang sama tidak dapat dipakai untuk Badminton, Basket, atau Voli. Struktur database tetap fleksibel agar fasilitas dapat dikembangkan di masa depan.

### 2.2 Jam operasional

Konfigurasi awal:
- Buka setiap hari, pukul **06.00–19.00**.
- Durasi slot **1 jam**.
- Slot: 06–07, 07–08, 08–09, 09–10, 10–11, 11–12, 12–13, 13–14, 14–15, 15–16, 16–17, 17–18, 18–19.

Jam operasional disimpan di database dan dikelola Facilitator. Jangan hardcode jam tersebut di banyak tempat. Gunakan `operating_hours` sebagai sumber konfigurasi slot.

### 2.3 Status booking

| Status | Arti | Dampak pada slot |
|---|---|---|
| `pending` | Menunggu persetujuan | Ditahan |
| `confirmed` | Disetujui | Terpesan |
| `rejected` | Ditolak | Dilepas |
| `cancelled` | Dibatalkan | Dilepas |
| `expired` | Pending melewati batas waktu | Dilepas |
| `completed` | Penggunaan selesai | Riwayat |
| `no_show` | Pemesan tidak hadir | Riwayat |

Aturan:
1. Booking baru berstatus `pending`.
2. Slot langsung ditahan setelah booking berhasil dibuat.
3. `pending` dan `confirmed` adalah booking aktif yang menguasai slot.
4. `rejected`, `cancelled`, dan `expired` melepaskan slot.
5. `completed` dan `no_show` merupakan status historis setelah jadwal penggunaan; jangan melepaskan slot sebelum waktu penggunaannya selesai.
6. Pending kedaluwarsa setelah **30 menit** jika belum diproses Facilitator.
7. Jika Laravel Scheduler berjalan setiap menit, eksekusi expiration dapat terlambat sampai sekitar satu menit. Status final harus ditentukan backend.
8. User hanya dapat membatalkan booking miliknya sebelum waktu mulai. Setelah waktu mulai, pembatalan ditolak backend.
9. Reject wajib menyimpan alasan.
10. Approve/reject hanya dapat dilakukan Facilitator.

### 2.4 Anti-double-booking

Pembuatan, approval, rejection, cancellation, dan expiration harus memakai transaction dan service terpusat. Untuk booking:
- Lock row slot menggunakan `lockForUpdate`.
- Periksa ulang slot dan booking aktif di dalam transaction.
- Urutan lock konsisten: **slot dahulu, reservation kemudian** jika keduanya perlu dikunci.
- Hanya satu request yang boleh berhasil untuk slot yang sama.
- Jangan mengandalkan validasi frontend.
- Jangan membuat unique constraint sederhana pada `reservations.facility_slot_id` jika beberapa riwayat reservation perlu menunjuk slot yang sama. Gunakan transaction/locking dan strategi indeks yang tepat.

## 3. Role dan Hak Akses

### User
- Melihat dashboard, fasilitas, olahraga, jam operasional, dan availability.
- Membuat booking.
- Melihat daftar, detail, status, dan riwayat booking miliknya.
- Membatalkan booking sendiri sesuai batas waktu.
- Melihat profil.

### Facilitator
- Melihat dashboard operasional.
- Melihat seluruh pengguna dan seluruh booking.
- Approve/reject booking pending; rejection wajib memiliki alasan.
- Mengelola fasilitas dan olahraga yang tersedia.
- Mengelola jam operasional dan availability/blocked slots.
- Melihat laporan harian/bulanan dan riwayat aktivitas.

### Admin
- Melihat seluruh pengguna.
- Mengaktifkan/menonaktifkan akun.
- Mengubah role pengguna (`user`, `facilitator`, `admin`).
- Mengelola administrasi akun dan role.

**Batasan matriks saat ini:** operasional booking, fasilitas, jadwal, availability, dan laporan adalah kewenangan Facilitator. Admin berfokus pada akun dan role. Jangan otomatis memberikan kewenangan operasional kepada Admin.

| Fitur | User | Facilitator | Admin |
|---|:---:|:---:|:---:|
| Melihat availability | Ya | Ya | — |
| Membuat booking | Ya | Belum diputuskan | Belum diputuskan |
| Melihat booking sendiri | Ya | — | — |
| Melihat seluruh booking | Tidak | Ya | Tidak |
| Approve/reject | Tidak | Ya | Tidak |
| Mengelola fasilitas/jadwal | Tidak | Ya | Tidak |
| Laporan | Tidak | Ya | Tidak |
| Melihat seluruh pengguna | Tidak | Ya | Ya |
| Mengubah role/status akun | Tidak | Tidak | Ya |

**Belum diputuskan:** apakah Facilitator dan Admin boleh membuat booking pribadi. Untuk versi awal, tampilkan alur booking hanya bagi User sampai ada keputusan baru.

Tipe civitas (mahasiswa/dosen/staf) harus terpisah dari role aplikasi. Jangan menentukan role dari email atau input bebas.

## 4. Arsitektur

```text
Browser
  -> Vue 3 (Vue Router, Pinia, Axios)
  -> HTTPS / JSON REST API
  -> Laravel 12 (Auth, Middleware, Policies, Requests, Services)
  -> MySQL 8
```

### Tanggung jawab frontend
- Menampilkan halaman, kalender, tabel, form, modal, badge, dan notifikasi.
- Mengirim request ke API dan menampilkan response.
- Menyediakan loading, empty, error, success state.
- Menyimpan preferensi UI seperti tema.
- Tidak menentukan sendiri ketersediaan atau status final booking.

### Tanggung jawab backend
- Autentikasi dan otorisasi.
- Validasi input dan ownership.
- Aturan bisnis dan transisi status.
- Transaction, row locking, anti-double-booking.
- Penyimpanan data, status history, audit log.
- Response API konsisten.

### SSO
Jangan mengasumsikan OIDC atau SAML sebelum BINUS IT mengonfirmasi. Selama development, gunakan mock authentication khusus local environment. Mock auth tidak boleh aktif di production. Jangan menaruh SSO client secret atau secret lain di frontend/variabel `VITE_*`. Strategi session/cookie atau token harus ditentukan berdasarkan rancangan SSO resmi, termasuk CORS dan CSRF.

## 5. Design System UI/UX

### 5.1 Visual

Arah desain: modern, clean, profesional, mudah dipahami, dan responsif.

| Token | Warna | Penggunaan |
|---|---|---|
| Primary | `#123458` | Sidebar, heading, tombol utama |
| Accent | `#FFD758` | CTA, highlight, badge penting |
| Light background | `#F0F0F0` | Latar halaman |
| White | `#FFFFFF` | Card dan surface |

Gunakan warna aksen secara terukur. Jaga kontras teks dan jangan menggunakan warna saja untuk menyampaikan status.

### 5.2 Poppins

Gunakan Poppins sebagai font utama:

```css
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');

html, body {
  font-family: 'Poppins', sans-serif;
}
```

Hierarki awal:
- Page title: 24–32px, weight 600–700.
- Section title: 18–22px, weight 600.
- Body: 14–16px.
- Label/helper: 12–14px.

### 5.3 Theme tokens

```css
:root {
  color-scheme: light;
  --color-primary: #123458;
  --color-accent: #FFD758;
  --color-page: #F0F0F0;
  --color-surface: #FFFFFF;
  --color-surface-muted: #E7EAF0;
  --color-text: #123458;
  --color-text-muted: #64748B;
  --color-border: #D8DEE8;
}

.dark {
  color-scheme: dark;
  --color-primary: #8DB7E3;
  --color-accent: #FFD758;
  --color-page: #101923;
  --color-surface: #172535;
  --color-surface-muted: #203247;
  --color-text: #F0F0F0;
  --color-text-muted: #A9B8C8;
  --color-border: #34485D;
}
```

Dark mode:
- Toggle ada di topbar.
- Simpan preferensi tema di localStorage.
- Terapkan tema sedini mungkin untuk mencegah flash tema.
- Seluruh page, table, modal, dropdown, form, chart, kalender, dan empty/error state harus mendukung dua tema.
- Pastikan kontras badge dan status tetap baik.

### 5.4 Komponen UI

Buat komponen reusable:
- Sidebar, Topbar, Breadcrumb.
- Dashboard stat card.
- Data table (search, filter, pagination).
- Calendar/date picker.
- Time slot card.
- Status badge.
- Confirmation/rejection dialog.
- Toast notification.
- Form field dan validation message.
- Loading skeleton, empty state, error state.

Gunakan radius 10–16px, shadow lembut, spacing konsisten, icon set konsisten (misalnya Lucide), hover/focus/disabled/loading states, dan layout desktop/tablet/mobile. Pastikan keyboard navigation dan visible focus.

## 6. Peta Halaman

Gunakan layout dan navigasi berdasarkan role. Sembunyikan menu yang tidak berhak diakses, tetapi backend tetap wajib memvalidasi setiap endpoint.

### 6.1 Public/Auth
**Login**
- Brand BinusCourt, headline dan deskripsi singkat.
- Tombol Login with BINUS Account.
- Ilustrasi olahraga dan footer.
- Development dapat memakai mock login; production memakai SSO resmi.
- Setelah login, ambil profil/role dari backend dan arahkan ke dashboard yang sesuai.

**403 / Unauthorized:** akses ditolak, sediakan navigasi kembali.
**404:** halaman tidak ditemukan dengan design system yang sama.

### 6.2 User pages

**User Dashboard**
- Greeting.
- Ringkasan booking pending dan confirmed.
- Booking berikutnya.
- Riwayat terbaru.
- CTA Book a Court.
- Jam operasional dan informasi fasilitas.
- Statistik harus dari API; jika belum ada data, tampilkan empty state, bukan angka dummy.

**Find a Court / Booking**
- Pilih tanggal dan olahraga.
- Tampilkan satu fasilitas fisik yang dipakai bersama.
- Tampilkan jam operasional dan slot per jam.
- Status: Available, Pending/Reserved, Booked, Blocked.
- User memilih slot, melihat ringkasan, lalu konfirmasi.
- Backend memvalidasi ulang slot secara atomik.
- Jika konflik, tampilkan pesan dan refresh availability.

**Booking Review**
- Ringkasan tanggal, jam, fasilitas, olahraga, identitas.
- Jelaskan bahwa booking menunggu persetujuan.
- Tombol kembali dan konfirmasi; cegah double submit.

**My Bookings**
- Tabel booking sendiri.
- Search booking code, filter status/tanggal, sort, pagination.
- Detail dan cancel jika memenuhi aturan.

**Booking Detail**
- Booking code, fasilitas, olahraga, tanggal, jam, status, waktu pengajuan.
- Reviewer/rejection reason jika ada.
- Expiration info jika expired.
- Status history.
- Tombol cancel hanya bila valid.

**Profile**
- Nama, University ID, email, tipe civitas jika tersedia, role, status akun.
- Data identitas SSO read-only kecuali backend menyediakan mekanisme perubahan resmi.

### 6.3 Facilitator pages

**Facilitator Dashboard**
- Pending bookings.
- Confirmed bookings hari ini.
- Total booking hari ini.
- Available slots hari ini.
- Daftar pengajuan terbaru.
- Jadwal hari ini, kalender ringkas, utilisasi, quick links.
- Definisi metrik harus konsisten dan bersumber dari API.

**Booking Management**
- Seluruh booking, search, filter status/tanggal/olahraga, sort, pagination.
- Detail booking.
- Approve atau reject pending; alasan reject wajib.
- Simpan status history dan audit log.
- Hanya booking pending yang belum expired boleh diproses.

**Booking Calendar / Schedule**
- Tampilan harian/mingguan/bulanan.
- Filter olahraga/status.
- Penanda pending, confirmed, blocked, available.
- Klik jadwal untuk detail.
- Satu timeline fasilitas fisik bersama.

**User Directory**
- Daftar semua pengguna, search nama/ID/email, filter role/status/tipe civitas jika tersedia.
- Facilitator hanya melihat data, tidak mengubah role.

**Facility Management**
- Daftar/tambah/edit/aktif-nonaktif fasilitas.
- Kelola olahraga yang tersedia pada fasilitas.
- Seed awal satu fasilitas (nama contoh: University Sports Hall) dan empat olahraga.
- Nonaktifkan daripada menghapus data yang memiliki histori.

**Operating Hours**
- Kelola hari buka/tutup dan jam buka/tutup.
- Validasi jam tutup setelah jam buka.
- Preview slot.
- Perubahan jadwal tidak boleh merusak booking aktif/historis.

**Availability / Blocked Slots**
- Pilih tanggal dan rentang waktu.
- Blokir slot dengan alasan (maintenance/event).
- Lihat dan batalkan blokir.
- Jangan blokir slot yang sudah memiliki pending/confirmed tanpa menyelesaikan konflik terlebih dahulu.

**Reports**
- Booking harian/bulanan, per olahraga, per status, utilisasi, tren tanggal.
- Filter periode, olahraga, status.
- Hitung berdasarkan tanggal penggunaan/slot (`slot_date`), bukan hanya `created_at`.
- Definisikan formula utilisasi secara eksplisit.

**Activity / Status History**
- Tampilkan perubahan status booking dan aktivitas operasional sesuai hak akses.

### 6.4 Admin pages

**Admin Dashboard**
- Total pengguna, akun aktif/nonaktif, jumlah role, pengguna baru jika tersedia.
- Jangan mencampur statistik booking operasional kecuali requirement berubah.

**User & Role Management**
- Daftar seluruh pengguna, search nama/ID/email, filter role/status.
- Detail user.
- Ubah role: User, Facilitator, Admin.
- Aktif/nonaktifkan akun.
- Catat perubahan dalam audit log.
- Cegah kondisi semua Admin terkunci/nonaktif.
- Perubahan role berlaku pada request berikutnya.

## 7. Frontend Routes

```text
/login
/403
/404

/user/dashboard
/user/book
/user/bookings
/user/bookings/:id
/user/profile

/facilitator/dashboard
/facilitator/bookings
/facilitator/bookings/:id
/facilitator/schedule
/facilitator/users
/facilitator/facilities
/facilitator/operating-hours
/facilitator/availability
/facilitator/reports
/facilitator/activity

/admin/dashboard
/admin/users
/admin/users/:id
/admin/profile
```

Gunakan Vue Router meta (`requiresAuth`, `roles`) dan navigation guard untuk UX. Backend tetap mengembalikan `401` untuk unauthenticated dan `403` untuk unauthorized. Pulihkan session dari backend setelah refresh. Jangan menyimpan token sensitif sembarangan di localStorage.

## 8. Struktur Folder

### Root

```text
BinusCourt/
├── frontend/
├── backend/
├── docs/
└── README.md
```

### Frontend

```text
frontend/src/
├── assets/{images,styles}/
├── components/{common,layout,dashboard,booking,calendar,tables,forms}/
├── layouts/
│   ├── AuthLayout.vue
│   ├── UserLayout.vue
│   ├── FacilitatorLayout.vue
│   └── AdminLayout.vue
├── pages/{auth,user,facilitator,admin,errors}/
├── router/index.js
├── stores/{auth,booking,theme}.js
├── services/{api,auth,booking,facility,user,report}.js
├── composables/
├── utils/
├── App.vue
└── main.js
```

### Backend

```text
backend/app/
├── Enums/
├── Http/{Controllers/Api,Middleware,Requests,Resources}/
├── Models/
├── Policies/
├── Services/
│   ├── BookingService.php
│   ├── AvailabilityService.php
│   └── SlotGenerationService.php
└── Console/Commands/

backend/database/{migrations,seeders,factories}/
backend/routes/{api.php,console.php}
backend/tests/{Feature,Unit}/
```

Jangan menaruh seluruh business logic di controller. Gunakan service untuk aturan bisnis dan transaction.

## 9. Database Design

Tabel inti:

1. **users**: `id`, `sso_subject`, `university_id`, `name`, `email`, `user_type` (opsional), `role`, `is_active`, `last_login_at`, timestamps.
2. **facilities**: `id`, `name`, `location`, `description`, `is_active`, timestamps.
3. **sports**: `id`, `name`, `description`, timestamps.
4. **facility_sports**: `id`, `facility_id`, `sport_id`, timestamps; unique pasangan facility/sport.
5. **operating_hours**: `id`, `facility_id`, `day_of_week`, `open_time`, `close_time`, `is_open`, timestamps; unique facility/day.
6. **facility_slots**: `id`, `facility_id`, `slot_date`, `start_time`, `end_time`, `status` (`available`, `pending`, `booked`, `blocked`), timestamps; unique facility/date/start_time.
7. **reservations**: `id`, `booking_code`, `user_id`, `facility_id`, `sport_id`, `facility_slot_id`, `status`, `reviewed_by`, `reviewed_at`, `rejection_reason`, `expires_at`, `cancelled_at`, timestamps.
8. **reservation_status_histories**: `id`, `reservation_id`, `changed_by`, `old_status`, `new_status`, `notes`, `created_at`.
9. **audit_logs**: `id`, `user_id`, `action`, `entity_type`, `entity_id`, `metadata` JSON, `created_at`.

Index yang dipertimbangkan pada reservations: `(user_id,status)`, `(facility_slot_id,status)`, `(status,expires_at)`, `(facility_id,created_at)`. Validasi bahwa facility reservation sama dengan facility slot dan sport terhubung ke facility tersebut. Hanya satu booking aktif (`pending`/`confirmed`) boleh menempati slot.

Gunakan foreign key dan kebijakan delete yang aman. Prioritaskan soft-delete/nonaktifkan untuk data yang memiliki histori. Status string dapat divalidasi melalui PHP enum/validation/check constraint. Slot generator harus membaca operating hours, mendukung hari tutup, dan mencegah slot ganda.

## 10. Alur Sistem Runtut

### Login
1. User membuka Login Page.
2. Memilih login BINUS.
3. SSO resmi mengautentikasi user (mock hanya local development).
4. Backend memvalidasi identitas dan mapping user.
5. Backend memeriksa `is_active` dan mengambil role.
6. Frontend mengambil `/api/me`.
7. Redirect ke dashboard berdasarkan role dari backend.

### Cek availability
1. User memilih tanggal dan olahraga.
2. Frontend meminta availability ke API.
3. Backend membaca operating hours, slots, blocked slots, dan active reservations.
4. Backend mengembalikan status setiap slot.
5. Frontend menampilkan slot yang bisa/tidak bisa dipilih.

### Create booking
1. User memilih slot available.
2. Frontend menampilkan review.
3. User konfirmasi.
4. Backend validasi user, tanggal, olahraga, fasilitas, slot, dan aturan.
5. Backend memulai transaction dan lock slot.
6. Backend cek ulang tidak ada active reservation dan slot tidak blocked.
7. Backend membuat reservation `pending`, `expires_at` 30 menit, status slot ditahan.
8. Simpan status history dan audit log.
9. Commit.
10. Frontend menampilkan booking code dan status pending.

### Approve/reject
1. Facilitator membuka Booking Management.
2. Memilih booking pending dan melihat detail.
3. Approve atau reject (reject wajib alasan).
4. Backend transaction, lock slot lalu reservation, cek ulang status dan expiry.
5. Ubah status, perbarui slot, simpan history dan audit log.
6. Commit dan tampilkan status terbaru kepada User.

### Expiration
1. Laravel Scheduler menjalankan command secara berkala.
2. Cari pending dengan `expires_at` yang lewat.
3. Untuk setiap booking, transaction dan lock slot lalu reservation.
4. Re-check status/time.
5. Ubah menjadi `expired`, lepaskan slot, simpan history/audit.
6. Commit.

### Cancellation
1. User membuka booking miliknya.
2. Backend verifikasi ownership, status, dan waktu mulai.
3. Jika valid, ubah menjadi `cancelled` dalam transaction.
4. Lepaskan slot, simpan history/audit.
5. Frontend refresh data.

### Reports
1. Facilitator memilih periode/filter.
2. Frontend meminta report API.
3. Backend agregasi berdasarkan tanggal penggunaan (`slot_date`).
4. Frontend menampilkan KPI, chart, dan tabel.

## 11. REST API Draft

Endpoint berikut adalah rancangan kontrak, bukan klaim bahwa sudah tersedia.

```http
GET    /api/me
POST   /api/logout

GET    /api/user/dashboard
GET    /api/facilitator/dashboard
GET    /api/admin/dashboard

GET    /api/facilities
GET    /api/facilities/{facility}
POST   /api/facilities
PUT    /api/facilities/{facility}
GET    /api/sports
PUT    /api/facilities/{facility}/sports

GET    /api/availability?date=YYYY-MM-DD&sport_id=1
GET    /api/facilities/{facility}/operating-hours
PUT    /api/facilities/{facility}/operating-hours
POST   /api/facilities/{facility}/slots/generate
POST   /api/slots/{slot}/block
DELETE /api/slots/{slot}/block

GET    /api/reservations
POST   /api/reservations
GET    /api/reservations/{reservation}
POST   /api/reservations/{reservation}/cancel
POST   /api/reservations/{reservation}/approve
POST   /api/reservations/{reservation}/reject
GET    /api/reservations/{reservation}/history

GET    /api/users
GET    /api/users/{user}
PATCH  /api/users/{user}/role
PATCH  /api/users/{user}/status

GET    /api/reports/summary
GET    /api/reports/bookings
GET    /api/reports/utilization
```

Gunakan Form Request, API Resource, Middleware/Policy, dan Service. Response JSON harus konsisten, misalnya:

```json
{
  "success": true,
  "message": "Reservation created successfully.",
  "data": {
    "id": 123,
    "booking_code": "BC-2026-000123",
    "status": "pending"
  }
}
```

HTTP status yang disarankan: `200/201` sukses, `401` belum login, `403` dilarang, `404` tidak ditemukan, `409` konflik slot/status, `422` validasi, `500` kesalahan server. Jangan kirim stack trace ke production.

## 12. Frontend State dan UX

Setiap page yang mengambil data harus memiliki loading, empty, error, retry jika relevan, dan success feedback. Status label:
- `pending` → Menunggu Persetujuan
- `confirmed` → Disetujui
- `rejected` → Ditolak
- `cancelled` → Dibatalkan
- `expired` → Kedaluwarsa
- `completed` → Selesai
- `no_show` → Tidak Hadir
- `available` → Tersedia
- `blocked` → Ditutup

Tampilkan teks/icon bersama warna. Validasi frontend hanya membantu UX; backend tetap memvalidasi. Tetapkan timezone aplikasi secara eksplisit, untuk operasional awal gunakan `Asia/Jakarta` kecuali deployment menentukan lain. Format waktu harus konsisten.

## 13. Security

- Semua endpoint privat memerlukan autentikasi.
- Backend wajib menerapkan role middleware/policy.
- Verifikasi ownership saat User membaca/membatalkan booking.
- Hanya Facilitator dapat memproses booking dan mengelola fasilitas/jadwal/laporan.
- Hanya Admin dapat mengubah role/status akun.
- Jangan percaya `role`, `user_id`, `reviewed_by`, atau status dari browser tanpa validasi server.
- Gunakan Eloquent/parameterized query dan validasi input.
- Konfigurasi CSRF/session/CORS dengan benar sesuai strategi auth.
- Jangan commit `.env`, password, token, atau SSO secret.
- Jangan log credential/token.
- Catat tindakan administratif dalam audit log.
- Gunakan HTTPS, rate limiting, backup, dan `APP_DEBUG=false` di production.

## 14. Setup Development

Prasyarat: PHP 8.3+, Composer, Node.js yang kompatibel dengan Vite, npm, MySQL 8, Git.

```bash
mkdir BinusCourt
cd BinusCourt
composer create-project laravel/laravel:^12.0 backend
npm create vite@latest frontend -- --template vue
cd frontend
npm install
npm install vue-router pinia axios
```

Buat database:

```sql
CREATE DATABASE binuscourt
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Backend `.env` contoh:

```env
APP_NAME=BinusCourt
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=binuscourt
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan backend:

```bash
cd backend
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

Frontend `.env`:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api
```

Jalankan frontend:

```bash
cd frontend
npm run dev
```

`VITE_*` hanya untuk konfigurasi publik, bukan secret. **Peringatan:** `php artisan migrate:fresh --seed` menghapus seluruh tabel/data. Gunakan hanya pada database development yang boleh di-reset.

## 15. Testing & Acceptance Criteria

### Booking
- User dapat melihat slot dan membuat booking.
- Booking baru pending dan slot langsung ditahan.
- Concurrent request untuk slot sama tidak menghasilkan dua booking aktif.
- Slot pending/confirmed/blocked tidak dapat dipesan.
- User tidak dapat membatalkan booking orang lain atau setelah waktu mulai.
- Pending lewat 30 menit menjadi expired.
- Rejected/cancelled/expired melepaskan slot.

### Authorization
- User tidak dapat mengakses endpoint Facilitator/Admin.
- Facilitator dapat melihat semua booking dan approve/reject pending.
- Facilitator tidak dapat mengubah role.
- Admin dapat mengubah role/status akun.
- User nonaktif tidak dapat memakai aplikasi.

### Facility & UI
- Slot mengikuti operating hours dan hari tutup.
- Tidak ada slot duplikat.
- Perubahan jadwal tidak merusak booking.
- Semua halaman responsif, memakai Poppins, Light/Dark Mode.
- Semua tabel/form memiliki loading, empty, error, validation state.

Buat Feature Test untuk authentication, role authorization, create/concurrent booking, approve/reject, expiration, cancellation, operating hours, reports. Buat Unit Test untuk service bisnis.

## 16. Tahapan Implementasi

1. **Foundation:** setup repo, Laravel, Vue, MySQL, Axios, design tokens, Poppins, theme, role layouts.
2. **Database:** migrations, models, relationships, enums, seeders, factories.
3. **Authentication:** mock auth lokal, `/api/me`, middleware, policies, route guards, SSO integration point.
4. **Facility & availability:** CRUD fasilitas, sports, operating hours, slot generator, availability, blocked slots.
5. **Booking engine:** BookingService, transaction/locking, booking code, create, list, detail, cancellation.
6. **Approval & expiration:** Facilitator queue, approve/reject, rejection reason, status history, scheduler, audit.
7. **Dashboards & reports:** tiga dashboard, calendar, directory, report API dan visualisasi.
8. **Quality & deployment:** responsive, accessibility, tests, security review, HTTPS, scheduler, backup, monitoring.

Jangan melompat ke dashboard yang memakai data palsu sebelum kontrak API dan database dipahami.

## 17. Instruksi Khusus untuk Antigravity AI

1. Baca README ini sepenuhnya sebelum coding.
2. Periksa repository dan file yang sudah ada; jangan menimpa implementasi yang berfungsi tanpa inspeksi.
3. Buat rencana perubahan per tahap dan implementasikan secara incremental.
4. Gunakan Vue 3 Composition API dengan `<script setup>`.
5. Pisahkan page, component, layout, store, composable, dan API service.
6. Gunakan satu Axios instance terpusat.
7. Gunakan Laravel 12 migrations, models, Form Requests, Resources, Middleware, Policies, dan Services.
8. Controller harus tipis; business logic berada di service.
9. Semua perubahan booking yang memengaruhi slot wajib transaction + row locking + re-check state.
10. Semua endpoint harus memiliki authorization backend.
11. Gunakan satu design system untuk seluruh role; warna harus berasal dari token, bukan nilai acak.
12. Dark mode harus mencakup seluruh komponen dan halaman.
13. Jangan membuat data dummy seolah data produksi. Jika API belum ada, tandai mock data secara jelas dan pisahkan dari service.
14. Jangan menganggap SSO aktif sebelum protokol dan integrasi resmi tersedia.
15. Jangan mengubah business rules atau schema tanpa migration dan pembaruan dokumentasi.
16. Jika requirement ambigu, jangan menebak. Dokumentasikan asumsi dan minta konfirmasi.
17. Prioritas: business rules → security → data integrity → booking correctness → UI/UX → responsive/accessibility → performance.

**Definition of Done:** UI responsif; API nyata atau mock berlabel; validasi frontend/backend; authorization; loading/empty/success/error state; dark mode; tidak ada error console yang diketahui; test relevan lulus; README diperbarui jika kontrak berubah.

## 18. Hal yang Belum Final

Jangan mengarang:
1. Protokol, URL, credential, dan callback BINUS SSO.
2. Apakah Facilitator/Admin boleh membuat booking pribadi.
3. Nama resmi, lokasi, dan kontak fasilitas.
4. Apakah notifikasi email/in-app wajib pada versi pertama.
5. Apakah export PDF/Excel diperlukan.
6. Apakah durasi lebih dari satu jam akan didukung.
7. Formula final utilisasi fasilitas.
8. Field identitas yang benar-benar disediakan SSO.

## 19. Ringkasan

BinusCourt mengelola satu fasilitas olahraga fisik bersama untuk Futsal, Badminton, Basket, dan Voli. User membuat booking yang langsung menahan slot dalam status pending. Facilitator menyetujui/menolak dan mengelola fasilitas, jadwal, availability, booking, serta laporan. Pending yang tidak diproses selama 30 menit menjadi expired. Admin mengelola akun dan role.

Bangun dengan Vue 3 + Laravel 12 + MySQL 8. Backend adalah sumber kebenaran. UI harus modern, responsif, menggunakan Poppins, warna `#F0F0F0`, `#123458`, `#FFD758`, dan mendukung Light/Dark Mode. Ikuti alur implementasi dan instruksi AI di dokumen ini.
