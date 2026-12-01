<?php
/**
 * Halaman Registrasi Akun Siswa (Pelapor)
 * Sistem Pengaduan Layanan Sekolah
 *
 * Keamanan:
 * - Role selalu ditetapkan otomatis sebagai 'pelapor' di sisi server (PHP).
 * - Tidak menyediakan input atau pilihan role Admin/Petugas.
 * - Menggunakan prepared statement PDO & password_hash().
 */

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (is_logged_in()) {
    redirect_by_role($_SESSION['user_role']);
}

$errors = [];
$formData = [
    'nama'     => '',
    'username' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken       = $_POST['csrf_token'] ?? '';
    $nama            = trim($_POST['nama'] ?? '');
    $username        = trim($_POST['username'] ?? '');
    $password        = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $formData = [
        'nama'     => $nama,
        'username' => $username,
    ];

    // Validasi CSRF & seluruh input formulir di sisi server
    if (!verify_csrf($csrfToken)) {
        $errors[] = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    }
    if ($nama === '' || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (minimal 2 karakter, maksimal 100 karakter).';
    }
    if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
        $errors[] = 'Username wajib diisi (3 - 50 karakter: huruf, angka, titik, garis bawah, atau tanda hubung tanpa spasi).';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password wajib diisi minimal 8 karakter.';
    }
    if ($confirmPassword === '' || $password !== $confirmPassword) {
        $errors[] = 'Password dan konfirmasi password tidak sama.';
    }

    if (empty($errors)) {
        // Cek apakah username sudah digunakan oleh akun lain
        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
        $stmtCheck->execute(['username' => $username]);

        if ($stmtCheck->fetch()) {
            $errors[] = 'Username "' . $username . '" sudah digunakan. Silakan pilih username lain.';
        } else {
            // Tetapkan role secara paksa di sisi server sebagai 'pelapor'
            $role           = 'pelapor';
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmtInsert = $pdo->prepare('
                INSERT INTO users (nama, username, password, role)
                VALUES (:nama, :username, :password, :role)
            ');
            $stmtInsert->execute([
                'nama'     => $nama,
                'username' => $username,
                'password' => $hashedPassword,
                'role'     => $role,
            ]);

            set_flash(
                'success',
                'Pendaftaran akun siswa berhasil! Silakan login menggunakan username "' . $username . '".'
            );
            header('Location: ' . url('login.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Siswa — Sistem Pengaduan Layanan Sekolah</title>
    <link rel="icon" href="<?= e(school_favicon_url()) ?>">
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="login-page d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="container" style="max-width: 960px;">
        <div class="row g-0 shadow-lg rounded-4 overflow-hidden bg-white">
            <!-- Panel Kiri: Informasi Pendaftaran -->
            <div class="col-lg-5 login-hero text-white p-4 p-lg-5 d-flex flex-column justify-content-between">
                <div>
                    <?php $schoolLogoUrl = school_logo_url(); ?>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div class="brand-logo-lg d-flex align-items-center justify-content-center">
                            <?php if ($schoolLogoUrl !== null): ?>
                                <img src="<?= e($schoolLogoUrl) ?>"
                                     alt="Logo SMK PGRI 2 Ponorogo"
                                     class="brand-logo-img">
                            <?php else: ?>
                                <i class="bi bi-mortarboard-fill brand-logo-fallback fs-2"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h2 class="h4 fw-bold mb-0">SMK PGRI 2 Ponorogo</h2>
                            <small class="text-white-50">Sistem Pengaduan Layanan Sekolah</small>
                        </div>
                    </div>

                    <h3 class="h5 fw-semibold mb-3">Registrasi Akun Khusus Siswa (Pelapor)</h3>
                    <p class="small text-white-50 mb-4">
                        Buat akun siswa Anda untuk mulai mengirimkan laporan atau keluhan terkait layanan dan fasilitas sekolah serta memantau progres penanganannya secara real-time.
                    </p>
                </div>

                <div class="login-school-note small">
                    <i class="bi bi-person-check-fill me-2"></i>Akun pendaftar otomatis memiliki hak akses <strong>Pelapor (Siswa)</strong>.
                </div>
            </div>

            <!-- Panel Kanan: Form Pendaftaran Siswa -->
            <div class="col-lg-7 p-4 p-lg-5 d-flex flex-column justify-content-center">
                <div class="mb-4">
                    <h1 class="h4 fw-bold text-dark mb-1">Buat Akun Siswa</h1>
                    <p class="text-muted small mb-0">Lengkapi data di bawah ini dengan benar untuk mendaftar.</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger border-0 shadow-sm small" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Pendaftaran gagal:
                        </div>
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="registerForm" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-medium small">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-person-badge"></i>
                            </span>
                            <input type="text"
                                   class="form-control"
                                   id="nama"
                                   name="nama"
                                   value="<?= e($formData['nama']) ?>"
                                   placeholder="Contoh: Andi Pratama"
                                   minlength="2"
                                   maxlength="100"
                                   required
                                   autofocus>
                            <div class="invalid-feedback">Nama lengkap wajib diisi (2 - 100 karakter).</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label fw-medium small">
                            Username <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-person"></i>
                            </span>
                            <input type="text"
                                   class="form-control"
                                   id="username"
                                   name="username"
                                   value="<?= e($formData['username']) ?>"
                                   placeholder="Contoh: andi.pratama"
                                   pattern="[a-zA-Z0-9._-]{3,50}"
                                   minlength="3"
                                   maxlength="50"
                                   autocomplete="username"
                                   required>
                            <div class="invalid-feedback">Username harus 3 - 50 karakter tanpa spasi (huruf, angka, ., _, -).</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium small">
                            Password <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   placeholder="Minimal 8 karakter"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required>
                            <button class="btn btn-outline-secondary toggle-password"
                                    type="button"
                                    data-target="password"
                                    aria-label="Tampilkan atau sembunyikan password">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Password wajib diisi minimal 8 karakter.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label fw-medium small">
                            Konfirmasi Password <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-lock-fill"></i>
                            </span>
                            <input type="password"
                                   class="form-control"
                                   id="confirm_password"
                                   name="confirm_password"
                                   placeholder="Ulangi password Anda"
                                   minlength="8"
                                   autocomplete="new-password"
                                   required>
                            <button class="btn btn-outline-secondary toggle-password"
                                    type="button"
                                    data-target="confirm_password"
                                    aria-label="Tampilkan atau sembunyikan konfirmasi password">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback" id="confirmPasswordFeedback">Konfirmasi password harus sama dengan password.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-person-plus-fill"></i>
                        <span>Daftar Sekarang</span>
                    </button>
                </form>

                <div class="text-center mt-3 small">
                    <span class="text-muted">Sudah punya akun?</span>
                    <a href="<?= e(url('login.php')) ?>" class="fw-semibold text-decoration-none">Masuk di sini</a>
                </div>

                <div class="mt-4 pt-3 border-top text-center text-muted small">
                    <i class="bi bi-shield-lock me-1"></i>
                    Pendaftaran mandiri hanya tersedia untuk akun Siswa (Pelapor).
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(url('assets/js/script.js')) ?>"></script>
</body>
</html>
