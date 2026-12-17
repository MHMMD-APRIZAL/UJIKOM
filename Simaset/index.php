<?php
/**
 * File: index.php
 * Deskripsi: Halaman utama dashboard SIMASET (Sistem Manajemen Multi-Tabel Sederhana)
 *            untuk menampilkan statistik ringkasan, pencarian, penambahan (Create),
 *            penampilan daftar (Read), serta pemicu Edit dan Hapus untuk tabel
 *            pengguna dan produk.
 * Standar  : PHP Native Prosedural, PDO Prepared Statements (NFR-I.6), validasi &
 *            sanitasi input/output (NFR-I.10), Bootstrap 5, dan SweetAlert2 (NFR-I.8).
 */

// Mengaktifkan output buffering agar redirect header() aman dari whitespace output
ob_start();
// Memulai session untuk menyimpan flash message SweetAlert2 dan memuat koneksi PDO
session_start();
require 'koneksi.php';

// ================= PROSES TAMBAH PENGGUNA (CREATE) =================
if (isset($_POST['tambah_pengguna'])) {
    // Membersihkan spasi berlebih di awal dan akhir input formulir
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
            // Menyimpan data pengguna baru menggunakan PDO Prepared Statement (anti SQL Injection)
            $stmt = $pdo->prepare("INSERT INTO pengguna (nama, email) VALUES (?, ?)");
            $stmt->execute([$nama, $email]);
            $_SESSION['success'] = "Data pengguna berhasil ditambahkan!";
        } catch (PDOException $e) {
            // SQLSTATE 23000 menandakan pelanggaran constraint UNIQUE pada kolom email
            if ((string) $e->getCode() === '23000') {
                $_SESSION['error'] = "Email sudah terdaftar!";
            } else {
                error_log("Gagal menambah pengguna: " . $e->getMessage());
                $_SESSION['error'] = "Terjadi kesalahan pada database!";
            }
        }
    }

    // Redirect ke bagian tabel pengguna (pola Post-Redirect-Get agar tidak submit ulang saat refresh)
    header("Location: index.php#pengguna");
    exit;
}

// ================= PROSES TAMBAH PRODUK (CREATE) =================
if (isset($_POST['tambah_produk'])) {
    // Membersihkan spasi berlebih di awal dan akhir input formulir
    $nama_produk = trim((string) ($_POST['nama_produk'] ?? ''));
    $harga       = trim((string) ($_POST['harga'] ?? ''));
    $stok        = trim((string) ($_POST['stok'] ?? ''));

    // Validasi bilangan bulat dalam rentang aman kolom INT MySQL (0 s.d. 2.147.483.647)
    $intRange    = ['options' => ['min_range' => 0, 'max_range' => 2147483647]];
    $harga_valid = filter_var($harga, FILTER_VALIDATE_INT, $intRange);
    $stok_valid  = filter_var($stok, FILTER_VALIDATE_INT, $intRange);

    // Validasi server-side: wajib isi, batas 100 karakter, dan angka non-negatif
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
            // Menyimpan data produk baru menggunakan PDO Prepared Statement
            $stmt = $pdo->prepare("INSERT INTO produk (nama_produk, harga, stok) VALUES (?, ?, ?)");
            $stmt->execute([$nama_produk, $harga_valid, $stok_valid]);
            $_SESSION['success'] = "Data produk berhasil ditambahkan!";
        } catch (PDOException $e) {
            error_log("Gagal menambah produk: " . $e->getMessage());
            $_SESSION['error'] = "Terjadi kesalahan pada database!";
        }
    }

    // Redirect ke bagian tabel produk (pola Post-Redirect-Get)
    header("Location: index.php#produk");
    exit;
}

// ================= INISIALISASI DEFAULT DATA & STATISTIK =================
// Diinisialisasi di awal agar selalu terdefinisi aman jika query SELECT mengalami kegagalan
$totalPengguna   = 0;
$jenisProduk     = 0;
$totalStok       = 0;
$nilaiInventaris = 0;
$penggunaList    = [];
$produkList      = [];

