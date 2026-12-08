# Task Implementation Breakdown & Sprint Roadmap
## MBG SmartWaste (Sistem Monitoring dan Pengelolaan Sisa Pangan dan Sampah Program Makan Bergizi Gratis)

Dokumen ini memuat roadmap implementasi modular bertahap (Fase 1 sampai Fase 4) lengkap dengan kode tugas SCRUM, acceptance criteria, dan status progres.

---

### Sprint Roadmap Overview

```mermaid
flowchart LR
    F1["Fase 1: Fondasi Sistem & Auth [SELESAI]"] --> F2["Fase 2: Master Data Management [SELESAI]"]
    F2 --> F3["Fase 3: Operasional & Waste Management [SELESAI]"]
    F3 --> F4["Fase 4: Analitik, Rekomendasi & Export [SELESAI]"]
```

---

### Fase 1: Fondasi Sistem, Database, Autentikasi & Layout Dashboard
*Fokus: Inisialisasi proyek Laravel 11, skema database, autentikasi berbasis role, middleware otorisasi, dan struktur UI dashboard modern.*

- [x] **SCRUM-01: Inisialisasi Proyek & Konfigurasi Lingkungan**
  - Setup framework Laravel 11 dengan koneksi database MySQL `mbg_smartwaste`.
  - Install dependencies: `barryvdh/laravel-dompdf`, `maatwebsite/excel`.
  - Setup assets: Tailwind CSS, Alpine.js, Chart.js, Heroicons.
  - Setup disk storage publik & symlink `php artisan storage:link`.

- [x] **SCRUM-02: Migrasi Skema Basis Data Lengkap**
  - Pembuatan tabel migrasi: `users`, `sppgs`, `schools`, `menus`, `productions`, `distributions`, `food_wastes`, `packaging_wastes`.
  - Penetapan foreign key constraints, default value, dan tipe kolom sesuai `DATABASE.md`.

- [x] **SCRUM-03: Eloquent Models & Relasi Entitas**
  - Model `User`: belongsTo Sppg, belongsTo School, hasMany Production, hasMany FoodWaste, helper role check (`isAdmin()`, `isSppg()`, `isSekolah()`).
  - Model `Sppg`: hasMany Users, hasMany Productions.
  - Model `School`: hasMany Users, hasMany Distributions.
  - Model `Menu`: hasMany Productions.
  - Model `Production`: belongsTo Sppg, belongsTo Menu, belongsTo User (creator), hasMany Distributions, hasMany FoodWastes.
  - Model `Distribution`: belongsTo Production, belongsTo School, belongsTo User (confirmer), hasOne FoodWaste, hasOne PackagingWaste.
  - Model `FoodWaste`: belongsTo User (recorder), belongsTo Production, belongsTo Distribution.
  - Model `PackagingWaste`: belongsTo Distribution.

- [x] **SCRUM-04: Database Seeder & Akun Uji Coba**
  - Akun Default:
    - Admin: `admin@mbg.test` | password: `password`
    - Petugas SPPG: `sppg@mbg.test` | password: `password` (terhubung ke SPPG Perdana)
    - Petugas Sekolah: `sekolah@mbg.test` | password: `password` (terhubung ke SDN 01 Pagi)
  - Dummy records realistis: 3 SPPG, 5 Sekolah, 8 Menu makanan bernutrisi, 15 batch produksi, 30 pengiriman distribusi, data sisa pangan dapur & sekolah, serta data timbulan wadah guna ulang.

- [x] **SCRUM-05: Autentikasi & Role Middleware**
  - Controller Autentikasi kustom: Halaman Login elegan dengan preview credential, proses autentikasi session aman, proteksi logout CSRF.
  - Middleware `RoleMiddleware` untuk validasi role pengguna (`role:admin`, `role:admin,petugas_sppg`, `role:petugas_sekolah`).
  - Redirect dinamis berdasarkan role setelah login.

- [x] **SCRUM-06: Layout Dashboard & Sidebar Navigasi Dinamis**
  - Master Layout Blade (`app.blade.php`) dengan Tailwind CSS dan Alpine.js.
  - Sidebar dinamis dengan menu tersaring otomatis sesuai role pengguna yang sedang login.
  - Header profil pengguna, status badge role, dan tombol logout cepat.
  - Toast notification sistem & modal konfirmasi interaktif.

---

### Fase 2: Master Data Management (Admin Level)
*Fokus: Pengelolaan data referensi dasar penunjang operasional Program Makan Bergizi Gratis.*

- [x] **SCRUM-33: CRUD Master Data SPPG (Satuan Pelayanan Program Bergizi)**
  - Tampilan daftar SPPG dengan pencarian, kapasitas produksi, dan status aktif.
  - Form Tambah & Edit SPPG (Kode SPPG, Nama, Alamat, Nama PIC, Telepon, Kapasitas Harian).
  - Hapus SPPG dengan validasi integritas data relasi.
  - Halaman Detail SPPG menampilkan riwayat batch produksi terkait.

- [x] **SCRUM-34: CRUD Master Data Sekolah Penerima**
  - Tampilan direktori sekolah dengan pencarian berdasarkan NPSN atau Nama Sekolah.
  - Form Tambah & Edit Sekolah (NPSN, Nama Sekolah, Alamat, PIC UKS, Telepon, Kuota Siswa).
  - Hapus Sekolah dan audit distribusi logistik.
  - Halaman Detail Sekolah dengan riwayat penerimaan makanan dan tren sisa pangan siswa.

