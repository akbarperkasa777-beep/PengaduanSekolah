<?php
/**
 * Konfigurasi Database & Helper Dasar
 * Sistem Pengaduan Layanan Sekolah
 */

// Pastikan timezone sesuai wilayah Indonesia Barat
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi koneksi database MySQL (XAMPP default)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pengaduan_sekolah');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Menentukan BASE_URL secara otomatis agar berjalan baik di XAMPP (/pengaduan_sekolah) maupun server lokal lain
if (!defined('BASE_URL')) {
    define('BASE_URL', (static function (): string {
        $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
        $appRoot = realpath(__DIR__ . '/..');
        $detected = '';

        if ($docRoot && $appRoot) {
            $docRootNorm = str_replace('\\', '/', $docRoot);
            $appRootNorm = str_replace('\\', '/', $appRoot);
            if (strpos($appRootNorm, $docRootNorm) === 0) {
                $detected = substr($appRootNorm, strlen($docRootNorm));
            }
        }

        return rtrim($detected, '/');
    })());
}

// Membuat koneksi PDO dengan mode error exception & prepared statements asli
try {
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('
        <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 24px; border: 1px solid #fecaca; background: #fef2f2; color: #991b1b; border-radius: 8px;">
            <h3 style="margin-top: 0;">Koneksi Database Gagal</h3>
            <p>Pastikan layanan MySQL di XAMPP sudah aktif dan database <strong>pengaduan_sekolah</strong> sudah diimpor dari folder <code>database/pengaduan_sekolah.sql</code>.</p>
        </div>
    ');
}

/**
 * Menghasilkan URL relatif terhadap root aplikasi.
 */
function url(string $path = ''): string
{
    $cleanPath = ltrim($path, '/');
    if (BASE_URL === '') {
        return '/' . $cleanPath;
    }
    return BASE_URL . '/' . $cleanPath;
}

/**
 * Mengembalikan URL logo resmi SMK PGRI 2 Ponorogo jika file sudah tersedia di assets/images/.
 */
function school_logo_url(): ?string
{
    $candidates = [
        'assets/images/logo-smk-pgri-2-ponorogo.png',
        'assets/images/logo-smk-pgri-2-ponorogo.jpg',
        'assets/images/logo-smk-pgri-2-ponorogo.jpeg',
        'assets/images/logo-smk-pgri-2-ponorogo.webp',
    ];

    foreach ($candidates as $relativePath) {
        if (is_file(__DIR__ . '/../' . $relativePath)) {
            return url($relativePath);
        }
    }

    return null;
}

/**
 * Mengembalikan URL favicon aplikasi (logo sekolah jika tersedia, atau ikon SVG cadangan).
 */
function school_favicon_url(): string
{
    $logoUrl = school_logo_url();
    if ($logoUrl !== null) {
        return $logoUrl;
    }

    return 'data:image/svg+xml,' . rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="#1565c0"/><path d="M32 10 50 18v14c0 11.5-7.7 21.8-18 25-10.3-3.2-18-13.5-18-25V18l18-8z" fill="#fff"/></svg>'
    );
}

/**
 * Mengamankan output HTML untuk mencegah serangan XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Memformat tanggal MySQL menjadi format Indonesia yang mudah dibaca.
 */
function format_tanggal(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return e($datetime);
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    $tgl = date('d', $timestamp);
    $bln = $bulan[(int) date('n', $timestamp)] ?? date('M', $timestamp);
    $thn = date('Y', $timestamp);
    $jam = date('H:i', $timestamp);

    return "{$tgl} {$bln} {$thn}, {$jam} WIB";
}

/**
 * Mengembalikan kelas badge Bootstrap berdasarkan status pengaduan.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Baru'     => 'badge-status-baru',
        'Diproses' => 'badge-status-diproses',
        'Selesai'  => 'badge-status-selesai',
        default    => 'bg-secondary',
    };
}

/**
 * Mengembalikan ikon Bootstrap Icons berdasarkan status pengaduan.
 */
function status_icon(string $status): string
{
    return match ($status) {
        'Baru'     => 'bi-envelope-exclamation',
        'Diproses' => 'bi-arrow-repeat',
        'Selesai'  => 'bi-check-circle',
        default    => 'bi-info-circle',
    };
}

/**
 * Mengembalikan label role yang rapi untuk ditampilkan di UI.
 */
function role_label(string $role): string
{
    return match ($role) {
        'admin'   => 'Administrator',
        'petugas' => 'Petugas Layanan',
        'pelapor' => 'Pelapor (Siswa)',
        default   => ucfirst($role),
    };
}

/**
 * Mengembalikan kelas badge Bootstrap berdasarkan role pengguna.
 */
function role_badge_class(string $role): string
{
    return match ($role) {
        'admin'   => 'badge-role-admin',
        'petugas' => 'badge-role-petugas',
        'pelapor' => 'badge-role-pelapor',
        default   => 'bg-secondary',
    };
}