// Mengambil kata kunci pencarian dari parameter URL (GET)
$cariPengguna = trim((string) ($_GET['cari_pengguna'] ?? ''));
$cariProduk   = trim((string) ($_GET['cari_produk'] ?? ''));

// ================= QUERY STATISTIK, PENCARIAN, & READ DATA =================
try {
    // 1. Menghitung total data pengguna dengan PDO Prepared Statement
    $stmtTotalPengguna = $pdo->prepare("SELECT COUNT(*) FROM pengguna");
    $stmtTotalPengguna->execute();
    $totalPengguna = (int) $stmtTotalPengguna->fetchColumn();

    // 2. Menghitung ringkasan katalog produk (jumlah jenis, total unit stok, dan estimasi nilai inventaris)
    $stmtProdukStats = $pdo->prepare("
        SELECT
            COUNT(*) AS jenis_produk,
            COALESCE(SUM(stok), 0) AS total_stok,
            COALESCE(SUM(CAST(harga AS SIGNED) * CAST(stok AS SIGNED)), 0) AS nilai_inventaris
        FROM produk
    ");
    $stmtProdukStats->execute();
    $produkStats = $stmtProdukStats->fetch() ?: [];

    $jenisProduk     = (int) ($produkStats['jenis_produk'] ?? 0);
    $totalStok       = (int) ($produkStats['total_stok'] ?? 0);
    $nilaiInventaris = (int) ($produkStats['nilai_inventaris'] ?? 0);

    // 3. Mengambil daftar pengguna (dengan filter pencarian bila kata kunci diisi)
    if ($cariPengguna !== '') {
        // Escape karakter wildcard LIKE (\, %, _) agar diperlakukan sebagai karakter literal
        $likePengguna = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cariPengguna) . '%';
        $stmtPengguna = $pdo->prepare("SELECT id_pengguna, nama, email FROM pengguna WHERE nama LIKE ? OR email LIKE ? ORDER BY id_pengguna DESC");
        $stmtPengguna->execute([$likePengguna, $likePengguna]);
    } else {
        $stmtPengguna = $pdo->prepare("SELECT id_pengguna, nama, email FROM pengguna ORDER BY id_pengguna DESC");
        $stmtPengguna->execute();
    }
    $penggunaList = $stmtPengguna->fetchAll();

    // 4. Mengambil daftar produk (dengan filter pencarian bila kata kunci diisi)
    if ($cariProduk !== '') {
        // Escape karakter wildcard LIKE (\, %, _) agar diperlakukan sebagai karakter literal
        $likeProduk = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cariProduk) . '%';
        $stmtProduk = $pdo->prepare("SELECT id_produk, nama_produk, harga, stok FROM produk WHERE nama_produk LIKE ? ORDER BY id_produk DESC");
        $stmtProduk->execute([$likeProduk]);
    } else {
        $stmtProduk = $pdo->prepare("SELECT id_produk, nama_produk, harga, stok FROM produk ORDER BY id_produk DESC");
        $stmtProduk->execute();
    }
    $produkList = $stmtProduk->fetchAll();
} catch (PDOException $e) {
    // Mencatat error ke log server dan memberi tahu pengguna tanpa menyebabkan fatal error
    error_log("Gagal memuat data dashboard SIMASET: " . $e->getMessage());
    if (!isset($_SESSION['error'])) {
        $_SESSION['error'] = "Gagal memuat data dari database!";
    }
}

