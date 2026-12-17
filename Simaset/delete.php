<?php
/**
 * File: delete.php
 * Deskripsi: Memproses penghapusan data entitas Pengguna atau Produk pada SIMASET.
 * Keamanan : Menggunakan whitelist nama tabel/kolom, validasi ID integer positif,
 *            serta PDO Prepared Statement untuk mencegah SQL Injection.
 */

// Memulai session untuk flash message dan memuat koneksi PDO
session_start();
require 'koneksi.php';

// Daftar whitelist tabel yang diizinkan untuk operasi hapus (tidak mengambil nama tabel langsung dari URL)
$daftar = [
    'pengguna' => ['tabel' => 'pengguna', 'kolom_id' => 'id_pengguna', 'label' => 'pengguna'],
    'produk'   => ['tabel' => 'produk',   'kolom_id' => 'id_produk',   'label' => 'produk'],
];

// Mengambil dan memvalidasi parameter URL: table harus ada di whitelist, id harus bilangan bulat >= 1
$jenis = trim((string) ($_GET['table'] ?? ''));
$id    = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

// ================= VALIDASI PARAMETER URL =================
// Menolak akses langsung tanpa parameter yang valid (Skenario Black Box E.2)
if (!isset($daftar[$jenis]) || $id === false) {
    $_SESSION['error'] = "Permintaan hapus tidak valid! Parameter table dan id wajib diisi dengan benar.";
    header("Location: index.php");
    exit;
}

// Mengambil konfigurasi tabel yang sudah terverifikasi dari whitelist
$t = $daftar[$jenis];

// ================= PROSES HAPUS DATA (DELETE) =================
try {
    // Menjalankan query DELETE dengan PDO Prepared Statement
    $stmt = $pdo->prepare("DELETE FROM {$t['tabel']} WHERE {$t['kolom_id']} = ?");
    $stmt->execute([$id]);

    // Memastikan benar-benar ada baris yang terhapus di database
    if ($stmt->rowCount() > 0) {
        $_SESSION['success'] = "Data " . $t['label'] . " berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Data " . $t['label'] . " tidak ditemukan!";
    }
} catch (PDOException $e) {
    error_log("Gagal menghapus data {$t['tabel']}: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan pada database!";
}

// Mengalihkan kembali ke posisi tabel terkait pada halaman utama (pola Post-Redirect-Get)
header("Location: index.php#" . $t['tabel']);
exit;
