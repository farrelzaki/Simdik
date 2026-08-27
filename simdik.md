# 📘 Dokumentasi Lengkap SIMDIK (Sistem Informasi Manajemen Pendidik)

**SIMDIK (Sistem Informasi Manajemen Pendidik)** adalah platform berbasis web modern yang dirancang khusus untuk mengelola data pendidik (guru/tenaga pendidik) secara terpusat, aman, dan terintegrasi. Sistem ini menghubungkan **Pendidik** dengan **Tim Tata Usaha / Admin** untuk mempermudah alur pendaftaran, verifikasi identitas & kualifikasi, pembaharuan profil, pengelolaan dokumen legalitas, hingga pembuatan laporan eksekutif baik dalam bentuk PDF maupun visualisasi grafis (charts).

---

## 📑 Daftar Isi
1. [Overview & Tujuan Sistem](#-overview--tujuan-sistem)
2. [Teknologi yang Digunakan (Tech Stack)](#-teknologi-yang-digunakan-tech-stack)
3. [Arsitektur Sistem & Keamanan](#-arsitektur-sistem--keamanan)
4. [Struktur Proyek](#-struktur-proyek)
5. [Fitur Utama Berdasarkan Aktor (Role)](#-fitur-utama-berdasarkan-aktor-role)
6. [Struktur & Skema Basis Data](#-struktur--skema-basis-data)
7. [Alur Kerja Utama (Workflow)](#-alur-kerja-utama-workflow)
8. [Panduan Instalasi & Pengoperasian](#-panduan-instalasi--pengoperasian)

---

## 🎯 Overview & Tujuan Sistem

Dalam lingkungan institusi/yayasan pendidikan, pengelolaan data guru dan pendidik sering kali terkendala oleh dokumen fisik yang tersebar, proses verifikasi manual yang memakan waktu, serta sulitnya menyajikan rekapitulasi data secara real-time. 

**SIMDIK** hadir untuk menyelesaikan permasalahan tersebut dengan menyediakan:
- **Portal Mandiri Pendidik:** Pendidik dapat mendaftar, mengunggah berkas kualifikasi/sertifikasi, memperbarui data diri, dan memantau status verifikasi secara mandiri.
- **Pusat Kontrol Tata Usaha (Admin):** Staf Tata Usaha dapat melakukan verifikasi pendaftar baru, mengulas pengajuan perubahan data, mengirim pesan perbaikan data, hingga menerbitkan laporan kustom.
- **Generator Laporan Otomatis:** Fasilitas cetak rekap data formal berformat PDF serta pembuatan laporan visual grafis untuk kebutuhan analisis manajemen.

---

## 🛠 Teknologi yang Digunakan (Tech Stack)

Sistem SIMDIK dibangun menggunakan arsitektur **Decoupled (SPA Frontend + RESTful API Backend)** dengan teknologi modern:

### 🔴 Backend Framework & Dependencies
| Komponen | Teknologi / Library | Versi | Deskripsi |
| :--- | :--- | :--- | :--- |
| **Language** | PHP | `^8.3` | Bahasa pemrograman utama server-side |
| **Framework** | Laravel | `^13.0` | Framework PHP modern untuk REST API |
| **Authentication** | Laravel Sanctum | `^4.0` | Autentikasi berbasis Token (Bearer Token API) |
| **PDF Generator** | `barryvdh/laravel-dompdf` | `^3.1` | Mengkonversi template HTML/Blade menjadi dokumen PDF |
| **Image Processing**| `intervention/image` | `^4.0` | Manipulasi dan kompresi foto profil pendidik |
| **Email System** | Symfony Mailer & Blade Templates | `^7.4` | Pengiriman notifikasi email otomatis (Verifikasi, Reset Password, dll) |
| **Database ORM** | Eloquent ORM | Built-in | Pemodelan basis data relasional & relasi antar tabel |

### 🔵 Frontend Framework & Dependencies
| Komponen | Teknologi / Library | Versi | Deskripsi |
| :--- | :--- | :--- | :--- |
| **Core Framework** | React | `^19.2` | Library JavaScript untuk antarmuka pengguna berbasis komponen |
| **Build Tool** | Vite | `^8.0` | Development server & bundler super cepat |
| **Routing** | React Router DOM | `^7.15` | Manajemen rute dan proteksi halaman SPA |
| **Styling** | Tailwind CSS | `^4.2` | Utility-first CSS framework untuk UI modern dan responsif |
| **Data Visualization**| Recharts | `^3.8` | Component library untuk rendering Pie, Bar, & Line charts |
| **Icons** | Lucide React | `^1.14` | Set ikon vektor modern |
| **HTTP Client** | Axios | `^1.16` | Melakukan asynchronous HTTP request ke API Backend |

---

## 🔐 Arsitektur Sistem & Keamanan

### 1. Separation of Concerns (Decoupled SPA & API)
Backend Laravel bertindak sebagai REST API murni yang menyediakan endpoint terlindungi (`/api/admin/*` dan `/api/pendidik/*`), sementara frontend React menangani tampilan dan interaksi pengguna.

### 2. Multi-Guard Authentication & Authorization
Autentikasi dikelola oleh **Laravel Sanctum**. Hak akses dibatasi menggunakan Custom Middleware:
- `auth:sanctum`: Menjamin request memiliki API Token yang valid.
- `is_admin`: Memastikan pengguna yang mengakses rute admin adalah Staf Tata Usaha.
- `pendidik_aktif`: Memastikan pendidik yang mengakses portal telah diverifikasi dan berstatus aktif.

### 3. Keamanan File Dokumen Privat (Encrypted Base64 File Route)
Dokumen penting pendidik (KTP, Ijazah, Sertifikat) tidak disimpan di folder public web server untuk menghindari *unauthorized direct URL access*.
- File disimpan dalam direktori private `storage/app/private/`.
- Akses berkas melalui endpoint khusus `/api/file/{base64_path}` yang dilindungi middleware `auth:sanctum`.
- System mendekode path base64 secara dinamis dan menyajikan file dengan MIME-type yang sesuai secara in-line streaming.

---

## 📁 Struktur Proyek

Proyek ini disusun dengan struktur monorepo / multi-folder sebagai berikut:

```
Simdik/
├── simdik-backend/             # Application Backend (Laravel 13)
│   ├── app/
│   │   ├── Http/Controllers/   # Admin & Pendidik Controllers
│   │   ├── Mail/               # Mailable Classes (Notification Emails)
│   │   ├── Models/             # Eloquent Models (Pendidik, Dokumen, Laporan, dll)
│   │   └── Services/           # Business Logic (LaporanService, dll)
│   ├── database/
│   │   ├── migrations/         # Skema tabel basis data
│   │   └── seeders/            # Seeder data awal
│   ├── resources/views/emails/ # Template Blade Email Notifications
│   ├── routes/api.php          # Definisi Rute REST API
│   └── storage/                # Penyimpanan berkas privat & laporan PDF
│
├── simdik-frontend/            # Application Frontend (React 19 + Vite)
│   ├── src/
│   │   ├── components/         # Komponen UI Reusable (Modal, Layout, Nav)
│   │   ├── lib/                # Utility & Axios Client Config
│   │   └── pages/
│   │       ├── admin/          # Halaman Dashboard, Registrasi, Pendidik, Laporan Admin
│   │       └── pendidik/       # Halaman Dashboard, Profil, Dokumen, Status Pendidik
│   └── package.json
│
└── simdik.md                   # Dokumentasi Resmi Sistem (File Ini)
```

---

## 👥 Fitur Utama Berdasarkan Aktor (Role)

### 👨‍💼 1. Role Admin / Tata Usaha (TU)
- **Dashboard Analitik:** Ringkasan statistik jumlah pendidik, status verifikasi (Pending, Disetujui, Perlu Perbaikan), grafik sebaran kepegawaian & pendidikan terakhir.
- **Verifikasi Registrasi Pendidik:**
  - Meninjau berkas pendaftaran calon pendidik baru.
  - Opsi tindakan: **Setujui** (Mengaktifkan akun), **Tolak**, atau **Minta Perbaikan** (Mengirimkan daftar perbaikan data via email & notifikasi).
  - Fitur kirim pesan perbaikan langsung ke pendaftar.
- **Manajemen Master Data Pendidik:**
  - Menampilkan daftar seluruh pendidik aktif.
  - Pencarian, penyaringan (berdasarkan status kepegawaian, unit kerja, bidang ajar).
  - Tambah, edit, dan nonaktifkan data pendidik.
- **Review Perubahan Profil & Dokumen:**
  - Meninjau dan menyetujui pengajuan perubahan data pribadi/dokumen dari pendidik sebelum diterapkan secara permanen.
- **Modul Generasi Laporan Dinamis:**
  - **Laporan Formal (PDF):** Kustomisasi kolom data, filter khusus (misal: Khusus PNS/Honorer), opsi tanda tangan & catatan kaki, preview data, dan export PDF otomatis.
  - **Laporan Grafis:** Visualisasi data interaktif (Pie chart, Bar chart, Tren registrasi bulanan).
  - **Riwayat & Template Laporan:** Menyimpan riwayat generasi laporan yang dapat diunduh kembali kapan saja.
- **Manajemen Akun Admin & Pengaturan:** Pengelolaan data staf Tata Usaha dan pergantian kata sandi.
- **Pengelolaan Request Hapus Akun:** Meninjau pengajuan penghapusan akun dari pendidik.

---

### 👨‍🏫 2. Role Pendidik (Guru / Pengajar)
- **Portal Pendaftaran Mandiri & Reset Password:** Pendaftaran akun baru dan fitur *forgot password* via email.
- **Halaman Monitoring Verifikasi:** Memantau status pendaftaran secara real-time. Jika diminta perbaikan data oleh admin, pendidik dapat melihat rincian perbaikan yang diperlukan.
- **Dashboard Pendidik:** Informasi ringkas kelengkapan profil, status dokumen, dan pengumuman dari Tata Usaha.
- **Pengelolaan Profil Lengkap:**
  - Pengisian Data Diri: NIK, Nama Lengkap, Email, No. HP, Tempat/Tgl Lahir, Jenis Kelamin, Alamat.
  - Data Kepegawaian & Akademik: Unit Kerja, Jabatan, Bidang Ajar, Status Kepegawaian, Pendidikan Terakhir.
  - Pengelolaan Foto Profil (Upload, Potong/Crop, Hapus).
- **Pengelolaan Riwayat Pendidikan Formal:** Menambahkan dan memperbarui riwayat pendidikan dari jenjang S1/S2/S3, nama institusi, jurusan, hingga tahun kelulusan.
- **Upload Dokumen Legalitas Digital:** Pengunggahan berkas digital seperti KTP, Ijazah, Transkrip Nilai, SK Kepegawaian, Sertifikat Pendidik, dll.
- **Pengajuan Perubahan Data/Dokumen:** Mekanisme pengajuan perubahan data penting yang memerlukan *approval* dari Admin Tata Usaha untuk menjaga integritas data.
- **Notifikasi & Riwayat Perubahan:** Memantau riwayat persetujuan pengajuan perubahan data serta menerima notifikasi langsung dari admin.
- **Pengajuan Penghapusan Akun & Keamanan:** Fitur pengajuan penutupan akun dan penggantian kata sandi.

---

## 🗄 Struktur & Skema Basis Data

Berikut adalah gambaran tabel-tabel utama dalam basis data SIMDIK:

```mermaid
erDiagram
    TATA_USAHA ||--o{ VERIFIKASI : melakukan
    TATA_USAHA ||--o{ LAPORAN : mencetak
    PENDIDIK ||--o| DOKUMEN : memiliki
    PENDIDIK ||--o| VERIFIKASI : memiliki
    PENDIDIK ||--o{ RIWAYAT_PENDIDIKAN : memiliki
    PENDIDIK ||--o{ PERUBAHAN_PROFIL : mengajukan
    PENDIDIK ||--o{ HAPUS_AKUN_REQUEST : mengajukan
    PENDIDIK ||--o{ NOTIFIKASI_PENDIDIK : menerima

    TATA_USAHA {
        int id_tata_usaha PK
        string nama
        string email
        string password
    }

    PENDIDIK {
        int id_pendidik PK
        string nik UK
        string nama
        string email UK
        string no_hp
        string alamat
        string tempat_lahir
        date tanggal_lahir
        enum jenis_kelamin
        string pendidikan_terakhir
        string status_kepegawaian
        string unit_kerja
        string bidang_ajar
        string jabatan
        string status_akun
        string foto_profil
    }

    DOKUMEN {
        int id_dokumen PK
        int id_pendidik FK
        string data_identitas
        string data_kualifikasi
        string data_sertifikasi
        json data_tambahan
        string status_kelengkapan
    }

    RIWAYAT_PENDIDIKAN {
        int id PK
        int id_pendidik FK
        string jenjang
        string nama_instansi
        string jurusan
        int tahun_lulus
    }

    VERIFIKASI {
        int id_verifikasi PK
        int id_pendidik FK
        int id_tata_usaha FK
        string status
        text catatan
        datetime tanggal_verifikasi
    }

    PERUBAHAN_PROFIL {
        int id PK
        int id_pendidik FK
        json data_lama
        json data_baru
        string status_perubahan
        text alasan_penolakan
    }

    LAPORAN {
        int id_laporan PK
        int id_tata_usaha FK
        string judul
        enum tipe
        json konfigurasi
        string file_path
        datetime tanggal_laporan
    }
```

---

## 🔄 Alur Kerja Utama (Workflow)

### 1. Alur Registrasi & Verifikasi Pendidik
1. Calon Pendidik melakukan registrasi di aplikasi frontend.
2. Akun terbuat dengan status pendaftaran `Pending`. Email konfirmasi registrasi terkirim secara otomatis.
3. Staf Tata Usaha membuka menu **Data Registrasi** di Dashboard Admin.
4. Admin meninjau data profil dan dokumen yang diunggah.
5. **Jika Valid:** Admin menyetujui (`Disetujui`), status pendidik menjadi `Aktif`, dan email pemberitahuan dikirimkan.
6. **Jika Perlu Perbaikan:** Admin mengirim catatan perbaikan. Pendidik dapat memperbarui data pada halaman status verifikasi dan mengumpulkannya kembali.

### 2. Alur Pengajuan Perubahan Data (Audit Trail)
1. Pendidik mengajukan perubahan data diri atau berkas dokumen melalui portal pendidik.
2. Data perubahan disimpan sementara dalam tabel `perubahan_profil` dengan status `Pending`.
3. Admin menerima notifikasi dan meninjau perbedaan data lama vs data baru pada menu **Perubahan Profil**.
4. Jika Admin menyetujui (`Approved`), sistem secara otomatis meng-update tabel utama `pendidik`/`dokumen`.

### 3. Alur Generasi Laporan Eksekutif (PDF & Visual)
1. Admin memilih menu **Laporan** dan menentukan template atau kustomisasi filter data.
2. Untuk **Laporan Formal**, sistem menarik data via Eloquent, memuat template Blade HTML, mengonversi ke PDF menggunakan `DomPDF`, menyimpannya di storage, lalu mengunduhnya secara otomatis.
3. Untuk **Laporan Grafis**, sistem mengolah statistik agregat dan mengirimkan struktur data ke komponen `Recharts` di frontend.

---

## 🚀 Panduan Instalasi & Pengoperasian

### 📋 Prasyarat Sistem (Prerequisites)
- **PHP** `>= 8.3`
- **Composer** `>= 2.x`
- **Node.js** `>= 18.x` & **NPM**
- **Database Server** (MySQL / MariaDB / SQLite)
- Extension PHP terinstall: `pdo_mysql`, `mbstring`, `gd` / `imagick`, `fileinfo`, `openssl`.

---

### 🔧 1. Setup Backend (`simdik-backend`)

1. Masuk ke direktori backend:
   ```bash
   cd simdik-backend
   ```

2. Install dependensi PHP via Composer:
   ```bash
   composer install
   ```

3. Salin file environment dan atur konfigurasi database:
   ```bash
   cp .env.example .env
   ```
   *Sesuaikan `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, serta konfigurasi `MAIL_*` pada file `.env`.*

4. Generate Application Key:
   ```bash
   php artisan key:generate
   ```

5. Jalankan migrasi basis data beserta seeder (jika ada):
   ```bash
   php artisan migrate --seed
   ```

6. Buat Symbolic Link untuk penyimpanan berkas:
   ```bash
   php artisan storage:link
   ```

7. Jalankan server backend Laravel:
   ```bash
   php artisan serve
   ```
   *(Backend akan berjalan di `http://127.0.0.1:8000`)*

---

### 💻 2. Setup Frontend (`simdik-frontend`)

1. Masuk ke direktori frontend:
   ```bash
   cd simdik-frontend
   ```

2. Install dependensi Node.js:
   ```bash
   npm install
   ```

3. Jalankan server pengembangan Vite:
   ```bash
   npm run dev
   ```
   *(Frontend akan berjalan di `http://localhost:5173`)*

---

## 📌 Kesimpulan

**SIMDIK** menawarkan solusi komprehensif dalam tata kelola data pendidik modern yang mengedepankan keamanan data, kemudahan verifikasi, transparansi pengajuan perubahan, serta fleksibilitas pelaporan. Dengan arsitektur Laravel 13 & React 19, sistem ini menjamin performa tinggi, skalabilitas, dan pengalaman pengguna yang responsif.