// Menyusun URL reset pencarian agar filter pada tabel lain tetap dipertahankan
$resetPenggunaUrl = $cariProduk !== '' ? 'index.php?cari_produk=' . urlencode($cariProduk) . '#pengguna' : 'index.php#pengguna';
$resetProdukUrl   = $cariPengguna !== '' ? 'index.php?cari_pengguna=' . urlencode($cariPengguna) . '#produk' : 'index.php#produk';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIMASET - Sistem Manajemen Multi-Tabel Sederhana</title>
    <!-- Preconnect ke server Google Fonts untuk mempercepat pemuatan font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Link Google Fonts: Font Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Link CDN CSS Bootstrap 5.3.3 untuk layout responsif & komponen modal -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Link file CSS kustom SIMASET -->
    <link href="style.css" rel="stylesheet">
</head>
<body>

<!-- FLOATING GLASS PILL NAVBAR -->
<div class="simaset-navbar-wrap">
    <header class="simaset-navbar" id="simasetNavbar">
        <!-- Link logo utama menuju halaman dashboard (index.php) -->
        <a href="index.php" class="simaset-brand">
            <img src="assets/logo-simaset.png" alt="SIMASET - Sistem Manajemen Aset" class="brand-logo">
        </a>
        <nav class="simaset-nav-links" aria-label="Navigasi utama">
            <!-- Link navigasi ke bagian Ringkasan Statistik -->
            <a href="#ringkasan" class="simaset-nav-link is-active" data-section="ringkasan">Ringkasan</a>
            <!-- Link navigasi ke bagian Tabel Data Pengguna -->
            <a href="#pengguna" class="simaset-nav-link" data-section="pengguna">Data Pengguna</a>
            <!-- Link navigasi ke bagian Tabel Data Produk -->
            <a href="#produk" class="simaset-nav-link" data-section="produk">Data Produk</a>
        </nav>
    </header>
</div>

