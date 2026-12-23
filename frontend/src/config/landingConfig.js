/**
 * Konfigurasi Konten Landing Page Binus SportCourt
 * ------------------------------------------------------------------
 * Ubah file ini untuk mengkustomisasi logo, gambar, teks, daftar
 * olahraga, keunggulan, dan kontak pada halaman utama.
 *
 * Tips Gambar & Logo:
 * - Simpan gambar lokal di `frontend/public/images/` lalu isi `/images/nama-file.jpg`
 * - Atau gunakan URL gambar eksternal (https://...)
 */
export const landingConfig = {
  brand: {
    name: 'Binus SportCourt',
    shortCode: 'BS',
    tagline: 'BINUS University Sports Facility',
    logoUrl: '/images/favicon.png',
  },

  hero: {
    badge: 'BINUS Campus Sports Portal',
    title: 'Your Game, Your Court, Your Moment.',
    subtitle:
      'Platform resmi pemesanan fasilitas olahraga kampus BINUS University. Cek ketersediaan lapangan secara real-time, pilih cabang olahraga favorit, dan kelola jadwal latihanmu dalam satu portal terpadu.',
    imageUrl:
      'https://images.unsplash.com/photo-1546519638-68e109498ffc?auto=format&fit=crop&w=1400&q=80',
    imageAlt: 'Indoor Basketball & Multi-Sport Court Binus SportCourt',
    primaryCtaLabel: 'Book Your Court',
    secondaryCtaLabel: 'Explore Facilities',
  },

  about: {
    eyebrow: 'About Binus SportCourt',
    title: 'Satu Platform Terintegrasi untuk Aktivitas Olahraga Kampus',
    description:
      'Binus SportCourt dirancang untuk mendigitalisasi pemesanan University Sports Hall BINUS. Dengan sistem satu lapangan fisik bersama untuk empat cabang olahraga, mahasiswa, dosen, dan staf dapat memesan slot 1 jam secara transparan tanpa bentrok jadwal.',
    benefits: [
      'Akses khusus civitas akademika BINUS dengan validasi email @binus.ac.id',
      'Sistem anti-double-booking otomatis menjaga integritas setiap slot waktu',
      'Persetujuan cepat oleh Facilitator dengan status yang selalu transparan',
    ],
    imageUrl:
      'https://images.unsplash.com/photo-1574629810360-7efbbe195018?auto=format&fit=crop&w=1200&q=80',
    imageAlt: 'Fasilitas Olahraga Kampus BINUS',
  },

  sports: [
    {
      name: 'Futsal',
      tag: 'Indoor Court',
      schedule: '06.00 – 19.00 WIB',
      description: 'Lapangan futsal indoor berstandar kampus untuk latihan tim, UKM, dan sparring.',
      imageUrl:
        'https://images.unsplash.com/photo-1577223625816-7546f13df25d?auto=format&fit=crop&w=900&q=80',
    },
    {
      name: 'Badminton',
      tag: 'Indoor Arena',
      schedule: '06.00 – 19.00 WIB',
      description: 'Area bulu tangkis dengan pencahayaan optimal dan garis lapangan presisi.',
      imageUrl:
        'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?auto=format&fit=crop&w=900&q=80',
    },
    {
      name: 'Basketball',
      tag: 'Full Court',
      schedule: '06.00 – 19.00 WIB',
      description: 'Lapangan bola basket indoor untuk latihan rutin maupun turnamen antar jurusan.',
      imageUrl:
        'https://images.unsplash.com/photo-1519861531473-9200262188bf?auto=format&fit=crop&w=900&q=80',
    },
    {
      name: 'Volleyball',
      tag: 'Indoor Net',
      schedule: '06.00 – 19.00 WIB',
      description: 'Lapangan bola voli indoor yang nyaman dan siap digunakan setiap hari.',
      imageUrl:
        'https://images.unsplash.com/photo-1612872087720-bb876e2e67d1?auto=format&fit=crop&w=900&q=80',
    },
  ],

  howItWorks: [
    {
      step: '01',
      title: 'Login dengan Akun BINUS',
      description: 'Masuk atau daftar menggunakan email resmi @binus.ac.id Anda.',
    },
    {
      step: '02',
      title: 'Pilih Kategori Olahraga',
      description: 'Tentukan cabang olahraga: Futsal, Badminton, Basketball, atau Volleyball.',
    },
    {
      step: '03',
      title: 'Tentukan Tanggal & Jam',
      description: 'Pilih tanggal dan slot waktu 1 jam yang masih tersedia secara real-time.',
    },
    {
      step: '04',
      title: 'Kirim Permintaan Booking',
      description: 'Konfirmasi ringkasan pesanan; slot langsung ditahan selama 30 menit.',
    },
    {
      step: '05',
      title: 'Tunggu Persetujuan Fasilitator',
      description: 'Facilitator meninjau pengajuan Anda dan status terupdate otomatis.',
    },
  ],

  features: [
    {
      key: 'easy',
      title: 'Easy Online Booking',
      description: 'Proses pemesanan lapangan hanya dalam beberapa klik dari desktop maupun mobile.',
    },
    {
      key: 'realtime',
      title: 'Real-Time Availability',
      description: 'Status slot langsung terbarui sehingga Anda terhindar dari jadwal yang bentrok.',
    },
    {
      key: 'centralized',
      title: 'Centralized Facility Management',
      description: 'Pengelolaan fasilitas, jam operasional, dan blokir slot terpusat oleh Facilitator.',
    },
    {
      key: 'transparent',
      title: 'Transparent Booking Status',
      description: 'Pantau status Pending, Confirmed, hingga Booking Finished beserta riwayat lengkapnya.',
    },
  ],

  cta: {
    title: 'Siap Bertanding Hari Ini?',
    subtitle:
      'Cek jadwal lapangan yang masih kosong sekarang dan amankan slot latihan tim Anda bersama Binus SportCourt.',
    buttonLabel: 'Start Booking',
  },

  contact: {
    address: 'University Sports Hall — BINUS @Malang',
    email: 'sportcourt@binus.ac.id',
    phone: '(021) 534-5830',
    hours: 'Setiap Hari, 06.00 – 19.00 WIB',
    copyright: '© 2026 Binus SportCourt — BINUS University Campus Sports Portal.',
  },
}
