<?php
/**
 * Proses Logout & Hapus Session
 * Sistem Pengaduan Layanan Sekolah
 */

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

// Kosongkan seluruh data session
$_SESSION = [];

// Hapus cookie session di browser jika ada
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Hancurkan session aktif
session_destroy();

// Mulai session baru sebentar untuk menampilkan pesan berhasil logout di halaman login
session_start();
set_flash('success', 'Anda telah berhasil keluar dari sistem.');

header('Location: ' . url('login.php'));
exit;
