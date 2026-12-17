<?php
/**
 * File: flash.php
 * Deskripsi: Menampilkan notifikasi flash message (sukses / gagal) dari $_SESSION
 *            menggunakan SweetAlert2. Pesan dihapus (unset) setelah ditampilkan agar
 *            hanya muncul satu kali.
 * Catatan  : Di-include tepat setelah script library SweetAlert2 dimuat.
 */
?>
<?php if (isset($_SESSION['success'])): ?>
<!-- Popup SweetAlert2 untuk notifikasi operasi berhasil -->
<script>
Swal.fire({
    icon: 'success',
    title: 'Berhasil!',
    // Mengamankan teks pesan dari potensi XSS di dalam blok script dengan json_encode + flag HEX
    text: <?= json_encode($_SESSION['success'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    confirmButtonColor: '#17569b'
});
</script>
<?php
    // Menghapus session success agar notifikasi tidak muncul ulang saat halaman di-refresh
    unset($_SESSION['success']);
endif;
?>

<?php if (isset($_SESSION['error'])): ?>
<!-- Popup SweetAlert2 untuk notifikasi validasi gagal atau error -->
<script>
Swal.fire({
    icon: 'error',
    title: 'Gagal!',
    // Mengamankan teks pesan dari potensi XSS di dalam blok script dengan json_encode + flag HEX
    text: <?= json_encode($_SESSION['error'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    confirmButtonColor: '#dc2626'
});
</script>
<?php
    // Menghapus session error agar notifikasi tidak muncul ulang saat halaman di-refresh
    unset($_SESSION['error']);
endif;
?>
