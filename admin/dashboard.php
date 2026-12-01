<?php
/**
 * Dashboard Administrator
 * Menampilkan statistik jumlah pengguna, pengaduan, serta ringkasan data terkini.
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

require_role($pdo, 'admin');

$user = current_user();
$accountStmt = $pdo->prepare('SELECT nama, username, role, created_at FROM users WHERE id = :id LIMIT 1');
$accountStmt->execute(['id' => $user['id']]);
$accountProfile = $accountStmt->fetch();

// Hitung statistik pengguna berdasarkan role
$stmtUserStats = $pdo->query("
    SELECT
        COUNT(*) AS total_user,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) AS total_admin,
        SUM(CASE WHEN role = 'petugas' THEN 1 ELSE 0 END) AS total_petugas,
        SUM(CASE WHEN role = 'pelapor' THEN 1 ELSE 0 END) AS total_pelapor
    FROM users
");
$userStats = $stmtUserStats->fetch() ?: ['total_user' => 0, 'total_admin' => 0, 'total_petugas' => 0, 'total_pelapor' => 0];

// Hitung statistik pengaduan berdasarkan status
$stmtCompStats = $pdo->query("
    SELECT
        COUNT(*) AS total_pengaduan,
        SUM(CASE WHEN status = 'Baru' THEN 1 ELSE 0 END) AS baru,
        SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM complaints
");
$compStats = $stmtCompStats->fetch() ?: ['total_pengaduan' => 0, 'baru' => 0, 'diproses' => 0, 'selesai' => 0];

// Ambil 5 pengguna terbaru
$recentUsers = $pdo->query('SELECT id, nama, username, role, created_at FROM users ORDER BY id DESC LIMIT 5')->fetchAll();

// Ambil 5 pengaduan terbaru untuk ringkasan monitoring Admin
$recentComplaints = $pdo->query("
    SELECT c.nomor_pengaduan, c.judul, c.tanggal, c.status, u.nama AS nama_pelapor, cat.nama_kategori
    FROM complaints c
    INNER JOIN users u ON c.user_id = u.id
    INNER JOIN categories cat ON c.category_id = cat.id
    ORDER BY c.tanggal DESC, c.id DESC
    LIMIT 5
")->fetchAll();

$pageTitle  = 'Dashboard Admin';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Banner Sambutan -->
<div class="card border-0 shadow-sm welcome-banner mb-4">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Panel Administrator — <?= e($user['nama']) ?></h2>
            <p class="mb-0 text-white-50 small">
                Pantau total pengguna, aktivitas pengaduan layanan sekolah, dan kelola hak akses akun sistem.
            </p>
        </div>
        <a href="<?= e(url('admin/kelola_user.php')) ?>" class="btn btn-light text-primary fw-semibold px-4">
            <i class="bi bi-people-fill me-1"></i> Kelola Akun Pengguna
        </a>
        <div class="welcome-illustration d-none d-md-flex" aria-hidden="true">
            <i class="bi bi-megaphone-fill"></i><i class="bi bi-buildings-fill"></i>
        </div>
    </div>
</div>

<!-- Kartu Statistik Utama -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Total Pengguna</div>
                    <div class="h3 fw-bold mb-0 text-dark"><?= (int) ($userStats['total_user'] ?? 0) ?></div>
                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                        Admin: <?= (int) $userStats['total_admin'] ?> | Petugas: <?= (int) $userStats['total_petugas'] ?> | Siswa: <?= (int) $userStats['total_pelapor'] ?>
                    </div>
                    <a class="small text-decoration-none" href="<?= e(url('admin/kelola_user.php')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-people-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Total Pengaduan</div>
                    <div class="h3 fw-bold mb-0 text-primary"><?= (int) ($compStats['total_pengaduan'] ?? 0) ?></div>
                    <div class="text-muted mt-1" style="font-size: 0.75rem;">Seluruh laporan masuk</div>
                    <a class="small text-decoration-none" href="#aktivitas-pengaduan">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-megaphone-fill"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Baru &amp; Diproses</div>
                    <div class="h3 fw-bold mb-0 text-warning"><?= (int) (($compStats['baru'] ?? 0) + ($compStats['diproses'] ?? 0)) ?></div>
                    <div class="text-muted mt-1" style="font-size: 0.75rem;">
                        Baru: <?= (int) $compStats['baru'] ?> | Diproses: <?= (int) $compStats['diproses'] ?>
                    </div>
                    <a class="small text-decoration-none" href="#aktivitas-pengaduan">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Pengaduan Selesai</div>
                    <div class="h3 fw-bold mb-0 text-success"><?= (int) ($compStats['selesai'] ?? 0) ?></div>
                    <div class="text-muted mt-1" style="font-size: 0.75rem;">Telah dituntaskan</div>
                    <a class="small text-decoration-none" href="#aktivitas-pengaduan">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan Dua Kolom -->
<div class="row g-4">
    <!-- Pengguna Terbaru -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h3 class="h6 fw-bold mb-0">
                    <i class="bi bi-person-badge text-primary me-2"></i>Akun Pengguna Terdaftar
                </h3>
                <a href="<?= e(url('admin/kelola_user.php')) ?>" class="btn btn-sm btn-outline-primary">
                    Kelola <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $u): ?>
                                <tr>
                                    <td class="fw-medium small"><?= e($u['nama']) ?></td>
                                    <td class="text-muted small">@<?= e($u['username']) ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?= e(role_badge_class($u['role'])) ?>">
                                            <?= e(role_label($u['role'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pengaduan Terbaru -->
    <div class="col-lg-5" id="aktivitas-pengaduan">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h3 class="h6 fw-bold mb-0">
                    <i class="bi bi-activity text-primary me-2"></i>Aktivitas Pengaduan Terbaru
                </h3>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentComplaints)): ?>
                    <div class="text-center py-5 text-muted small">Belum ada data pengaduan.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nomor</th>
                                    <th>Judul</th>
                                    <th>Pelapor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentComplaints as $c): ?>
                                    <tr>
                                        <td><span class="fw-semibold text-primary small"><?= e($c['nomor_pengaduan']) ?></span></td>
                                        <td>
                                            <div class="fw-medium small"><?= e($c['judul']) ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;"><?= e($c['nama_kategori']) ?></div>
                                        </td>
                                        <td class="small"><?= e($c['nama_pelapor']) ?></td>
                                        <td>
                                            <span class="badge rounded-pill <?= e(status_badge_class($c['status'])) ?>">
                                                <?= e($c['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <?php require __DIR__ . '/../includes/account_card.php'; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
