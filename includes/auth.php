<?php
/**
 * Autentikasi, Manajemen Session, Role Guard, CSRF, & Flash Message
 * Sistem Pengaduan Layanan Sekolah
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) di session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus pesan notifikasi sementara dari session.
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Menghasilkan atau mengembalikan CSRF token aktif untuk melindungi form POST.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Menghasilkan elemen input hidden CSRF untuk disisipkan di dalam form.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Memverifikasi keabsahan CSRF token yang dikirim melalui form POST.
 */
function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Mengecek apakah pengguna saat ini sudah login.
 */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Mengembalikan data pengguna yang sedang login.
 */
function current_user(): array
{
    return [
        'id'       => (int) ($_SESSION['user_id'] ?? 0),
        'nama'     => (string) ($_SESSION['user_nama'] ?? ''),
        'username' => (string) ($_SESSION['user_username'] ?? ''),
        'role'     => (string) ($_SESSION['user_role'] ?? ''),
    ];
}

/**
 * Mengarahkan pengguna ke halaman dashboard sesuai role masing-masing.
 */
function redirect_by_role(string $role): void
{
    $target = match ($role) {
        'admin'   => url('admin/dashboard.php'),
        'petugas' => url('petugas/dashboard.php'),
        'pelapor' => url('pelapor/dashboard.php'),
        default   => url('login.php'),
    };

    header('Location: ' . $target);
    exit;
}

/**
 * Mewajibkan pengguna sudah login dan menyinkronkan data user terbaru dari database.
 */
function require_login(PDO $pdo): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        header('Location: ' . url('login.php'));
        exit;
    }

    // Sinkronkan data role & nama dari database agar perubahan role oleh Admin langsung berlaku
    $stmt = $pdo->prepare('SELECT id, nama, username, role FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION = [];
        session_destroy();
        session_start();
        set_flash('danger', 'Sesi tidak valid atau akun sudah tidak tersedia.');
        header('Location: ' . url('login.php'));
        exit;
    }

    $_SESSION['user_nama']     = $user['nama'];
    $_SESSION['user_username'] = $user['username'];
    $_SESSION['user_role']     = $user['role'];
}

/**
 * Membatasi akses halaman hanya untuk role tertentu.
 */
function require_role(PDO $pdo, string ...$allowedRoles): void
{
    require_login($pdo);

    $userRole = $_SESSION['user_role'] ?? '';
    if (!in_array($userRole, $allowedRoles, true)) {
        set_flash('danger', 'Akses ditolak! Anda tidak memiliki izin untuk membuka halaman tersebut.');
        redirect_by_role($userRole);
    }
}
