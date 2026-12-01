# Sistem Pengaduan Layanan Sekolah

Aplikasi web berbasis **PHP Native** dan **MySQL** untuk mengelola pengaduan layanan sekolah secara terstruktur, transparan, dan aman bagi **Siswa (Pelapor)**, **Petugas**, dan **Administrator**.

> **Konteks Proyek:** Proyek Ujian Praktik Sekolah — Konsentrasi Keahlian **Rekayasa Perangkat Lunak (RPL)**, **SMK PGRI 2 Ponorogo**  
> **Direktori Lokal:** `C:\xampp\htdocs\pengaduan_sekolah`  
> **URL Akses Lokal:** `http://localhost/pengaduan_sekolah`

---

## Daftar Isi

1. [Deskripsi Aplikasi & Tujuan](#1-deskripsi-aplikasi--tujuan)
2. [Teknologi yang Digunakan](#2-teknologi-yang-digunakan)
3. [Hak Akses & Fitur Utama per Role](#3-hak-akses--fitur-utama-per-role)
4. [Arsitektur & Struktur Folder Proyek](#4-arsitektur--struktur-folder-proyek)
5. [Skema Database MySQL (`pengaduan_sekolah`)](#5-skema-database-mysql-pengaduan_sekolah)
6. [Keamanan Aplikasi](#6-keamanan-aplikasi)
7. [Panduan Instalasi & Menjalankan di XAMPP](#7-panduan-instalasi--menjalankan-di-xampp)
8. [Akun Demo & Panduan Pengujian Fitur](#8-akun-demo--panduan-pengujian-fitur)

---

## 1. Deskripsi Aplikasi & Tujuan

**Sistem Pengaduan Layanan Sekolah** adalah aplikasi web yang memfasilitasi siswa untuk melaporkan kendala fasilitas, kebersihan, layanan akademik, administrasi/TU, keamanan, maupun teknologi informasi di lingkungan sekolah secara cepat dan terdokumentasi.

### Alur Kerja Sistem
1. **Pelapor (Siswa)** masuk ke sistem (atau mendaftar mandiri sebagai siswa melalui `register.php`), lalu membuat pengaduan baru dengan memilih kategori, mengisi judul, detail isi pengaduan, dan mengunggah foto bukti. Sistem otomatis membuat **nomor pengaduan** (`ADU-YYYYMMDD-XXXX`) dan **tanggal pengaduan**.
2. **Petugas Layanan** menerima daftar seluruh pengaduan masuk pada dashboard dan halaman data pengaduan, meninjau isi serta foto bukti melalui modal detail dan lightbox, lalu memperbarui status penanganan dari **Baru** → **Diproses** → **Selesai**.
3. **Administrator** memantau statistik jumlah pengguna dan seluruh aktivitas pengaduan, serta mengelola akun **Admin**, **Petugas**, dan **Pelapor** (menambah akun baru, mengubah data, memperbarui password, dan mengatur role).

---

## 2. Teknologi yang Digunakan

| Komponen | Teknologi |
| :--- | :--- |
| **Bahasa Backend** | PHP Native (PDO MySQL, tanpa framework PHP seperti Laravel) |
| **Database** | MySQL / MariaDB (`pengaduan_sekolah`) |
| **Frontend** | HTML5, CSS3, JavaScript (Vanilla JS, tanpa React, Vue, atau Node.js) |
| **UI Framework & Ikon** | Bootstrap 5.3.3 (CDN) & Bootstrap Icons 1.11.3 (CDN) |
| **Web Server Lokal** | XAMPP (Apache + MySQL + phpMyAdmin) |
| **Editor** | Visual Studio Code |

---

## 3. Hak Akses & Fitur Utama per Role

### A. Halaman Autentikasi (`login.php` & `register.php`)
- **Login Manual:** Masuk menggunakan `username` dan `password` yang diverifikasi dengan `password_verify()`, dilengkapi tombol tampilkan/sembunyikan password, validasi form, token CSRF, serta redirect otomatis ke dashboard sesuai role.
- **Login Cepat Akun Demo Sekali Klik:** Tombol cepat untuk akun demo **Pelapor**, **Petugas**, dan **Admin** yang mengisi kredensial dan mengirim formulir login secara otomatis melalui alur autentikasi server standar (CSRF + `password_verify()` + regenerasi session).
- **Registrasi Mandiri Siswa (`register.php`):** Dapat diakses lewat tautan *"Belum punya akun? Daftar sekarang"* pada halaman login. Role akun pendaftar ditetapkan otomatis di sisi server sebagai `pelapor` (tidak ada pilihan role Admin/Petugas), dengan validasi username unik dan password minimal 8 karakter.

### B. Pelapor (Siswa)
- **Login & Logout Langsung:** Masuk ke dashboard siswa dan keluar langsung tanpa dialog konfirmasi.
- **Dashboard Pelapor (`pelapor/dashboard.php`):** Kartu statistik pengaduan pribadi (*Total*, *Baru*, *Diproses*, *Selesai*), 5 pengaduan terbaru milik sendiri, notifikasi status aktif pada navbar, dan kartu informasi akun.
- **Buat Pengaduan Baru (`pelapor/tambah_pengaduan.php`):**
  - Memilih kategori pengaduan, mengisi judul (`5–150` karakter) dan isi pengaduan (minimal `10` karakter).
  - Mengunggah **1–3 foto bukti** (`JPG`, `JPEG`, `PNG`, `WEBP`, maksimal `2 MB` per foto) dengan pratinjau gambar sebelum dikirim.
  - Nomor pengaduan (`ADU-YYYYMMDD-XXXX`) dan tanggal dibuat otomatis oleh server.
- **Riwayat Pengaduan (`pelapor/riwayat_pengaduan.php`):** Melihat daftar pengaduan milik sendiri saja, dilengkapi pencarian kata kunci, filter kategori, dan filter status.
- **Detail & Perbesaran Foto via Lightbox:** Membuka modal detail pengaduan dan memperbesar foto bukti melalui **Lightbox / Modal Bertingkat** (`#evidenceLightboxModal`) tanpa berpindah tab atau me-reload halaman.
- **Isolasi Data:** Query database dan endpoint `view_attachment.php` membatasi agar Pelapor tidak dapat melihat maupun mengubah pengaduan serta lampiran milik pengguna lain.

### C. Petugas
- **Login & Logout Langsung:** Akses khusus dashboard petugas dan keluar instan tanpa dialog konfirmasi.
- **Dashboard Petugas (`petugas/dashboard.php`):** Ringkasan jumlah seluruh pengaduan berdasarkan status (*Total*, *Baru*, *Diproses*, *Selesai*), antrean prioritas pengaduan terbaru, dan kartu informasi akun.
- **Data Seluruh Pengaduan (`petugas/pengaduan.php`):**
  - Melihat seluruh pengaduan yang masuk dari semua pelapor.
  - Pencarian berdasarkan nomor pengaduan, judul, isi, atau nama pelapor, serta filter berdasarkan kategori dan status.
  - Membuka modal **Detail & Tindak Lanjut Pengaduan** untuk membaca uraian lengkap dan memperbesar foto bukti lewat **Lightbox / Modal Bertingkat** (dilengkapi tombol `×`, **Kembali ke Detail Pengaduan**, dukungan klik area gelap atau tombol `Esc`, serta tautan opsional **Buka Gambar Penuh**).
  - Mengubah status pengaduan menjadi **Baru**, **Diproses**, atau **Selesai** dengan tetap menjaga posisi filter aktif.

### D. Admin
- **Login & Logout Langsung:** Akses khusus panel administrator dan keluar instan tanpa dialog konfirmasi.
- **Dashboard Admin (`admin/dashboard.php`):** Kartu statistik total pengguna (rincian Admin, Petugas, Pelapor/Siswa), total pengaduan beserta rincian statusnya, daftar akun pengguna terbaru, ringkasan aktivitas pengaduan terbaru, dan kartu informasi akun.
- **Kelola Pengguna (`admin/kelola_user.php`):**
  - Melihat daftar seluruh akun beserta jumlah laporan pelapor dan tanggal pendaftaran.
  - Pencarian berdasarkan nama/username dan filter berdasarkan role (`admin`, `petugas`, `pelapor`).
  - Menambahkan akun baru untuk role **Admin**, **Petugas**, maupun **Pelapor**.
  - Mengubah data pengguna (nama, username, password opsional, dan role) melalui modal edit, dengan pengaman agar Admin yang sedang aktif tidak dapat menurunkan role akunnya sendiri.

---

## 4. Arsitektur & Struktur Folder Proyek

```text
pengaduan_sekolah/
├── admin/
│   ├── dashboard.php              # Dashboard statistik & monitoring Admin
│   └── kelola_user.php            # CRUD daftar, tambah, dan ubah akun/role pengguna
├── petugas/
│   ├── dashboard.php              # Dashboard statistik & antrean pengaduan Petugas
│   └── pengaduan.php              # Daftar seluruh pengaduan, filter, lightbox foto, & ubah status
├── pelapor/
│   ├── dashboard.php              # Dashboard pribadi Pelapor & pengaduan terbaru sendiri
│   ├── tambah_pengaduan.php       # Formulir pengaduan baru + upload foto bukti + nomor/tanggal otomatis
│   └── riwayat_pengaduan.php      # Riwayat pengaduan pribadi, filter, detail, & lightbox foto
├── assets/
│   ├── css/
│   │   └── style.css              # Tema biru-putih-abu modern, sidebar, card, responsif, & lightbox
│   ├── js/
│   │   └── script.js              # Validasi Bootstrap, preview upload, modal, demo login, & lightbox
│   └── images/                    # Direktori aset gambar statis
├── config/
│   └── koneksi.php                # Koneksi PDO MySQL, deteksi BASE_URL, helper format & badge
├── database/
│   ├── pengaduan_sekolah.sql      # Skema lengkap database + seed data awal siap impor phpMyAdmin
│   └── migrations/
│       └── 20261201_create_complaint_attachments.sql  # Migrasi tabel lampiran foto pengaduan
├── includes/
│   ├── auth.php                   # Session, CSRF token, flash message, require_login(), require_role()
│   ├── header.php                 # Head HTML, Bootstrap 5 CDN, top navbar, notifikasi, & alert flash
│   ├── sidebar.php                # Sidebar navigasi dinamis per role (desktop & mobile offcanvas)
│   ├── footer.php                 # Footer aplikasi, modal lightbox foto bertingkat, & JS bundle
│   ├── account_card.php           # Komponen kartu informasi akun pada dashboard tiap role
│   └── attachments.php            # Helper query lampiran pengaduan secara batch
├── uploads/
│   └── bukti_pengaduan/
│       └── .htaccess              # Proteksi Apache (Options -Indexes & Require all denied)
├── index.php                      # Entry point: redirect ke dashboard sesuai role atau login.php
├── login.php                      # Halaman login manual + login cepat akun demo
├── register.php                   # Halaman pendaftaran akun khusus siswa (role pelapor)
├── logout.php                     # Hapus session & cookie, lalu redirect ke login.php
├── view_attachment.php            # Endpoint aman penyaji foto bukti (cek session, role, & kepemilikan)
└── README.md                      # Dokumentasi proyek
```

---

## 5. Skema Database MySQL (`pengaduan_sekolah`)

Skema database lengkap tersedia di [database/pengaduan_sekolah.sql](file:///c:/xamppp/htdocs/pengaduan_sekolah/database/pengaduan_sekolah.sql) menggunakan engine `InnoDB` dan charset `utf8mb4`.

### Struktur Tabel

| Nama Tabel | Kolom Utama | Keterangan & Relasi |
| :--- | :--- | :--- |
| **`users`** | `id` (PK), `nama`, `username` (UNIQUE), `password`, `role` (`admin` \| `petugas` \| `pelapor`), `created_at` | Menyimpan akun pengguna. Password disimpan dengan `password_hash()`. |
| **`categories`** | `id` (PK), `nama_kategori` (UNIQUE) | Menyimpan kategori pengaduan layanan sekolah. |
| **`complaints`** | `id` (PK), `nomor_pengaduan` (UNIQUE), `user_id` (FK), `category_id` (FK), `judul`, `isi`, `tanggal`, `status` (`Baru` \| `Diproses` \| `Selesai`) | `user_id` → `users.id` (`ON DELETE CASCADE`); `category_id` → `categories.id` (`ON DELETE RESTRICT`). |
| **`complaint_attachments`** | `id` (PK), `complaint_id` (FK), `nama_file` (UNIQUE), `tanggal_upload` | Menyimpan nama file foto bukti. `complaint_id` → `complaints.id` (`ON DELETE CASCADE`). |

### Data Awal (Seed Data)
Saat `pengaduan_sekolah.sql` diimpor, sistem otomatis mengisi:
- **3 Akun Pengguna:** 1 Admin (`admin`), 1 Petugas (`petugas`), dan 1 Pelapor (`siswa`).
- **6 Kategori Pengaduan:** `Fasilitas & Sarana Prasarana`, `Kebersihan & Lingkungan`, `Layanan Akademik & Kurikulum`, `Layanan Administrasi & TU`, `Keamanan & Ketertiban`, dan `Teknologi Informasi & Wi-Fi`.
- **3 Contoh Pengaduan Awal** milik akun `siswa` dengan status `Baru`, `Diproses`, dan `Selesai`.

> **Catatan Migrasi:** Jika Anda sudah terlanjur mengimpor skema lama sebelum tabel `complaint_attachments` ada, jalankan file [20261201_create_complaint_attachments.sql](file:///c:/xamppp/htdocs/pengaduan_sekolah/database/migrations/20261201_create_complaint_attachments.sql) melalui tab **SQL** di phpMyAdmin.

---

## 6. Keamanan Aplikasi

1. **Pencegahan SQL Injection:** Seluruh query database menggunakan **PDO Prepared Statements** dengan `PDO::ATTR_EMULATE_PREPARES => false` (`config/koneksi.php`).
2. **Keamanan Password:** Seluruh password (akun demo maupun akun baru dari Admin/Register) di-hash menggunakan `password_hash(..., PASSWORD_DEFAULT)` dan diverifikasi dengan `password_verify()`. Tidak ada password dalam bentuk teks biasa.
3. **Keamanan Session & Autentikasi:**
   - Session dikonfigurasi dengan cookie `httponly` dan `SameSite=Lax`.
   - `session_regenerate_id(true)` dipanggil segera setelah login berhasil (`login.php`) untuk mencegah *session fixation*.
   - `require_login()` menyinkronkan ulang data user & role terbaru dari database pada setiap request.
4. **Pembatasan Hak Akses Antar-Role:** Setiap halaman terproteksi memanggil `require_role($pdo, ...)` sehingga pengguna tidak dapat mengakses halaman milik role lain.
5. **Proteksi CSRF & XSS:**
   - Seluruh form `POST` dilindungi token CSRF (`csrf_field()` dan `verify_csrf()`).
   - Seluruh output dinamis HTML disanitasi melalui fungsi `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
6. **Keamanan Lampiran Foto & Isolasi Pelapor:**
   - File upload divalidasi ekstensi, ukuran (`≤ 2 MB`), tipe MIME asli (`finfo`), serta dimensi gambar (`getimagesize()`), lalu disimpan dengan nama acak `bin2hex(random_bytes(16))`.
   - Folder `uploads/bukti_pengaduan/` dilindungi `.htaccess` (`Options -Indexes` dan `Require all denied`) agar file tidak dapat diakses langsung lewat URL folder.
   - Seluruh gambar diakses melalui `view_attachment.php` yang memeriksa session login, validasi role (`pelapor`, `petugas`, `admin`), isolasi kepemilikan data untuk `Pelapor` (`$attachment['user_id'] === $user['id']`), serta header keamanan `X-Content-Type-Options: nosniff` dan `Content-Security-Policy: default-src 'none'; sandbox`.

---

## 7. Panduan Instalasi & Menjalankan di XAMPP

1. **Siapkan Direktori Proyek**
   - Pastikan folder proyek berada di `C:\xampp\htdocs\pengaduan_sekolah`.
   - Buka folder tersebut di **Visual Studio Code** (`File` → `Open Folder...`).
2. **Jalankan Layanan XAMPP**
   - Buka **XAMPP Control Panel**.
   - Klik **Start** pada modul **Apache** dan **MySQL** hingga keduanya berstatus *Running* (hijau).
3. **Impor Database di phpMyAdmin**
   - Buka browser dan kunjungi `http://localhost/phpmyadmin`.
   - Klik tab **Import** (atau buat database `pengaduan_sekolah` terlebih dahulu, lalu pilih database tersebut).
   - Pilih file `C:\xampp\htdocs\pengaduan_sekolah\database\pengaduan_sekolah.sql`.
   - Klik **Import / Go** dan pastikan muncul notifikasi berhasil beserta tabel `users`, `categories`, `complaints`, dan `complaint_attachments`.
4. **Cek Konfigurasi Koneksi (Opsional)**
   - Buka [config/koneksi.php](file:///c:/xamppp/htdocs/pengaduan_sekolah/config/koneksi.php). Secara default aplikasi menggunakan konfigurasi standar XAMPP:
     - `DB_HOST`: `127.0.0.1`
     - `DB_NAME`: `pengaduan_sekolah`
     - `DB_USER`: `root`
     - `DB_PASS`: `""` *(kosong)*
   - Ubah nilai konstanta di atas apabila konfigurasi MySQL lokal Anda berbeda.
5. **Akses Website**
   - Buka browser dan akses:
     ```text
     http://localhost/pengaduan_sekolah
     ```
   - Anda akan otomatis diarahkan ke halaman login (`login.php`).

---

## 8. Akun Demo & Panduan Pengujian Fitur

### Daftar Akun Demo

| Role | Nama | Username | Password |
| :--- | :--- | :--- | :--- |
| **Admin** | Administrator Sekolah | `admin` | `admin123` |
| **Petugas** | Budi Santoso | `petugas` | `petugas123` |
| **Pelapor (Siswa)** | Andi Pratama | `siswa` | `siswa123` |

### Checklist Pengujian Fungsional

- [ ] **Login Manual & Login Cepat Demo:** Coba login manual maupun tombol *Login Cepat Akun Demo* untuk masing-masing role (`admin`, `petugas`, `siswa`) dan pastikan otomatis masuk ke dashboard masing-masing.
- [ ] **Registrasi Akun Siswa (`register.php`):** Klik *"Belum punya akun? Daftar sekarang"*, uji penolakan username duplikat & password `< 8` karakter / tidak cocok, lalu daftar akun baru dan pastikan akun baru langsung bisa login ke dashboard Pelapor.
- [ ] **Pembatasan Hak Akses Lintas Role:** Saat login sebagai `siswa`, coba akses `http://localhost/pengaduan_sekolah/admin/kelola_user.php` atau `petugas/pengaduan.php` — sistem harus menolak dan mengembalikan ke dashboard Pelapor.
- [ ] **Tambah Pengaduan (Pelapor):** Masuk sebagai `siswa`, buka **Tambah Pengaduan**, pilih kategori, isi judul & deskripsi, unggah 1–3 foto bukti, kirim, lalu verifikasi nomor otomatis (`ADU-YYYYMMDD-XXXX`) dan tanggal otomatis tersimpan di **Riwayat Pengaduan**.
- [ ] **Isolasi Data Pelapor:** Login menggunakan akun siswa kedua (hasil registrasi baru atau dibuat Admin), lalu pastikan riwayat pengaduan hanya menampilkan miliknya sendiri dan tidak bisa membuka lampiran milik `siswa`.
- [ ] **Pencarian, Filter, Lightbox Foto & Ubah Status (Petugas):** Masuk sebagai `petugas`, buka **Data Pengaduan**, uji pencarian & filter kategori/status, klik **Detail & Status**, klik kartu **`Foto bukti ... · Klik untuk memperbesar`** untuk membuka lightbox, tutup lightbox (`×`, **Kembali ke Detail Pengaduan**, klik luar, atau `Esc`) dan pastikan kembali ke modal detail, lalu ubah status ke `Diproses` / `Selesai`.
- [ ] **Kelola Akun (Admin):** Masuk sebagai `admin`, buka **Kelola Pengguna**, tambah akun baru (`petugas`/`pelapor`), lalu ubah nama atau role akun tersebut dan pastikan perubahan tersimpan di database.
- [ ] **Logout Instan:** Klik tombol **Keluar / Logout** di sidebar maupun dropdown profil pada seluruh role dan pastikan langsung keluar ke `login.php` tanpa dialog konfirmasi.
- [ ] **Responsivitas Desktop & Mobile:** Perkecil lebar jendela browser (atau gunakan mode perangkat HP di DevTools) untuk memastikan tabel tetap rapi dan sidebar berpindah ke menu *offcanvas* hamburger dengan baik.
# PengaduanSekolah