- [x] **SCRUM-35: CRUD Master Menu & Kemasan**
  - Daftar katalog menu gizi: Nama, Kategori (`Makanan Utama`, `Lauk & Sayur`, `Buah & Susu`), Tipe Kemasan (`Wadah Guna Ulang`, `Kemasan Sekali Pakai`), Deskripsi gizi.
  - Form Tambah, Edit, dan Hapus menu makanan.
  - Indikator badge visual untuk wadah ramah lingkungan (guna ulang) vs kemasan sekali pakai.

- [x] **SCRUM-36: Manajemen User & Penugasan Role**
  - Manajemen akun: daftar user dengan filter role (`admin`, `petugas_sppg`, `petugas_sekolah`).
  - Form Tambah & Edit Petugas: nama, email, password, role selector, dan dropdown penugasan unit kerja (SPPG atau Sekolah).
  - Reset password dan toggle aktif/nonaktif akun.

---

### Fase 3: Operasional Harian & Waste Management
*Fokus: Siklus harian dari dapur memasak, logistik pengantaran, penerimaan sekolah, pencatatan limbah sisa pangan, hingga audit sampah kemasan.*

- [x] **SCRUM-39: Pencatatan Produksi Harian SPPG**
  - Input jadwal dan batch masak SPPG: Tanggal Produksi, Pilihan Menu, Target Porsi Rencana, dan Realisasi Porsi Masak.
  - Validasi batas kapasitas harian SPPG agar tidak over-capacity.
  - Status batch produksi dan link cepat untuk alokasi distribusi.

- [x] **SCRUM-40: Distribusi Makanan & Tracking Logistik**
  - Alokasi porsi dari batch produksi ke satu atau beberapa sekolah sasaran.
  - Pelacakan alur status: `Dikemas` ➔ `Dalam Perjalanan` ➔ `Diterima`.
  - Validasi kuota porsi terkirim tidak melebihi sisa hasil produksi.

- [x] **SCRUM-41: Konfirmasi Penerimaan Makanan Sekolah**
  - Dashboard Petugas Sekolah menampilkan daftar pengiriman makanan hari ini yang sedang dalam perjalanan.
  - Tombol aksi Konfirmasi Penerimaan: input porsi diterima aktual, waktu terima fisik, serta catatan selisih/kerusakan.
  - Notifikasi instan jika terjadi selisih porsi terkirim vs porsi diterima.

- [x] **SCRUM-42: Pencatatan Sisa Pangan Dapur SPPG (Kitchen Waste)**
  - Form pencatatan sisa pangan internal dapur SPPG: porsi terbuang, bobot timbangan (kg), kategori penyebab (`Porsi Berlebih`, `Kualitas/Basi`, dll), dan catatan dapur.
  - Otomatis terhubung dengan batch produksi terkait.

- [x] **SCRUM-43 & SCRUM-44: Pencatatan Sisa Pangan Sekolah + Upload Foto Bukti**
  - Petugas sekolah mencatat sisa makanan setelah jam makan siswa selesai.
  - Input: Porsi sisa, bobot sisa (kg), klasifikasi penyebab (`Kurang Diminati Siswa`, `Porsi Berlebih`, `Terlambat Distribusi`, dll).
  - Fitur Upload Bukti Foto timbulan makanan sisa dengan preview instan Alpine.js.
  - Penyimpanan file di storage Laravel dengan link aman.

- [x] **SCRUM-45 & SCRUM-46: Sampah Kemasan & Tracking Wadah Guna Ulang**
  - Pencatatan sampah kemasan sekali pakai (jumlah wadah dan berat kg sampah plastik/kertas).
  - Reverse Logistics Wadah Guna Ulang: jumlah ompreng terkirim vs jumlah ompreng yang dikembalikan oleh pihak sekolah.
  - Indikator status kepulangan wadah (`Belum Dikembalikan`, `Dikembalikan Sebagian`, `Lengkap`).
  - Fitur verifikasi fisik oleh Petugas SPPG saat wadah diterima kembali di dapur untuk pencucian.

---

### Fase 4: Monitoring, Analitik, Rekomendasi Kuota & Export Laporan
*Fokus: Visualisasi data eksekutif, algoritma rekomendasi kuota porsi otomatis, dan pelaporan cetak resmi.*

- [x] **SCRUM-47: Dashboard Metrik & Grafik Interaktif Chart.js**
  - KPI Summary Cards: Total Produksi, Total Distribusi, Total Sisa Pangan (Porsi & Kg), Food Waste Index (%), Tingkat Pengembalian Wadah (%).
  - Grafik 1: Tren Produksi vs Distribusi vs Sisa Pangan (Chart.js Bar/Line).
  - Grafik 2: Distribusi Kategori Penyebab Sisa Makanan (Chart.js Doughnut).
  - Filter rentang tanggal (Hari Ini, 7 Hari Terakhir, 30 Hari, Kustom Rentang Tanggal) & Filter Unit.

- [x] **SCRUM-38: Sistem Rekomendasi Penyesuaian Kuota Porsi Sekolah**
  - Algoritma analitik: Menghitung persentase rata-rata sisa pangan per sekolah per menu.
  - Rekomendasi otomatis:
    - Sisa > 15%: Disarankan penurunan kuota porsi (efisiensi anggaran & reduksi limbah).
    - Sisa 5% - 15%: Evaluasi preferensi menu & variasi lauk.
    - Sisa < 5%: Alokasi porsi optimal.
  - Tabel ringkasan rekomendasi dengan tombol simulasi penyesuaian kuota siswa.

- [x] **SCRUM-37: Export Laporan Komprehensif (PDF & Excel)**
  - Export PDF berstandar laporan formal Program MBG (header kop laporan, tabel distribusi, rincian sisa pangan, tanda tangan penanggung jawab).
  - Export Excel spreadsheet data tabular mentah untuk analisis statistik eksternal.
  - Filter parameter tanggal dan unit SPPG/Sekolah saat melakukan export.
