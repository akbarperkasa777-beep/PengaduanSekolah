<?php
/**
 * Dashboard Pelapor (Siswa)
 * Hanya menampilkan statistik dan pengaduan milik pengguna yang sedang login.
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/attachments.php';

require_role($pdo, 'pelapor');

$user = current_user();
$userId = $user['id'];
$accountStmt = $pdo->prepare('SELECT nama, username, role, created_at FROM users WHERE id = :id LIMIT 1');
$accountStmt->execute(['id' => $userId]);
$accountProfile = $accountStmt->fetch();

// Hitung statistik pengaduan khusus milik Pelapor yang sedang login
$stmtStats = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Baru' THEN 1 ELSE 0 END) AS baru,
        SUM(CASE WHEN status = 'Diproses' THEN 1 ELSE 0 END) AS diproses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM complaints
    WHERE user_id = :user_id
");
$stmtStats->execute(['user_id' => $userId]);
$stats = $stmtStats->fetch() ?: ['total' => 0, 'baru' => 0, 'diproses' => 0, 'selesai' => 0];

// Ambil 5 pengaduan terbaru milik Pelapor yang sedang login
$stmtRecent = $pdo->prepare("
    SELECT c.id, c.nomor_pengaduan, c.judul, c.isi, c.tanggal, c.status, cat.nama_kategori
    FROM complaints c
    INNER JOIN categories cat ON c.category_id = cat.id
    WHERE c.user_id = :user_id
    ORDER BY c.tanggal DESC, c.id DESC
    LIMIT 5
");
$stmtRecent->execute(['user_id' => $userId]);
$recentComplaints = $stmtRecent->fetchAll();
$attachmentsByComplaint = complaint_attachments_by_complaint(
    $pdo,
    array_column($recentComplaints, 'id')
);

$pageTitle  = 'Dashboard Pelapor';
$activeMenu = 'dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Banner Sambutan -->
<div class="card border-0 shadow-sm welcome-banner mb-4">
    <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Halo, <?= e($user['nama']) ?>!</h2>
            <p class="mb-0 text-white-50 small">
                Sampaikan pengaduan layanan sekolah Anda dan pantau perkembangan penanganannya di sini.
            </p>
        </div>
        <a href="<?= e(url('pelapor/tambah_pengaduan.php')) ?>" class="btn btn-light text-primary fw-semibold px-4">
            <i class="bi bi-plus-circle me-1"></i> Buat Pengaduan Baru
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
                    <a class="small text-decoration-none" href="<?= e(url('pelapor/riwayat_pengaduan.php')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card stat-card border-0 shadow-sm h-100">
            <div class="card-body p-3 p-lg-4 d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium mb-1">Status Baru</div>
                    <div class="h3 fw-bold mb-0 text-primary"><?= (int) ($stats['baru'] ?? 0) ?></div>
                    <a class="small text-decoration-none" href="<?= e(url('pelapor/riwayat_pengaduan.php?status=Baru')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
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
                    <a class="small text-decoration-none" href="<?= e(url('pelapor/riwayat_pengaduan.php?status=Diproses')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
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
                    <div class="text-muted small fw-medium mb-1">Selesai</div>
                    <div class="h3 fw-bold mb-0 text-success"><?= (int) ($stats['selesai'] ?? 0) ?></div>
                    <a class="small text-decoration-none" href="<?= e(url('pelapor/riwayat_pengaduan.php?status=Selesai')) ?>">Lihat Detail <i class="bi bi-arrow-right"></i></a>
                </div>
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Pengaduan Terbaru Milik Sendiri -->
<div class="row g-4">
<div class="col-lg-9">
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h3 class="h6 fw-bold mb-0">
            <i class="bi bi-clock-history text-primary me-2"></i>Pengaduan Terbaru Saya
        </h3>
        <a href="<?= e(url('pelapor/riwayat_pengaduan.php')) ?>" class="btn btn-sm btn-outline-primary">
            Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentComplaints)): ?>
            <div class="text-center py-5 px-3">
                <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted mb-3">Anda belum pernah mengirim pengaduan.</p>
                <a href="<?= e(url('pelapor/tambah_pengaduan.php')) ?>" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> Kirim Pengaduan Pertama
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nomor</th>
                            <th>Judul Pengaduan</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentComplaints as $row): ?>
                            <tr>
                                <td><span class="fw-semibold text-primary small"><?= e($row['nomor_pengaduan']) ?></span></td>
                                <td class="fw-medium"><?= e($row['judul']) ?></td>
                                <td><span class="badge bg-light text-dark border fw-normal"><?= e($row['nama_kategori']) ?></span></td>
                                <td class="text-muted small"><?= e(format_tanggal($row['tanggal'])) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= e(status_badge_class($row['status'])) ?>">
                                        <i class="bi <?= e(status_icon($row['status'])) ?> me-1"></i>
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary btn-detail-pengaduan"
                                            data-bs-toggle="modal"
                                            data-bs-target="#detailPengaduanModal"
                                            data-nomor="<?= e($row['nomor_pengaduan']) ?>"
                                            data-judul="<?= e($row['judul']) ?>"
                                            data-kategori="<?= e($row['nama_kategori']) ?>"
                                            data-tanggal="<?= e(format_tanggal($row['tanggal'])) ?>"
                                            data-status="<?= e($row['status']) ?>"
                                            data-isi="<?= e($row['isi']) ?>"
                                            data-attachments="<?= e(implode(',', array_column($attachmentsByComplaint[(int) $row['id']] ?? [], 'id'))) ?>">
                                        <i class="bi bi-eye me-1"></i>Detail
                                    </button>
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

<!-- Modal Detail Pengaduan -->
<div class="modal fade" id="detailPengaduanModal" tabindex="-1" aria-labelledby="detailPengaduanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="detailPengaduanLabel">
                    <i class="bi bi-file-text me-2"></i>Detail Pengaduan
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="text-muted small">Nomor Pengaduan</div>
                        <div class="fw-bold text-primary" id="modalNomor">-</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Status Saat Ini</div>
                        <div id="modalStatus">-</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Kategori</div>
                        <div class="fw-medium" id="modalKategori">-</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small">Tanggal Pengaduan</div>
                        <div class="fw-medium" id="modalTanggal">-</div>
                    </div>
                </div>
                <hr>
                <div class="mb-2">
                    <div class="text-muted small mb-1">Judul Pengaduan</div>
                    <h6 class="fw-bold mb-0" id="modalJudul">-</h6>
                </div>
                <div class="mt-3">
                    <div class="text-muted small mb-1">Isi Pengaduan</div>
                    <div class="p-3 bg-light rounded-3 border" id="modalIsi" style="white-space: pre-line;">-</div>
                </div>
                <div class="mt-4">
                    <div class="text-muted small fw-semibold mb-2">Bukti Foto Pengaduan</div>
                    <div id="modalBuktiGallery" class="evidence-gallery" data-view-url="<?= e(url('view_attachment.php')) ?>"></div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
