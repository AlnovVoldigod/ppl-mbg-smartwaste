# Database Architecture & Schema Specification
## MBG SmartWaste (Sistem Monitoring dan Pengelolaan Sisa Pangan dan Sampah Program Makan Bergizi Gratis)

Dokumen ini memuat spesifikasi teknis arsitektur basis data relasional MySQL untuk aplikasi **MBG SmartWaste**.

---

### 1. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ PRODUCTIONS : "created_by"
    USERS ||--o{ DISTRIBUTIONS : "confirmed_by"
    USERS ||--o{ FOOD_WASTES : "recorded_by"
    SPPGS ||--o{ USERS : "assigned_sppg"
    SCHOOLS ||--o{ USERS : "assigned_school"
    
    SPPGS ||--o{ PRODUCTIONS : "operates"
    MENUS ||--o{ PRODUCTIONS : "contains"
    
    PRODUCTIONS ||--o{ DISTRIBUTIONS : "dispatches"
    SCHOOLS ||--o{ DISTRIBUTIONS : "receives"
    
    PRODUCTIONS ||--o{ FOOD_WASTES : "yields_kitchen_waste"
    DISTRIBUTIONS ||--o{ FOOD_WASTES : "yields_school_waste"
    
    DISTRIBUTIONS ||--o{ PACKAGING_WASTES : "generates_packaging_waste"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin, petugas_sppg, petugas_sekolah"
        bigint sppg_id FK "nullable"
        bigint school_id FK "nullable"
        string avatar "nullable"
        timestamps created_at_updated_at
    }

    SPPGS {
        bigint id PK
        string code UK
        string name
        text address
        string pic_name
        string phone
        int daily_capacity
        timestamps created_at_updated_at
    }

    SCHOOLS {
        bigint id PK
        string npsn UK
        string name
        text address
        string pic_name
        string phone
        int student_quota
        timestamps created_at_updated_at
    }

    MENUS {
        bigint id PK
        string name
        enum category "Makanan Utama, Lauk & Sayur, Buah & Susu"
        enum packaging_type "Wadah Guna Ulang, Kemasan Sekali Pakai"
        text description "nullable"
        timestamps created_at_updated_at
    }

    PRODUCTIONS {
        bigint id PK
        bigint sppg_id FK
        bigint menu_id FK
        date production_date
        int planned_portions
        int actual_portions
        bigint created_by FK
        timestamps created_at_updated_at
    }

    DISTRIBUTIONS {
        bigint id PK
        bigint production_id FK
        bigint school_id FK
        int sent_portions
        int received_portions "nullable"
        enum status "Dikemas, Dalam Perjalanan, Diterima"
        text discrepancy_notes "nullable"
        bigint confirmed_by FK "nullable"
        timestamp confirmed_at "nullable"
        timestamps created_at_updated_at
    }

    FOOD_WASTES {
        bigint id PK
        enum source_type "sppg, school"
        bigint production_id FK "nullable"
        bigint distribution_id FK "nullable"
        date waste_date
        int wasted_portions
        decimal wasted_weight_kg "8,2"
        enum cause_category "Porsi Berlebih, Kurang Diminati Siswa, Terlambat Distribusi, Kualitas/Basi, Lainnya"
        text notes "nullable"
        string evidence_photo "nullable"
        bigint recorded_by FK
        timestamps created_at_updated_at
    }

    PACKAGING_WASTES {
        bigint id PK
        bigint distribution_id FK
        date recorded_date
        int single_use_waste_count
        decimal single_use_waste_kg "8,2"
        int reusable_containers_sent
        int reusable_containers_returned
        enum return_status "Belum Dikembalikan, Dikembalikan Sebagian, Lengkap"
        boolean verified_by_sppg "default false"
        timestamps created_at_updated_at
    }
```

---

### 2. Kamus Data & Struktur Tabel

#### 2.1. Tabel `users`
Menyimpan informasi kredensial login dan profil pengguna sistem.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `name` | VARCHAR(255) | Nama lengkap pengguna | No | - |
| `email` | VARCHAR(255) | Alamat email (Username unik) | No | - |
| `password` | VARCHAR(255) | Hash kata sandi (Bcrypt) | No | - |
| `role` | ENUM(`admin`, `petugas_sppg`, `petugas_sekolah`) | Peran pengguna dalam otorisasi | No | `petugas_sekolah` |
| `sppg_id` | BIGINT UNSIGNED | Foreign Key ke `sppgs.id` (untuk `petugas_sppg`) | Yes | NULL |
| `school_id` | BIGINT UNSIGNED | Foreign Key ke `schools.id` (untuk `petugas_sekolah`) | Yes | NULL |
| `avatar` | VARCHAR(255) | Path file gambar avatar profil | Yes | NULL |
| `created_at` | TIMESTAMP | Waktu pembuatan baris | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.2. Tabel `sppgs`
Menyimpan entitas Dapur Satuan Pelayanan Program Bergizi (SPPG).

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `code` | VARCHAR(50) | Kode referensi unik SPPG (misal: `SPPG-JKT-01`) | No | - |
| `name` | VARCHAR(255) | Nama unit SPPG | No | - |
| `address` | TEXT | Alamat fisik fasilitas dapur SPPG | No | - |
| `pic_name` | VARCHAR(255) | Nama Penanggung Jawab Dapur | No | - |
| `phone` | VARCHAR(50) | Nomor telepon/kontak aktif | No | - |
| `daily_capacity` | INT | Kapasitas produksi maksimal harian (porsi) | No | 0 |
| `created_at` | TIMESTAMP | Waktu pembuatan | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.3. Tabel `schools`
Menyimpan entitas Sekolah Penerima Manfaat MBG.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `npsn` | VARCHAR(50) | Nomor Pokok Sekolah Nasional (Unik) | No | - |
| `name` | VARCHAR(255) | Nama institusi sekolah | No | - |
| `address` | TEXT | Alamat lengkap sekolah | No | - |
| `pic_name` | VARCHAR(255) | Nama koordinator MBG / UKS sekolah | No | - |
| `phone` | VARCHAR(50) | Nomor kontak sekolah / PIC | No | - |
| `student_quota` | INT | Jumlah alokasi siswa penerima makan bergizi | No | 0 |
| `created_at` | TIMESTAMP | Waktu pembuatan | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.4. Tabel `menus`
Menyimpan data katalog menu makanan dan tipe pengemasan.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `name` | VARCHAR(255) | Nama paket/menu makanan | No | - |
| `category` | ENUM(`Makanan Utama`, `Lauk & Sayur`, `Buah & Susu`) | Klasifikasi jenis menu | No | `Makanan Utama` |
| `packaging_type` | ENUM(`Wadah Guna Ulang`, `Kemasan Sekali Pakai`) | Standar wadah penyajian | No | `Wadah Guna Ulang` |
| `description` | TEXT | Rincian gizi, alergen, atau keterangan menu | Yes | NULL |
| `created_at` | TIMESTAMP | Waktu pembuatan | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.5. Tabel `productions`
Pencatatan produksi batch makanan harian di SPPG.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `sppg_id` | BIGINT UNSIGNED | Relasi Foreign Key ke `sppgs.id` | No | - |
| `menu_id` | BIGINT UNSIGNED | Relasi Foreign Key ke `menus.id` | No | - |
| `production_date` | DATE | Tanggal pelaksanaan masak/produksi | No | - |
| `planned_portions` | INT | Target kuantitas porsi terjadwal | No | - |
| `actual_portions` | INT | Hasil riil porsi yang berhasil diproduksi | No | - |
| `created_by` | BIGINT UNSIGNED | Relasi Foreign Key ke `users.id` (pembuat data) | No | - |
| `created_at` | TIMESTAMP | Waktu pembuatan | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.6. Tabel `distributions`
Pengiriman makanan dari SPPG ke sekolah tujuan.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `production_id` | BIGINT UNSIGNED | Relasi Foreign Key ke `productions.id` | No | - |
| `school_id` | BIGINT UNSIGNED | Relasi Foreign Key ke `schools.id` | No | - |
| `sent_portions` | INT | Jumlah porsi dikirim dari SPPG | No | - |
| `received_portions`| INT | Jumlah porsi yang diterima fisik di sekolah | Yes | NULL |
| `status` | ENUM(`Dikemas`, `Dalam Perjalanan`, `Diterima`) | Status logistik pengiriman | No | `Dikemas` |
| `discrepancy_notes`| TEXT | Catatan selisih (rusak, tumpah, kurang, dll) | Yes | NULL |
| `confirmed_by` | BIGINT UNSIGNED | Relasi FK ke `users.id` (petugas sekolah konfirmasi) | Yes | NULL |
| `confirmed_at` | TIMESTAMP | Waktu konfirmasi penerimaan fisik | Yes | NULL |
| `created_at` | TIMESTAMP | Waktu pembuatan pengiriman | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.7. Tabel `food_wastes`
Pencatatan limbah sisa makanan yang bersumber dari dapur SPPG maupun sekolah.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `source_type` | ENUM(`sppg`, `school`) | Asal lokasi terjadinya sisa pangan | No | - |
| `production_id` | BIGINT UNSIGNED | Relasi FK ke `productions.id` (jika sumber SPPG) | Yes | NULL |
| `distribution_id`| BIGINT UNSIGNED | Relasi FK ke `distributions.id` (jika sumber school) | Yes | NULL |
| `waste_date` | DATE | Tanggal pencatatan sisa pangan | No | - |
| `wasted_portions`| INT | Jumlah porsi yang tidak terkonsumsi / terbuang | No | - |
| `wasted_weight_kg`| DECIMAL(8,2) | Bobot timbangan sisa makanan dalam kilogram | No | - |
| `cause_category` | ENUM(`Porsi Berlebih`, `Kurang Diminati Siswa`, `Terlambat Distribusi`, `Kualitas/Basi`, `Lainnya`) | Klasifikasi penyebab sisa pangan | No | - |
| `notes` | TEXT | Keterangan tambahan atau temuan di lapangan | Yes | NULL |
| `evidence_photo` | VARCHAR(255) | Path berkas foto dokumentasi timbulan | Yes | NULL |
| `recorded_by` | BIGINT UNSIGNED | Relasi FK ke `users.id` (pencatat data) | No | - |
| `created_at` | TIMESTAMP | Waktu pembuatan | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

#### 2.8. Tabel `packaging_wastes`
Pencatatan limbah kemasan sekali pakai dan pelacakan *reverse logistics* wadah guna ulang.

| Kolom | Tipe Data | Keterangan | Nullable | Default |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Primary Key, Auto Increment | No | - |
| `distribution_id`| BIGINT UNSIGNED | Relasi FK ke `distributions.id` | No | - |
| `recorded_date` | DATE | Tanggal pendataan limbah kemasan | No | - |
| `single_use_waste_count` | INT | Jumlah unit sampah sekali pakai (kotak/plastik) | No | 0 |
| `single_use_waste_kg` | DECIMAL(8,2) | Berat timbulan sampah sekali pakai (kg) | No | 0.00 |
| `reusable_containers_sent` | INT | Jumlah wadah guna ulang yang terkirim | No | 0 |
| `reusable_containers_returned` | INT | Jumlah wadah guna ulang yang dikembalikan sekolah | No | 0 |
| `return_status` | ENUM(`Belum Dikembalikan`, `Dikembalikan Sebagian`, `Lengkap`) | Status kepulangan wadah | No | `Belum Dikembalikan` |
| `verified_by_sppg` | BOOLEAN | Verifikasi fisik oleh petugas SPPG | No | false |
| `created_at` | TIMESTAMP | Waktu pembuatan | Yes | CURRENT_TIMESTAMP |
| `updated_at` | TIMESTAMP | Waktu perubahan terakhir | Yes | CURRENT_TIMESTAMP |

---

### 3. Integritas Relasi & Konstrain (Foreign Keys)

1. `users.sppg_id` ➔ `sppgs.id` ON DELETE SET NULL
2. `users.school_id` ➔ `schools.id` ON DELETE SET NULL
3. `productions.sppg_id` ➔ `sppgs.id` ON DELETE CASCADE
4. `productions.menu_id` ➔ `menus.id` ON DELETE RESTRICT
5. `productions.created_by` ➔ `users.id` ON DELETE RESTRICT
6. `distributions.production_id` ➔ `productions.id` ON DELETE CASCADE
7. `distributions.school_id` ➔ `schools.id` ON DELETE CASCADE
8. `distributions.confirmed_by` ➔ `users.id` ON DELETE SET NULL
9. `food_wastes.production_id` ➔ `productions.id` ON DELETE SET NULL
10. `food_wastes.distribution_id` ➔ `distributions.id` ON DELETE SET NULL
11. `food_wastes.recorded_by` ➔ `users.id` ON DELETE RESTRICT
12. `packaging_wastes.distribution_id` ➔ `distributions.id` ON DELETE CASCADE