<main class="simaset-main">
    <div class="simaset-container">

        <!-- ================= KARTU STATISTIK ================= -->
        <section id="ringkasan" class="stats-grid" aria-label="Ringkasan statistik">
            <div class="stat-card">
                <div class="stat-label">TOTAL PENGGUNA</div>
                <div class="stat-value"><?= number_format($totalPengguna, 0, ',', '.') ?></div>
                <div class="stat-desc">Pengguna terdaftar aktif</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">JENIS PRODUK</div>
                <div class="stat-value"><?= number_format($jenisProduk, 0, ',', '.') ?></div>
                <div class="stat-desc">Item katalog tercatat</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">TOTAL UNIT STOK</div>
                <div class="stat-value"><?= number_format($totalStok, 0, ',', '.') ?></div>
                <div class="stat-desc">Akumulasi seluruh stok</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">NILAI INVENTARIS</div>
                <div class="stat-value is-blue">Rp <?= number_format($nilaiInventaris, 0, ',', '.') ?></div>
                <div class="stat-desc">Estimasi nilai seluruh produk</div>
            </div>
        </section>

        <!-- ================= MANAJEMEN DATA PENGGUNA ================= -->
        <section id="pengguna" class="section-card">
            <div class="section-header">
                <div class="section-heading">
                    <div class="section-title-row">
                        <h2 class="section-title">Manajemen Data Pengguna</h2>
                        <span class="count-pill"><?= count($penggunaList) ?> Data</span>
                    </div>
                    <p class="section-subtitle">Kelola daftar pengguna dan alamat email terdaftar.</p>
                </div>

                <div class="section-actions">
                    <!-- Form pencarian pengguna berdasarkan nama atau email -->
                    <form method="get" action="index.php#pengguna" class="search-form">
                        <?php if ($cariProduk !== ''): ?>
                        <input type="hidden" name="cari_produk" value="<?= htmlspecialchars($cariProduk, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                        <input type="text"
                               name="cari_pengguna"
                               class="search-input"
                               placeholder="Cari nama atau email..."
                               value="<?= htmlspecialchars($cariPengguna, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-cari">Cari</button>
                        <?php if ($cariPengguna !== ''): ?>
                        <!-- Link untuk mereset filter pencarian pengguna -->
                        <a href="<?= htmlspecialchars($resetPenggunaUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-cari">Reset</a>
                        <?php endif; ?>
                    </form>
                    <button type="button"
                            class="btn-simaset btn-simaset-blue"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTambahPengguna">
                        + Tambah Pengguna
                    </button>
                </div>
            </div>

            <?php if (empty($penggunaList)): ?>
            <!-- Tampilan kosong saat tabel pengguna belum berisi data atau hasil pencarian nihil -->
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                    stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <?php if ($cariPengguna !== ''): ?>
                <h3 class="empty-title">Data pengguna tidak ditemukan...</h3>
                <p class="empty-desc">Tidak ada pengguna yang cocok dengan kata kunci "<?= htmlspecialchars($cariPengguna, ENT_QUOTES, 'UTF-8') ?>".</p>
                <!-- Link kembali menampilkan seluruh data pengguna -->
                <a href="<?= htmlspecialchars($resetPenggunaUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-cari">Tampilkan Semua Pengguna</a>
                <?php else: ?>
                <h3 class="empty-title">Tidak ada data pengguna...</h3>
                <button type="button"
                        class="btn-simaset btn-simaset-blue"
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahPengguna">
                    + Tambah Pengguna Pertama
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- Tabel daftar pengguna responsif -->
            <div class="table-responsive">
                <table class="simaset-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($penggunaList as $p): ?>
                        <tr>
                            <td class="cell-id">#<?= (int) $p['id_pengguna'] ?></td>
                            <td class="cell-strong"><?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($p['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-end text-nowrap">
                                <div class="action-group">
                                    <!-- Tombol pemicu modal pop-up edit data pengguna berdasarkan ID -->
                                    <button type="button"
                                            class="btn-table-action btn-table-edit btn-edit-pengguna"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditPengguna"
                                            data-id="<?= (int) $p['id_pengguna'] ?>"
                                            data-nama="<?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-email="<?= htmlspecialchars($p['email'], ENT_QUOTES, 'UTF-8') ?>">
                                        Edit
                                    </button>
                                    <!-- Tombol pemicu dialog konfirmasi hapus SweetAlert2 -->
                                    <button type="button"
                                            class="btn-table-action btn-table-delete btn-hapus"
                                            data-href="delete.php?table=pengguna&id=<?= (int) $p['id_pengguna'] ?>"
                                            data-nama="<?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

        <!-- ================= MANAJEMEN DATA PRODUK ================= -->
        <section id="produk" class="section-card">
            <div class="section-header">
                <div class="section-heading">
                    <div class="section-title-row">
                        <h2 class="section-title">Manajemen Data Produk</h2>
                        <span class="count-pill"><?= count($produkList) ?> Data</span>
                    </div>
                    <p class="section-subtitle">Kelola katalog produk, harga satuan, serta ketersediaan stok.</p>
                </div>

                <div class="section-actions">
                    <!-- Form pencarian produk berdasarkan nama produk -->
                    <form method="get" action="index.php#produk" class="search-form">
                        <?php if ($cariPengguna !== ''): ?>
                        <input type="hidden" name="cari_pengguna" value="<?= htmlspecialchars($cariPengguna, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                        <input type="text"
                               name="cari_produk"
                               class="search-input"
                               placeholder="Cari nama produk..."
                               value="<?= htmlspecialchars($cariProduk, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn-cari">Cari</button>
                        <?php if ($cariProduk !== ''): ?>
                        <!-- Link untuk mereset filter pencarian produk -->
                        <a href="<?= htmlspecialchars($resetProdukUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-cari">Reset</a>
                        <?php endif; ?>
                    </form>
                    <button type="button"
                            class="btn-simaset btn-simaset-green"
                            data-bs-toggle="modal"
                            data-bs-target="#modalTambahProduk">
                        + Tambah Produk
                    </button>
                </div>
            </div>

            <?php if (empty($produkList)): ?>
            <!-- Tampilan kosong saat tabel produk belum berisi data atau hasil pencarian nihil -->
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16.5 9.4 7.55 4.24"></path>
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.29 7 12 12 20.71 7"></polyline>
                        <line x1="12" y1="22" x2="12" y2="12"></line>
                    </svg>
                </div>
                <?php if ($cariProduk !== ''): ?>
                <h3 class="empty-title">Data produk tidak ditemukan...</h3>
                <p class="empty-desc">Tidak ada produk yang cocok dengan kata kunci "<?= htmlspecialchars($cariProduk, ENT_QUOTES, 'UTF-8') ?>".</p>
                <!-- Link kembali menampilkan seluruh data produk -->
                <a href="<?= htmlspecialchars($resetProdukUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-cari">Tampilkan Semua Produk</a>
                <?php else: ?>
                <h3 class="empty-title">Tidak ada data produk...</h3>
                <button type="button"
                        class="btn-simaset btn-simaset-green"
                        data-bs-toggle="modal"
                        data-bs-target="#modalTambahProduk">
                    + Tambah Produk Pertama
                </button>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- Tabel daftar produk responsif -->
            <div class="table-responsive">
                <table class="simaset-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Produk</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produkList as $pr): ?>
                        <?php
                            // Menentukan warna indikator status stok: habis (0), menipis (1-5), atau aman (>5)
                            $stokClass = 'stok-aman';
                            if ((int) $pr['stok'] === 0) {
                                $stokClass = 'stok-habis';
                            } elseif ((int) $pr['stok'] <= 5) {
                                $stokClass = 'stok-menipis';
                            }
                        ?>
                        <tr>
                            <td class="cell-id">#<?= (int) $pr['id_produk'] ?></td>
                            <td class="cell-strong"><?= htmlspecialchars($pr['nama_produk'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="cell-price">Rp <?= number_format((int) $pr['harga'], 0, ',', '.') ?></td>
                            <td>
                                <span class="stok-badge <?= $stokClass ?>">
                                    <?= number_format((int) $pr['stok'], 0, ',', '.') ?> unit
                                </span>
                            </td>
                            <td class="text-end text-nowrap">
                                <div class="action-group">
                                    <!-- Tombol pemicu modal pop-up edit data produk berdasarkan ID -->
                                    <button type="button"
                                            class="btn-table-action btn-table-edit btn-edit-produk"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditProduk"
                                            data-id="<?= (int) $pr['id_produk'] ?>"
                                            data-nama="<?= htmlspecialchars($pr['nama_produk'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-harga="<?= (int) $pr['harga'] ?>"
                                            data-stok="<?= (int) $pr['stok'] ?>">
                                        Edit
                                    </button>
                                    <!-- Tombol pemicu dialog konfirmasi hapus SweetAlert2 -->
                                    <button type="button"
                                            class="btn-table-action btn-table-delete btn-hapus"
                                            data-href="delete.php?table=produk&id=<?= (int) $pr['id_produk'] ?>"
                                            data-nama="<?= htmlspecialchars($pr['nama_produk'], ENT_QUOTES, 'UTF-8') ?>">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<!-- ================= MODAL TAMBAH PENGGUNA ================= -->
<div class="modal fade simaset-modal" id="modalTambahPengguna" tabindex="-1" aria-labelledby="modalTambahPenggunaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahPenggunaLabel">Tambah Pengguna Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="inputNamaPengguna" class="simaset-label">Nama Pengguna</label>
                        <input type="text" id="inputNamaPengguna" name="nama" class="simaset-input" placeholder="Masukkan nama lengkap" maxlength="100" required>
                    </div>
                    <div>
                        <label for="inputEmailPengguna" class="simaset-label">Alamat Email</label>
                        <input type="email" id="inputEmailPengguna" name="email" class="simaset-input" placeholder="contoh@email.com" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cari" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_pengguna" class="btn-simaset btn-simaset-blue">Simpan Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL TAMBAH PRODUK ================= -->
<div class="modal fade simaset-modal" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahProdukLabel">Tambah Produk Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="inputNamaProduk" class="simaset-label">Nama Produk</label>
                        <input type="text" id="inputNamaProduk" name="nama_produk" class="simaset-input" placeholder="Masukkan nama produk" maxlength="100" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-7">
                            <label for="inputHargaProduk" class="simaset-label">Harga Satuan (Rp)</label>
                            <input type="number" id="inputHargaProduk" name="harga" class="simaset-input" placeholder="0" min="0" max="2147483647" required>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label for="inputStokProduk" class="simaset-label">Stok</label>
                            <input type="number" id="inputStokProduk" name="stok" class="simaset-input" placeholder="0" min="0" max="2147483647" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cari" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_produk" class="btn-simaset btn-simaset-green">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>
                            
<!-- ================= MODAL EDIT PENGGUNA ================= -->
<div class="modal fade simaset-modal" id="modalEditPengguna" tabindex="-1" aria-labelledby="modalEditPenggunaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <!-- Form dikirim ke update_pengguna.php agar proses validasi & update tetap terpusat -->
            <form method="post" id="formEditPengguna" action="update_pengguna.php">
                <input type="hidden" name="from_modal" value="1">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title" id="modalEditPenggunaLabel">Edit Data Pengguna</h5>
                        <span class="count-pill" id="badgeEditPenggunaId">#0</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editNamaPengguna" class="simaset-label">Nama Pengguna</label>
                        <input type="text" id="editNamaPengguna" name="nama" class="simaset-input" placeholder="Masukkan nama lengkap" maxlength="100" required>
                    </div>
                    <div>
                        <label for="editEmailPengguna" class="simaset-label">Alamat Email</label>
                        <input type="email" id="editEmailPengguna" name="email" class="simaset-input" placeholder="contoh@email.com" maxlength="100" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cari" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update" class="btn-simaset btn-simaset-blue">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL EDIT PRODUK ================= -->
<div class="modal fade simaset-modal" id="modalEditProduk" tabindex="-1" aria-labelledby="modalEditProdukLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <!-- Form dikirim ke update_produk.php agar proses validasi & update tetap terpusat -->
            <form method="post" id="formEditProduk" action="update_produk.php">
                <input type="hidden" name="from_modal" value="1">
                <div class="modal-header">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="modal-title" id="modalEditProdukLabel">Edit Data Produk</h5>
                        <span class="count-pill" id="badgeEditProdukId">#0</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="editNamaProduk" class="simaset-label">Nama Produk</label>
                        <input type="text" id="editNamaProduk" name="nama_produk" class="simaset-input" placeholder="Masukkan nama produk" maxlength="100" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-sm-7">
                            <label for="editHargaProduk" class="simaset-label">Harga Satuan (Rp)</label>
                            <input type="number" id="editHargaProduk" name="harga" class="simaset-input" placeholder="0" min="0" max="2147483647" required>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label for="editStokProduk" class="simaset-label">Stok</label>
                            <input type="number" id="editStokProduk" name="stok" class="simaset-input" placeholder="0" min="0" max="2147483647" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cari" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update" class="btn-simaset btn-simaset-green">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Link CDN JavaScript Bundle Bootstrap 5.3.3 (termasuk Popper untuk interaksi Modal) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Link CDN Library SweetAlert2 v11 untuk dialog konfirmasi & popup notifikasi -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<?php
// Memuat notifikasi flash SweetAlert2 jika ada pesan sukses/error dari proses CRUD sebelumnya
include 'flash.php';
?>

<script>
// ================= ELEVASI NAVBAR & ACTIVE PILL SAAT SCROLL =================
// Menambahkan bayangan navbar saat halaman di-scroll dan menyorot menu seksi yang sedang aktif
(function () {
    const navbar = document.getElementById('simasetNavbar');
    const navLinks = document.querySelectorAll('.simaset-nav-link[data-section]');
    const sections = ['ringkasan', 'pengguna', 'produk']
        .map(function (id) { return document.getElementById(id); })
        .filter(Boolean);

    function setActiveLink(id) {
        navLinks.forEach(function (link) {
            link.classList.toggle('is-active', link.dataset.section === id);
        });
    }

    function updateNavbarOnScroll() {
        const y = window.scrollY;
        if (navbar) {
            navbar.classList.toggle('is-scrolled', y > 10);
        }

        let current = 'ringkasan';
        const offset = 140;
        sections.forEach(function (sec) {
            if (y + offset >= sec.offsetTop) {
                current = sec.id;
            }
        });

        // Jika scroll sudah mendekati bagian paling bawah halaman, aktifkan seksi terakhir
        if (y > 40 && (window.innerHeight + y) >= document.documentElement.scrollHeight - 24) {
            current = sections[sections.length - 1].id;
        }

        setActiveLink(current);
    }

    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            setActiveLink(this.dataset.section);
        });
    });

    window.addEventListener('scroll', updateNavbarOnScroll, { passive: true });
    updateNavbarOnScroll();
})();

