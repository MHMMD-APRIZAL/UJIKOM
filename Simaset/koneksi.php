<?php
/**
 * File: koneksi.php
 * Deskripsi: Konfigurasi dan inisialisasi koneksi database MySQL/MariaDB
 *            menggunakan PDO (PHP Data Objects) untuk aplikasi SIMASET.
 * Keamanan : Mengaktifkan PDO::ERRMODE_EXCEPTION dan menonaktifkan
 *            emulasi prepared statement untuk mencegah SQL Injection.
 */

// Parameter koneksi server database lokal
$host    = "localhost";
$db      = "db_simaset";
$user    = "root";
$pass    = "";
$charset = "utf8mb4";

// Membentuk Data Source Name (DSN) PDO MySQL dengan charset UTF-8 penuh
$dsn    = "mysql:host=$host;dbname=$db;charset=$charset";

// Opsi konfigurasi PDO untuk keamanan dan konsistensi format hasil query
$option = [
    // Melempar PDOException saat terjadi error SQL agar dapat ditangani lewat try-catch
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

    // Mengembalikan setiap baris hasil query dalam bentuk array asosiatif
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

    // Menggunakan native prepared statement MySQL untuk proteksi penuh terhadap SQL Injection
    PDO::ATTR_EMULATE_PREPARES   => false,
];

// Membuka koneksi PDO ke database dan menangani kegagalan tanpa membocorkan detail server
try {
    $pdo = new PDO($dsn, $user, $pass, $option);
} catch (\PDOException $e) {
    error_log("Koneksi database SIMASET gagal: " . $e->getMessage());
    http_response_code(500);
    exit("Koneksi ke database gagal. Silakan periksa layanan MySQL/MariaDB dan coba lagi.");
}
