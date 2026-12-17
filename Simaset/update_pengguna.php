<?php
/**
 * File: update_pengguna.php
 * Deskripsi: Menampilkan formulir edit dan memproses pembaruan data entitas Pengguna
 *            pada aplikasi SIMASET (SRS FR-U.3, FR-C.1, FR-C.3, dan Black Box E.3).
 * Keamanan : Validasi parameter ID bilangan bulat positif, validasi format email &
 *            panjang karakter, PDO Prepared Statement, serta sanitasi output XSS.
 */

// Mengaktifkan output buffering agar redirect header() aman dari whitespace output
ob_start();
// Memulai session untuk flash message SweetAlert2 dan memuat koneksi PDO
session_start();
require 'koneksi.php';

// ================= VALIDASI ID & AMBIL DATA PENGGUNA =================
// Memastikan parameter URL id adalah bilangan bulat positif (>= 1)
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    $_SESSION['error'] = "ID pengguna tidak valid!";
    header("Location: index.php");
    exit;
}

// Mengambil data pengguna berdasarkan ID dengan PDO Prepared Statement
try {
    $stmt = $pdo->prepare("SELECT id_pengguna, nama, email FROM pengguna WHERE id_pengguna = ?");
    $stmt->execute([$id]);
    $pengguna = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Gagal mengambil data pengguna ID {$id}: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan saat mengambil data pengguna!";
    header("Location: index.php");
    exit;
}

// Menangani kondisi ID tidak ditemukan di database (Skenario Black Box E.3)
if (!$pengguna) {
    $_SESSION['error'] = "Data pengguna tidak ditemukan!";
    header("Location: index.php");
    exit;
}

// ================= PROSES UPDATE DATA PENGGUNA =================
if (isset($_POST['update'])) {
    // Membersihkan spasi berlebih di awal/akhir input
    $nama  = trim((string) ($_POST['nama'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));

    // Validasi server-side: wajib isi, batas panjang kolom VARCHAR(100), dan format email
    if ($nama === '' || $email === '') {
        $_SESSION['error'] = "Nama dan email wajib diisi!";
    } elseif (mb_strlen($nama) > 100 || mb_strlen($email) > 100) {
        $_SESSION['error'] = "Nama dan email maksimal 100 karakter!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Format email tidak valid!";
    } else {
        try {
            // Memperbarui data pengguna menggunakan PDO Prepared Statement
            $stmt = $pdo->prepare("UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?");
            $stmt->execute([$nama, $email, $id]);

            $_SESSION['success'] = "Data pengguna berhasil diupdate!";
            header("Location: index.php#pengguna");
            exit;
        } catch (PDOException $e) {
            // SQLSTATE 23000 menandakan pelanggaran constraint UNIQUE pada kolom email
            if ((string) $e->getCode() === '23000') {
                $_SESSION['error'] = "Email sudah terdaftar!";
            } else {
                error_log("Gagal update pengguna ID {$id}: " . $e->getMessage());
                $_SESSION['error'] = "Terjadi kesalahan pada database!";
            }
        }
    }

    // Jika dikirim dari modal index.php, kembalikan langsung ke index.php tanpa pindah halaman
    if (isset($_POST['from_modal'])) {
        header("Location: index.php#pengguna");
        exit;
    }

    // Redirect kembali ke halaman edit saat validasi gagal pada akses langsung (pola Post-Redirect-Get)
    header("Location: update_pengguna.php?id=" . $id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Pengguna - SIMASET</title>
    <!-- Preconnect ke server Google Fonts untuk mempercepat pemuatan font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Link Google Fonts: Font Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Link CDN CSS Bootstrap 5.3.3 untuk layout responsif -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Link file CSS kustom SIMASET -->
    <link href="style.css" rel="stylesheet">
</head>
<body>

<!-- FLOATING GLASS PILL NAVBAR -->
<div class="simaset-navbar-wrap">
    <header class="simaset-navbar">
        <!-- Link logo utama menuju halaman dashboard (index.php) -->
        <a href="index.php" class="simaset-brand">
            <img src="assets/logo-simaset.png" alt="SIMASET - Sistem Manajemen Aset" class="brand-logo">
        </a>
        <nav class="simaset-nav-links" aria-label="Navigasi utama">
            <!-- Link navigasi ke bagian Data Pengguna di halaman utama -->
            <a href="index.php#pengguna" class="simaset-nav-link is-active">Data Pengguna</a>
            <!-- Link navigasi ke bagian Data Produk di halaman utama -->
            <a href="index.php#produk" class="simaset-nav-link">Data Produk</a>
            <!-- Link tombol kembali ke halaman utama -->
            <a href="index.php" class="simaset-nav-cta">Kembali</a>
        </nav>
    </header>
</div>

<main class="simaset-main">
    <div class="simaset-container">
        <div class="edit-card-wrapper">
            <div class="section-card">
                <div class="section-header">
                    <div class="section-heading">
                        <div class="section-title-row">
                            <h1 class="section-title">Edit Data Pengguna</h1>
                            <span class="count-pill">#<?= (int) $pengguna['id_pengguna'] ?></span>
                        </div>
                        <p class="section-subtitle">Perbarui informasi nama atau alamat email pengguna.</p>
                    </div>
                </div>
                <div class="edit-card-body">
                    <!-- Formulir pembaruan data pengguna -->
                    <form method="post">
                        <div class="mb-3">
                            <label for="editNama" class="simaset-label">Nama Pengguna</label>
                            <input type="text" id="editNama" name="nama" class="simaset-input" maxlength="100"
                                   value="<?= htmlspecialchars($pengguna['nama'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="mb-4">
                            <label for="editEmail" class="simaset-label">Alamat Email</label>
                            <input type="email" id="editEmail" name="email" class="simaset-input" maxlength="100"
                                   value="<?= htmlspecialchars($pengguna['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <!-- Link batal edit dan kembali ke tabel Data Pengguna tanpa mengubah data -->
                            <a href="index.php#pengguna" class="btn-cari">Batal</a>
                            <button type="submit" name="update" class="btn-simaset btn-simaset-blue">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Link CDN JavaScript Bundle Bootstrap 5.3.3 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Link CDN Library SweetAlert2 v11 untuk popup notifikasi -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
// Memuat notifikasi flash SweetAlert2 jika ada pesan validasi gagal di session
include 'flash.php';

// Mengirim isi output buffer ke browser
ob_end_flush();
?>
</body>
</html>
