<?php
/**
 * Halaman Entry Point (Redirect Otomatis)
 * Sistem Pengaduan Layanan Sekolah
 */

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect_by_role($_SESSION['user_role']);
}

header('Location: ' . url('login.php'));
exit;
