<?php
/**
 * Dashboard Petugas Layanan Sekolah
 * Menampilkan ringkasan seluruh pengaduan dan daftar pengaduan terbaru.
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

require_role($pdo, 'petugas');

$user = current_user();
$accountStmt = $pdo->prepare('SELECT nama, username, role, created_at FROM users WHERE id = :id LIMIT 1');
$accountStmt->execute(['id' => $user['id']]);
$accountProfile = $accountStmt->fetch();

// Hitung statistik seluruh pengaduan di sekolah
$stmtStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Baru' THEN 1 ELSE 0 END) AS baru,
        SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM complaints
");
$stats = $stmtStats->fetch() ?: ['total' => 0, 'baru' => 0, 'diproses' => 0, 'selesai' => 0];

// Ambil 6 pengaduan terbaru dari seluruh pelapor
$stmtRecent = $pdo->query("
    SELECT c.id, c.nomor_pengaduan, c.judul, c.isi, c.tanggal, c.status,
           u.nama AS nama_pelapor, u.username AS username_pelapor,
           cat.nama_kategori
    FROM complaints c
    INNER JOIN users u ON c.user_id = u.id
    INNER JOIN categories cat ON c.category_id = cat.id
    ORDER BY
        CASE c.status WHEN 'Baru' THEN 1 WHEN 'Diproses' THEN 2 ELSE 3 END,
        c.tanggal DESC,
        c.id DESC
    LIMIT 6
");
$recentComplaints = $stmtRecent->fetchAll();

$pageTitle  = 'Dashboard Petugas';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Banner Sambutan -->
<div class="card border-0 shadow-sm welcome-banner mb-4">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Selamat Bertugas, <?= e($user['nama']) ?>!</h2>
            <p class="mb-0 text-white-50 small">
                Tinjau pengaduan masuk dari siswa dan perbarui status penanganannya secara berkala.
            </p>
        </div>
        <a href="<?= e(url('petugas/pengaduan.php')) ?>" class="btn btn-light text-primary fw-semibold px-4">
            <i class="bi bi-inboxes me-1"></i> Kelola Pengaduan
        </a>
        <div class="welcome-illustration d-none d-md-flex" aria-hidden="true">
            <i class="bi bi-megaphone-fill"></i><i class="bi bi-buildings-fill"></i>
        </div>
    </div>
</div>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Total Pengaduan</div>
                    <div class="h3 fw-bold mb-0 text-dark"><?= (int) ($stats['total'] ?? 0) ?></div>
                    <a class="small text-decoration-none" href="<?= e(url('petugas/pengaduan.php')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-inboxes-fill"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Pengaduan Baru</div>
                    <div class="h3 fw-bold mb-0 text-primary"><?= (int) ($stats['baru'] ?? 0) ?></div>
                    <a class="small text-decoration-none" href="<?= e(url('petugas/pengaduan.php?status=Baru')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-info-subtle text-info">
                    <i class="bi bi-envelope-exclamation"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Sedang Diproses</div>
                    <div class="h3 fw-bold mb-0 text-warning"><?= (int) ($stats['diproses'] ?? 0) ?></div>
                    <a class="small text-decoration-none" href="<?= e(url('petugas/pengaduan.php?status=Diproses')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-arrow-repeat"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Selesai Ditangani</div>
                    <div class="h3 fw-bold mb-0 text-success"><?= (int) ($stats['selesai'] ?? 0) ?></div>
                    <a class="small text-decoration-none" href="<?= e(url('petugas/pengaduan.php?status=Selesai')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Prioritas Pengaduan -->
<div class="row g-4">
<div class="col-lg-9">
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0">
            <i class="bi bi-list-task text-primary me-2"></i>Antrean Pengaduan Terbaru
        </h3>
        <a href="<?= e(url('petugas/pengaduan.php')) ?>" class="btn btn-sm btn-outline-primary">
            Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentComplaints)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                Belum ada pengaduan yang masuk.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nomor</th>
                            <th>Judul Pengaduan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentComplaints as $row): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary small"><?= e($row['nomor_pengaduan']) ?></span></td>
                                <td>
                                    <div class="fw-medium"><?= e($row['judul']) ?></div>
                                    <span class="badge bg-light text-dark border fw-normal mt-1"><?= e($row['nama_kategori']) ?></span>
                                    <span class="d-block text-muted mt-1" style="font-size:.72rem;">Pelapor: <?= e($row['nama_pelapor']) ?></span>
                                </td>
                                <td class="text-muted small"><?= e(format_tanggal($row['tanggal'])) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= e(status_badge_class($row['status'])) ?>">
                                        <i class="bi <?= e(status_icon($row['status'])) ?> me-1"></i>
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="<?= e(url('petugas/pengaduan.php?q=' . urlencode($row['nomor_pengaduan']))) ?>"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil-square me-1"></i>Tindak Lanjuti
                                    </a>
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
