<?php
/**
 * Halaman Login Multi-Role (Admin, Petugas, Pelapor)
 * Sistem Pengaduan Layanan Sekolah
 */

require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (is_logged_in()) {
    redirect_by_role($_SESSION['user_role']);
}

$errorMessage = '';
$inputUsername = '';

// Proses autentikasi saat form login dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUsername = trim($_POST['username'] ?? '');
    $password      = (string) ($_POST['password'] ?? '');
    $csrfToken     = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($csrfToken)) {
        $errorMessage = 'Sesi formulir tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } elseif ($inputUsername === '' || $password === '') {
        $errorMessage = 'Username dan password wajib diisi.';
    } else {
        // Ambil data pengguna berdasarkan username menggunakan prepared statement
        $stmt = $pdo->prepare('SELECT id, nama, username, password, role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $inputUsername]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerasi session ID setelah login berhasil untuk mencegah session fixation
            session_regenerate_id(true);

            $_SESSION['user_id']       = (int) $user['id'];
            $_SESSION['user_nama']     = $user['nama'];
            $_SESSION['user_username'] = $user['username'];
            $_SESSION['user_role']     = $user['role'];

            // Buat ulang token CSRF setelah regenerasi session
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            set_flash('success', 'Selamat datang kembali, ' . $user['nama'] . '!');
            redirect_by_role($user['role']);
        } else {
            $errorMessage = 'Username atau password salah. Silakan periksa kembali.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistem Pengaduan Layanan Sekolah</title>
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
            <!-- Panel Kiri: Informasi Aplikasi -->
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

                    <h3 class="h5 fw-semibold mb-3">Sampaikan Aspirasi &amp; Kendala Layanan Sekolah dengan Mudah</h3>
                    <p class="small text-white-50 mb-4">
                        Platform terpadu bagi siswa untuk melaporkan kendala fasilitas, kebersihan, maupun layanan sekolah secara cepat, transparan, dan terpantau.
                    </p>
                </div>

                <div class="login-school-note small">
                    <i class="bi bi-shield-check me-2"></i>Akses aman dengan akun resmi dan hak akses sesuai peran.
                </div>
            </div>

            <!-- Panel Kanan: Form Login -->
            <div class="col-lg-7 p-4 p-lg-5 d-flex flex-column justify-content-center">
                <div class="mb-4">
                    <h1 class="h4 fw-bold text-dark mb-1">Masuk ke Sistem</h1>
                    <p class="text-muted small mb-0">Gunakan username dan password yang terdaftar di sistem sekolah.</p>
                </div>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show small" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage !== ''): ?>
                    <div class="alert alert-danger d-flex align-items-center gap-2 small" role="alert">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <div><?= e($errorMessage) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="username" class="form-label fw-medium small">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-person"></i>
                            </span>
                            <input type="text"
                                   class="form-control"
                                   id="username"
                                   name="username"
                                   value="<?= e($inputUsername) ?>"
                                   placeholder="Masukkan username"
                                   autocomplete="username"
                                   required
                                   autofocus>
                            <div class="invalid-feedback">Username wajib diisi.</div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-medium small">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   placeholder="Masukkan password"
                                   autocomplete="current-password"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                            <div class="invalid-feedback">Password wajib diisi.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk Sekarang</span>
                    </button>
                </form>

                <div class="text-center mt-3 small">
                    <span class="text-muted">Belum punya akun siswa ?</span>
                    <a href="<?= e(url('register.php')) ?>" class="fw-semibold text-decoration-none">Daftar sekarang</a>
                </div>

                <div class="demo-login-panel mt-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="demo-login-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                        <div>
                            <h2 class="h6 fw-bold mb-0">Login Cepat Akun Demo</h2>
                            <small class="text-muted">Pilih peran untuk mengisi dan masuk otomatis.</small>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-4">
                            <button type="button" class="demo-account-button w-100" data-demo-login data-username="siswa" data-password="siswa123">
                                <span class="d-block fw-semibold">Demo Pelapor</span>
                                <small>siswa / siswa123</small>
                            </button>
                        </div>
                        <div class="col-12 col-sm-4">
                            <button type="button" class="demo-account-button w-100" data-demo-login data-username="petugas" data-password="petugas123">
                                <span class="d-block fw-semibold">Demo Petugas</span>
                                <small>petugas / petugas123</small>
                            </button>
                        </div>
                        <div class="col-12 col-sm-4">
                            <button type="button" class="demo-account-button w-100" data-demo-login data-username="admin" data-password="admin123">
                                <span class="d-block fw-semibold">Demo Admin</span>
                                <small>admin / admin123</small>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top text-center text-muted small">
                    <i class="bi bi-shield-lock me-1"></i>
                    Akses otomatis diarahkan sesuai hak akses (Admin, Petugas, Pelapor).
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(url('assets/js/script.js')) ?>"></script>
</body>
</html>
