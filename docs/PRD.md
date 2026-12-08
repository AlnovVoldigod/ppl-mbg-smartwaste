# Product Requirements Document (PRD)
## MBG SmartWaste (Sistem Monitoring dan Pengelolaan Sisa Pangan dan Sampah Program Makan Bergizi Gratis)

### 1. Ringkasan Eksekutif & Latar Belakang
Program Makan Bergizi Gratis (MBG) adalah program strategis nasional yang bertujuan meningkatkan status gizi anak sekolah di seluruh Indonesia. Namun dalam implementasinya di lapangan, terdapat tantangan operasional krusial:
1. **Food Waste (Sisa Pangan):** Terjadinya sisa makanan di dapur SPPG (Satuan Pelayanan Program Bergizi) maupun di sekolah penerima akibat ketidaksesuaian porsi, preferensi rasa/minat siswa, distribusi terlambat, atau penurunan mutu makanan.
2. **Packaging Waste (Sampah Kemasan):** Peningkatan volume timbulan sampah plastik/kertas sekali pakai serta resiko kehilangan inventaris wadah makan guna ulang (*ompreng/reusable container*).
3. **Ketiadaan Data Terintegrasi:** Belum tersedianya sistem pencatatan terpusat dan analitik real-time yang menghubungkan rantai pasok SPPG dengan sekolah untuk merekomendasikan penyesuaian kuota porsi secara presisi.

**MBG SmartWaste** hadir sebagai platform web berbasis Laravel 11, Blade, Tailwind CSS, Alpine.js, dan MySQL yang memfasilitasi monitoring, pencatatan limbah pangan & kemasan, tracking distribusi, verifikasi wadah guna ulang, serta analitik rekomendasi adaptif kuota porsi.

---

### 2. Role Pengguna & Matriks Hak Akses

Aplikasi memiliki 3 (tiga) role pengguna dengan hak akses terisolasi dan spesifik:

| Fitur / Modul | Admin Sistem | Petugas SPPG | Petugas Sekolah |
|---|:---:|:---:|:---:|
| **Dashboard Global & Metrik Nasional/Kota** | Full Access | SPPG Terkait | Sekolah Terkait |
| **Kelola Master SPPG (CRUD)** | ✅ Full | ❌ Read Only Profil | ❌ No Access |
| **Kelola Master Sekolah (CRUD)** | ✅ Full | ❌ Read Only | ❌ Read Only Profil |
| **Kelola Master Menu & Kemasan (CRUD)** | ✅ Full | 👁️ Read Only | 👁️ Read Only |
| **Manajemen Pengguna & Penugasan Role** | ✅ Full | ❌ No Access | ❌ No Access |
| **Pencatatan Produksi Harian SPPG** | ✅ Read & Manage | ✅ Create/Edit (Dapurnya) | ❌ No Access |
| **Tracking Pengiriman & Distribusi** | ✅ Read & Manage | ✅ Buat & Update Status | ❌ Read Only status |
| **Konfirmasi Penerimaan Makanan Sekolah** | ✅ Read & Audit | ❌ Read Only | ✅ Input & Konfirmasi |
| **Pencatatan Sisa Pangan Dapur SPPG** | ✅ Read & Audit | ✅ Input (Sumber: SPPG) | ❌ No Access |
| **Pencatatan Sisa Pangan Sekolah + Foto** | ✅ Read & Audit | 👁️ Read Only | ✅ Input (Sumber: School) |
| **Pencatatan Sampah Kemasan & Wadah** | ✅ Read & Audit | 👁️ Read Only | ✅ Input Jumlah & Status |
| **Verifikasi Pengembalian Wadah Guna Ulang** | ✅ Read & Verify | ✅ Verifikasi Penerimaan | ❌ No Access |
| **Rekomendasi Penyesuaian Kuota Porsi** | ✅ Full Analytics | 👁️ Read Filtered | 👁️ Read Filtered |
| **Export Laporan (PDF & Excel)** | ✅ Full Export | ✅ Filter SPPG | ✅ Filter Sekolah |

