-- ============================================================================
-- File      : simaset.sql
-- Deskripsi : Skema database MySQL/MariaDB untuk aplikasi SIMASET
--             (Sistem Manajemen Multi-Tabel Sederhana) sesuai SRS Bab 5.
-- ============================================================================

-- Membuat dan memilih database utama db_simaset
CREATE DATABASE IF NOT EXISTS db_simaset;
USE db_simaset;

-- Tabel 1: pengguna (Entitas Master Pengguna dengan email bersifat UNIQUE)
CREATE TABLE IF NOT EXISTS pengguna (
    id_pengguna INT PRIMARY KEY AUTO_INCREMENT,
    nama        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE
);

-- Tabel 2: produk (Entitas Master Produk dengan atribut harga dan stok bertipe INT)
CREATE TABLE IF NOT EXISTS produk (
    id_produk   INT PRIMARY KEY AUTO_INCREMENT,
    nama_produk VARCHAR(100) NOT NULL,
    harga       INT NOT NULL,
    stok        INT NOT NULL
);
