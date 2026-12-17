-- ============================================================================
-- SIMASET (Sistem Manajemen Multi-Tabel Sederhana)
-- Skrip SQL Inisialisasi Database dan Tabel
-- Target Lingkungan: XAMPP (MySQL / MariaDB)
-- ============================================================================

-- 1. Membuat database db_simaset jika belum ada dengan dukungan penuh UTF-8 (utf8mb4)
CREATE DATABASE IF NOT EXISTS `db_simaset`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- 2. Memilih database db_simaset sebagai database aktif
USE `db_simaset`;

-- 3. Membuat tabel pengguna
CREATE TABLE IF NOT EXISTS `pengguna` (
    `id_pengguna` INT NOT NULL AUTO_INCREMENT,
    `nama` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_pengguna`),
    UNIQUE KEY `uq_pengguna_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Membuat tabel produk
CREATE TABLE IF NOT EXISTS `produk` (
    `id_produk` INT NOT NULL AUTO_INCREMENT,
    `nama_produk` VARCHAR(100) NOT NULL,
    `harga` INT NOT NULL,
    `stok` INT NOT NULL,
    PRIMARY KEY (`id_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