#### Deskripsi Spesifik Role:
1. **Admin Sistem (`admin`)**:
   - Memegang otorisasi penuh atas Master Data: SPPG, Sekolah, Menu Makanan, Jenis Kemasan, serta Master User.
   - Mengelola akun petugas dan mengaitkannya ke unit SPPG atau Sekolah yang bersangkutan.
   - Memantau seluruh dashboard analitik, tren sisa pangan harian/bulanan, evaluasi efisiensi pengiriman, serta mengunduh laporan komprehensif (PDF & Excel).

2. **Petugas SPPG (`petugas_sppg`)**:
   - Beroperasi di tingkat dapur pusat pelayanan makanan bergizi.
   - Mencatat rencana & realisasi porsi produksi harian berdasarkan menu yang ditentukan.
   - Mengatur pengiriman makanan ke sekolah tujuan dengan tracking status (`Dikemas` ➔ `Dalam Perjalanan` ➔ `Diterima`).
   - Mencatat sisa pangan yang terjadi di dapur SPPG (misal sisa bahan baku berlebih, gagal olah, kelebihan porsi masak).
   - Memeriksa dan memverifikasi pengembalian wadah makan guna ulang yang dikirimkan kembali oleh pihak sekolah.

3. **Petugas Sekolah (`petugas_sekolah`)**:
   - Beroperasi di titik akhir konsumsi (SD, SMP, SMA binaan).
   - Melakukan konfirmasi penerimaan pengiriman makanan (mencocokkan porsi terkirim vs porsi diterima, serta mencatat catatan selisih/kondisi).
   - Mencatat data sisa pangan sisa makan siswa (porsi & bobot kg), mengklasifikasikan kategori penyebab, dan mengunggah foto bukti sisa makanan.
   - Mencatat timbulan sampah kemasan sekali pakai (jumlah item & bobot kg) dan mendata jumlah wadah guna ulang yang dikembalikan ke SPPG.

---

### 3. Fitur Utama & Alur Bisnis

#### A. Master Data & Manajemen User
- **Master SPPG:** Kode unik SPPG, Nama SPPG, Alamat lengkap, Nama PIC, No Telepon/WhatsApp, dan Kapasitas Produksi Harian (porsi/hari).
- **Master Sekolah:** NPSN unik, Nama Sekolah, Alamat, Nama PIC UKS/Koordinator MBG, No Telepon, dan Kuota Siswa Terdaftar.
- **Master Menu & Kemasan:** Nama menu hidangan, Kategori (`Makanan Utama`, `Lauk & Sayur`, `Buah & Susu`), Tipe Kemasan (`Wadah Guna Ulang`, `Kemasan Sekali Pakai`), deskripsi nilai gizi/komposisi.
- **Manajemen User:** Nama, Email unik, Password (bcrypt), Role (`admin`, `petugas_sppg`, `petugas_sekolah`), relasi opsional `sppg_id` atau `school_id`, serta upload avatar.

#### B. Produksi Harian & Distribusi Makanan
- **Produksi Harian:** Input tanggal produksi, pemilihan menu, jumlah porsi yang direncanakan (*planned portions*), dan realisasi porsi matang (*actual portions*).
- **Distribusi Multi-Sekolah:** Distribusi dipecah dari produksi harian menuju sekolah-sekolah sasaran dengan kuota porsi terkirim.
- **Siklus Status Pengiriman:**
  1. `Dikemas`: Makanan telah selesai diporsi dalam ompreng / boks dan siap dimuat.
  2. `Dalam Perjalanan`: Makanan sedang dalam proses logistik pengantaran ke sekolah.
  3. `Diterima`: Makanan telah tiba di sekolah dan dikonfirmasi oleh petugas sekolah.