// ================= AUTO-FOCUS INPUT SAAT MODAL DIBUKA =================
// Mengarahkan kursor otomatis ke kolom pertama saat modal Tambah/Edit tampil
document.getElementById('modalTambahPengguna').addEventListener('shown.bs.modal', function () {
    document.getElementById('inputNamaPengguna').focus();
});

document.getElementById('modalTambahProduk').addEventListener('shown.bs.modal', function () {
    document.getElementById('inputNamaProduk').focus();
});

document.getElementById('modalEditPengguna').addEventListener('shown.bs.modal', function () {
    document.getElementById('editNamaPengguna').focus();
});

document.getElementById('modalEditProduk').addEventListener('shown.bs.modal', function () {
    document.getElementById('editNamaProduk').focus();
});

// ================= ISI FORM MODAL EDIT PENGGUNA & PRODUK =================
// Mengisi nilai awal formulir modal Edit sesuai data baris tabel yang diklik tanpa pindah halaman
document.querySelectorAll('.btn-edit-pengguna').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const id    = this.dataset.id;
        const nama  = this.dataset.nama;
        const email = this.dataset.email;

        document.getElementById('formEditPengguna').action = 'update_pengguna.php?id=' + encodeURIComponent(id);
        document.getElementById('badgeEditPenggunaId').textContent = '#' + id;
        document.getElementById('editNamaPengguna').value = nama;
        document.getElementById('editEmailPengguna').value = email;
    });
});

