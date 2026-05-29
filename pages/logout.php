<?php
include '../includes/koneksi.php';
include '../functions/log_activity.php';

session_start();

// Catat aktivitas logout sebelum menghapus session
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', 'User berhasil logout dari sistem');
}

session_destroy();           // Hapus semua session
header("Location: login.php");
exit();
?>