- **Konfirmasi Penerimaan:** Petugas sekolah memasukkan porsi aktual diterima, mencatat jam penerimaan, serta catatan jika ada porsi rusak / tumpah / selisih.

#### C. Pencatatan Food Waste (Sisa Pangan)
- **Sumber Sisa Pangan:** Mendukung dua sumber: `sppg` (dapur) dan `school` (sekolah/siswa).
- **Metrik Pencatatan:** Jumlah porsi sisa (integer) dan estimasi bobot sisa dalam kilogram (decimal 8,2).
- **Kategori Penyebab Terstandarisasi:**
  - `Porsi Berlebih`: Porsi per anak terlalu banyak / kelebihan kirim dari kebutuhan riil.
  - `Kurang Diminati Siswa`: Menu atau rasa kurang cocok dengan selera siswa.
  - `Terlambat Distribusi`: Makanan tiba melewati jam makan siang siswa sehingga siswa sudah jajan/pulang.
  - `Kualitas/Basi`: Makanan berbau, basi, atau rusak selama transit.
  - `Lainnya`: Penyebab spesifik lain dengan catatan tertulis.
- **Bukti Fisik:** Upload bukti foto dokumentasi (format JPG/PNG, tersimpan di storage publik Laravel).

#### D. Pencatatan Packaging Waste (Sampah Kemasan) & Reverse Logistics Wadah
- **Kemasan Sekali Pakai:** Pencatatan jumlah kantong/kotak sekali pakai dan bobot timbulan sampah (kg).
- **Wadah Guna Ulang (*Reusable Containers*):**
  - Tracking jumlah wadah terkirim vs jumlah wadah yang dikembalikan oleh sekolah.
  - Status pengembalian: `Belum Dikembalikan`, `Dikembalikan Sebagian`, `Lengkap`.
  - Verifikasi penerimaan fisik wadah oleh petugas SPPG saat wadah tiba kembali di dapur untuk pencucian.

#### E. Monitoring, Analitik & Pelaporan
- **Dashboard Interaktif Chart.js:**
  - Kartu KPI: Total Produksi Hari Ini, Total Porsi Terdistribusi, Total Sisa Pangan (Porsi & Kg), Persentase Food Waste Index, Rasio Wadah Guna Ulang Kembali.
  - Grafik Batang / Garis Tren: Perbandingan Porsi Produksi vs Distribusi vs Sisa Pangan per Hari.
  - Grafik Donut/Pie: Proporsi Penyebab Food Waste.
  - Filter Rentang Tanggal (Datepicker) & Filter Institusi (SPPG/Sekolah).
- **Sistem Rekomendasi Penyesuaian Kuota Porsi:**
  - Menghitung rata-rata persentase sisa pangan per sekolah selama periode pengamatan.
  - Memberikan rekomendasi penyesuaian porsi (contoh: jika sisa pangan konsisten > 10% karena porsi berlebih, rekomendasikan penurunan kuota porsi harian; jika sisa pangan < 2% dan ada kekurangan, pertahankan/tingkatkan kuota).
- **Export Laporan Formal:**
  - Export PDF menggunakan `barryvdh/laravel-dompdf` berformat cetak resmi laporan MBG.
  - Export Spreadsheet Excel menggunakan `maatwebsite/excel` (atau format XLSX/CSV komprehensif) untuk kebutuhan analisis lanjutan Dinas Kesehatan / Bappenas / Satuan Pelayanan.

---

### 4. Standar UI/UX & Desain
- Framework CSS: **Tailwind CSS** dengan palet warna modern (Emerald/Green untuk tema keberlanjutan & gizi, Slate untuk teks, Amber/Rose untuk indikator sisa & limbah).
- Interaktivitas Dinamis: **Alpine.js** untuk modal popup, dropdown, toast notification, preview upload gambar, dan filter dinamis.
- Ikonografi: SVG Heroicons yang tajam dan responsif.
- Responsive Layout: Optimal di desktop monitor dashboard maupun layar tablet / smartphone petugas di lapangan.