document.querySelectorAll('.btn-edit-produk').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const id    = this.dataset.id;
        const nama  = this.dataset.nama;
        const harga = this.dataset.harga;
        const stok  = this.dataset.stok;

        document.getElementById('formEditProduk').action = 'update_produk.php?id=' + encodeURIComponent(id);
        document.getElementById('badgeEditProdukId').textContent = '#' + id;
        document.getElementById('editNamaProduk').value = nama;
        document.getElementById('editHargaProduk').value = harga;
        document.getElementById('editStokProduk').value = stok;
    });
});

// ================= KONFIRMASI HAPUS INTERAKTIF (SWEETALERT2) =================
// Mencegat klik tombol Hapus untuk menampilkan dialog konfirmasi (SRS FR-C.2 & Black Box D.1-D.3)
document.querySelectorAll('.btn-hapus').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const url  = this.dataset.href; // URL tujuan delete.php beserta parameter table & id
        const nama = this.dataset.nama; // Nama data yang ditampilkan pada teks konfirmasi

        Swal.fire({
            title: 'Yakin hapus data?',
            text: nama + ' akan dihapus permanen!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            // Hanya mengarahkan ke delete.php apabila Admin mengklik "Ya, Hapus!"
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
});
</script>

<?php
// Mengirim seluruh isi output buffer ke browser
ob_end_flush();
?>
</body>
</html>
