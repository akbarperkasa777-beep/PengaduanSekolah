<?php
/**
 * Riwayat Pengaduan Pelapor
 * Pelapor hanya dapat melihat dan mencari pengaduan miliknya sendiri.
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/attachments.php';

require_role($pdo, 'pelapor');

$user = current_user();
$userId = $user['id'];

// Ambil kategori untuk dropdown filter
$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();

// Ambil parameter pencarian dan filter
$search     = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['kategori'] ?? 0);
$status     = trim($_GET['status'] ?? '');
$validStatuses = ['Baru', 'Diproses', 'Selesai'];

// Bangun query dengan syarat WAJIB user_id = pengguna yang sedang login
$sql = '
    SELECT c.id, c.nomor_pengaduan, c.judul, c.isi, c.tanggal, c.status, cat.nama_kategori
    FROM complaints c
    INNER JOIN categories cat ON c.category_id = cat.id
    WHERE c.user_id = :user_id
';
$params = ['user_id' => $userId];

if ($search !== '') {
    $sql .= ' AND (c.nomor_pengaduan LIKE :q1 OR c.judul LIKE :q2 OR c.isi LIKE :q3)';
    $likeSearch = '%' . $search . '%';
    $params['q1'] = $likeSearch;
    $params['q2'] = $likeSearch;
    $params['q3'] = $likeSearch;
}

if ($categoryId > 0) {
    $sql .= ' AND c.category_id = :category_id';
    $params['category_id'] = $categoryId;
}

if (in_array($status, $validStatuses, true)) {
    $sql .= ' AND c.status = :status';
    $params['status'] = $status;
}

$sql .= ' ORDER BY c.tanggal DESC, c.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();
$attachmentsByComplaint = complaint_attachments_by_complaint(
    $pdo,
    array_column($complaints, 'id')
);

$pageTitle  = 'Riwayat Pengaduan Saya';
$activeMenu = 'riwayat_pengaduan';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter & Pencarian -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="" class="row g-2 g-md-3 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold">Cari Pengaduan</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text"
                           class="form-control"
                           id="q"
                           name="q"
                           value="<?= e($search) ?>"
                           placeholder="Nomor, judul, atau isi pengaduan...">
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <label for="kategori" class="form-label small fw-semibold">Kategori</label>
                <select class="form-select" id="kategori" name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= ($categoryId === (int) $cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-2">
                <label for="status" class="form-label small fw-semibold">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">Semua Status</option>
                    <?php foreach ($validStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= ($status === $st) ? 'selected' : '' ?>>
                            <?= e($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="<?= e(url('pelapor/riwayat_pengaduan.php')) ?>" class="btn btn-light border" title="Reset Filter">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Riwayat Pengaduan -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h2 class="h6 fw-bold mb-0">
                <i class="bi bi-list-ul text-primary me-2"></i>Daftar Pengaduan Saya
                <span class="badge bg-primary-subtle text-primary ms-1"><?= count($complaints) ?></span>
            </h2>
        </div>
        <a href="<?= e(url('pelapor/tambah_pengaduan.php')) ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>Buat Pengaduan
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($complaints)): ?>
            <div class="text-center py-5 px-3">
                <i class="bi bi-search fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted mb-2">Tidak ada data pengaduan yang sesuai.</p>
                <?php if ($search !== '' || $categoryId > 0 || $status !== ''): ?>
                    <a href="<?= e(url('pelapor/riwayat_pengaduan.php')) ?>" class="btn btn-sm btn-outline-primary">
                        Tampilkan Semua Pengaduan Saya
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nomor Pengaduan</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $index => $row): ?>
                            <tr>
                                <td class="text-muted small"><?= $index + 1 ?></td>
                                <td><span class="fw-semibold text-primary small"><?= e($row['nomor_pengaduan']) ?></span></td>
                                <td>
                                    <div class="fw-medium"><?= e($row['judul']) ?></div>
                                    <div class="text-muted small text-truncate" style="max-width: 280px;">
                                        <?= e($row['isi']) ?>
                                    </div>
                                </td>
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
                                            class="btn btn-sm btn-outline-primary btn-detail-pengaduan"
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
