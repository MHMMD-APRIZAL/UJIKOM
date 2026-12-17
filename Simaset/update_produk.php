<?php
/**
 * File: update_produk.php
 * Deskripsi: Menampilkan formulir edit dan memproses pembaruan data entitas Produk
 *            pada aplikasi SIMASET (SRS FR-P.3, FR-C.1, FR-C.3, dan Black Box C.2).
 * Keamanan : Validasi parameter ID bilangan bulat positif, validasi rentang integer
 *            harga & stok (0 s.d. batas INT MySQL), PDO Prepared Statement, & sanitasi XSS.
 */

// Mengaktifkan output buffering agar redirect header() aman dari whitespace output
ob_start();
// Memulai session untuk flash message SweetAlert2 dan memuat koneksi PDO
session_start();
require 'koneksi.php';

// ================= VALIDASI ID & AMBIL DATA PRODUK =================
// Memastikan parameter URL id adalah bilangan bulat positif (>= 1)
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    $_SESSION['error'] = "ID produk tidak valid!";
    header("Location: index.php");
    exit;
}

// Mengambil data produk berdasarkan ID dengan PDO Prepared Statement
try {
    $stmt = $pdo->prepare("SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ?");
    $stmt->execute([$id]);
    $produk = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Gagal mengambil data produk ID {$id}: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan saat mengambil data produk!";
    header("Location: index.php");
    exit;
}

// Menangani kondisi ID produk tidak ditemukan di database
if (!$produk) {
    $_SESSION['error'] = "Data produk tidak ditemukan!";
    header("Location: index.php");
    exit;
}

// ================= PROSES UPDATE DATA PRODUK =================
if (isset($_POST['update'])) {
    // Membersihkan spasi berlebih di awal/akhir input
    $nama_produk = trim((string) ($_POST['nama_produk'] ?? ''));
    $harga       = trim((string) ($_POST['harga'] ?? ''));
    $stok        = trim((string) ($_POST['stok'] ?? ''));

    // Validasi bilangan bulat dalam rentang aman kolom INT MySQL (0 s.d. 2.147.483.647)
    $intRange    = ['options' => ['min_range' => 0, 'max_range' => 2147483647]];
    $harga_valid = filter_var($harga, FILTER_VALIDATE_INT, $intRange);
    $stok_valid  = filter_var($stok, FILTER_VALIDATE_INT, $intRange);

    // Validasi server-side: wajib isi, batas 100 karakter, dan validasi angka non-negatif
    if ($nama_produk === '' || $harga === '' || $stok === '') {
        $_SESSION['error'] = "Nama produk, harga, dan stok wajib diisi!";
    } elseif (mb_strlen($nama_produk) > 100) {
        $_SESSION['error'] = "Nama produk maksimal 100 karakter!";
    } elseif ($harga_valid === false) {
        $_SESSION['error'] = "Harga harus berupa angka bulat (0 s.d. 2.147.483.647) dan tidak boleh negatif!";
    } elseif ($stok_valid === false) {
        $_SESSION['error'] = "Stok harus berupa angka bulat (0 s.d. 2.147.483.647) dan tidak boleh negatif!";
    } else {
        try {
            // Memperbarui data produk menggunakan PDO Prepared Statement
            $stmt = $pdo->prepare("UPDATE produk SET nama_produk = ?, harga = ?, stok = ? WHERE id_produk = ?");
            $stmt->execute([$nama_produk, $harga_valid, $stok_valid, $id]);

            $_SESSION['success'] = "Data produk berhasil diupdate!";
            header("Location: index.php#produk");
            exit;
        } catch (PDOException $e) {
            error_log("Gagal update produk ID {$id}: " . $e->getMessage());
            $_SESSION['error'] = "Terjadi kesalahan pada database!";
        }
    }

    // Jika dikirim dari modal index.php, kembalikan langsung ke index.php tanpa pindah halaman
    if (isset($_POST['from_modal'])) {
        header("Location: index.php#produk");
        exit;
    }

    // Redirect kembali ke halaman edit saat validasi gagal pada akses langsung (pola Post-Redirect-Get)
    header("Location: update_produk.php?id=" . $id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Produk - SIMASET</title>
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
            <a href="index.php#pengguna" class="simaset-nav-link">Data Pengguna</a>
            <!-- Link navigasi ke bagian Data Produk di halaman utama -->
            <a href="index.php#produk" class="simaset-nav-link is-active">Data Produk</a>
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
                            <h1 class="section-title">Edit Data Produk</h1>
                            <span class="count-pill">#<?= (int) $produk['id_produk'] ?></span>
                        </div>
                        <p class="section-subtitle">Perbarui nama katalog, harga satuan, atau stok produk.</p>
                    </div>
                </div>
                <div class="edit-card-body">
                    <!-- Formulir pembaruan data produk -->
                    <form method="post">
                        <div class="mb-3">
                            <label for="editNamaProduk" class="simaset-label">Nama Produk</label>
                            <input type="text" id="editNamaProduk" name="nama_produk" class="simaset-input" maxlength="100"
                                   value="<?= htmlspecialchars($produk['nama_produk'], ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-12 col-sm-7">
                                <label for="editHarga" class="simaset-label">Harga Satuan (Rp)</label>
                                <input type="number" id="editHarga" name="harga" class="simaset-input" min="0" max="2147483647"
                                       value="<?= (int) $produk['harga'] ?>" required>
                            </div>
                            <div class="col-12 col-sm-5">
                                <label for="editStok" class="simaset-label">Stok</label>
                                <input type="number" id="editStok" name="stok" class="simaset-input" min="0" max="2147483647"
                                       value="<?= (int) $produk['stok'] ?>" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <!-- Link batal edit dan kembali ke tabel Data Produk tanpa mengubah data -->
                            <a href="index.php#produk" class="btn-cari">Batal</a>
                            <button type="submit" name="update" class="btn-simaset btn-simaset-green">Simpan Perubahan</button>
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
