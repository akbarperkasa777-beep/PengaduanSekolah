-- ============================================================
-- Database: pengaduan_sekolah
-- Sistem Pengaduan Layanan Sekolah
-- Siap diimpor langsung melalui phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS `pengaduan_sekolah`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `pengaduan_sekolah`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `complaint_attachments`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. Tabel users (Menyimpan akun Admin, Petugas, dan Pelapor)
-- ============================================================
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'petugas', 'pelapor') NOT NULL DEFAULT 'pelapor',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. Tabel categories (Menyimpan kategori pengaduan sekolah)
-- ============================================================
CREATE TABLE `categories` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. Tabel complaints (Menyimpan data pengaduan siswa)
-- ============================================================
CREATE TABLE `complaints` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nomor_pengaduan` VARCHAR(30) NOT NULL,
  `user_id` INT(11) NOT NULL,
  `category_id` INT(11) NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `isi` TEXT NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('Baru', 'Diproses', 'Selesai') NOT NULL DEFAULT 'Baru',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_complaints_nomor` (`nomor_pengaduan`),
  KEY `idx_complaints_user` (`user_id`),
  KEY `idx_complaints_category` (`category_id`),
  KEY `idx_complaints_status` (`status`),
  CONSTRAINT `fk_complaints_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_complaints_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. Tabel complaint_attachments (Foto bukti pengaduan)
-- ============================================================
CREATE TABLE `complaint_attachments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `complaint_id` INT(11) NOT NULL,
  `nama_file` VARCHAR(80) NOT NULL,
  `tanggal_upload` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attachments_complaint` (`complaint_id`),
  UNIQUE KEY `uq_attachments_filename` (`nama_file`),
  CONSTRAINT `fk_attachments_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL (SEED DATA)
-- Password seluruh akun demo di-hash menggunakan password_hash()
-- ============================================================

-- 1 akun Admin (admin / admin123)
-- 1 akun Petugas (petugas / petugas123)
-- 1 akun Pelapor (siswa / siswa123)
INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`) VALUES
(1, 'Administrator Sekolah', 'admin', '$2y$10$ZiarFu4l9Ela.RxoMHkm2u/YKiFRHP23srkCTa22ed00lEnfZ3L8W', 'admin'),
(2, 'Budi Santoso', 'petugas', '$2y$10$I6yftOLXd0iYD7b.VRvQQ.ueCOh16Le0qQzVoITnHPQEsit7cThnK', 'petugas'),
(3, 'Andi Pratama', 'siswa', '$2y$10$pV1MMWXsX9uryu8ps/y21O.8Upmh1eSBh/jyWTUOqpPtqcWkYCtnO', 'pelapor');

-- Kategori pengaduan sekolah
INSERT INTO `categories` (`id`, `nama_kategori`) VALUES
(1, 'Fasilitas & Sarana Prasarana'),
(2, 'Kebersihan & Lingkungan'),
(3, 'Layanan Akademik & Kurikulum'),
(4, 'Layanan Administrasi & TU'),
(5, 'Keamanan & Ketertiban'),
(6, 'Teknologi Informasi & Wi-Fi');

-- Data contoh pengaduan awal untuk Pelapor (Andi Pratama)
INSERT INTO `complaints` (`nomor_pengaduan`, `user_id`, `category_id`, `judul`, `isi`, `tanggal`, `status`) VALUES
('ADU-20261201-0001', 3, 1, 'Proyektor Lab RPL 1 Tidak Menyala', 'Saat jam praktik pemrograman berlangsung, proyektor di ruang Lab RPL 1 tidak dapat menampilkan gambar dan lampu indikator berkedip merah.', '2026-12-01 07:30:00', 'Baru'),
('ADU-20261201-0002', 3, 6, 'Koneksi Wi-Fi Area Perpustakaan Terputus', 'Sejak kemarin siang jaringan Wi-Fi siswa di ruang perpustakaan tidak bisa terhubung ke internet sehingga menyulitkan pencarian referensi tugas.', '2026-12-01 08:15:00', 'Diproses'),
('ADU-20261130-0001', 3, 2, 'Kran Air Wastafel Lantai 2 Bocor', 'Kran air di wastafel dekat toilet siswa lantai 2 terus menetes meskipun sudah ditutup rapat, membuat lantai menjadi licin.', '2026-11-30 10:20:00', 'Selesai');
