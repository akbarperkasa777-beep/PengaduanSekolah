<?php
/**
 * Halaman Kelola & Ubah Status Pengaduan (Petugas)
 * Petugas dapat melihat seluruh pengaduan, mencari/memfilter, membaca detail, dan mengubah status.
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/attachments.php';

require_role($pdo, 'petugas');

$validStatuses = ['Baru', 'Diproses', 'Selesai'];

// Proses perubahan status pengaduan oleh Petugas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken   = $_POST['csrf_token'] ?? '';
    $complaintId = (int) ($_POST['complaint_id'] ?? 0);
    $newStatus   = trim($_POST['status'] ?? '');

    // Pertahankan filter pencarian setelah redirect
    $redirectQuery = [];
    if (!empty($_POST['filter_q'])) {
        $redirectQuery['q'] = $_POST['filter_q'];
    }
    if (!empty($_POST['filter_kategori'])) {
        $redirectQuery['kategori'] = $_POST['filter_kategori'];
    }
    if (!empty($_POST['filter_status'])) {
        $redirectQuery['status'] = $_POST['filter_status'];
    }
    $redirectUrl = url('petugas/pengaduan.php') . (!empty($redirectQuery) ? '?' . http_build_query($redirectQuery) : '');

    if (!verify_csrf($csrfToken)) {
        set_flash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($complaintId <= 0 || !in_array($newStatus, $validStatuses, true)) {
        set_flash('danger', 'Data pengaduan atau status yang dipilih tidak valid.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    // Pastikan pengaduan benar-benar ada di database
    $stmtCheck = $pdo->prepare('SELECT id, nomor_pengaduan FROM complaints WHERE id = :id LIMIT 1');
    $stmtCheck->execute(['id' => $complaintId]);
    $complaint = $stmtCheck->fetch();

    if (!$complaint) {
        set_flash('danger', 'Data pengaduan tidak ditemukan.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    $stmtUpdate = $pdo->prepare('UPDATE complaints SET status = :status WHERE id = :id');
    $stmtUpdate->execute([
        'status' => $newStatus,
        'id'     => $complaintId,
    ]);

    set_flash(
        'success',
        'Status pengaduan ' . $complaint['nomor_pengaduan'] . ' berhasil diperbarui menjadi "' . $newStatus . '".'
    );
    header('Location: ' . $redirectUrl);
    exit;
}

// Ambil daftar kategori untuk filter
$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();

// Parameter pencarian & filter
$search     = trim($_GET['q'] ?? '');
$categoryId = (int) ($_GET['kategori'] ?? 0);
$status     = trim($_GET['status'] ?? '');

$sql = '
    SELECT c.id, c.nomor_pengaduan, c.judul, c.isi, c.tanggal, c.status,
           u.nama AS nama_pelapor, u.username AS username_pelapor,
           cat.nama_kategori
    FROM complaints c
    INNER JOIN users u ON c.user_id = u.id
    INNER JOIN categories cat ON c.category_id = cat.id
    WHERE 1=1
';
$params = [];

if ($search !== '') {
    $sql .= ' AND (c.nomor_pengaduan LIKE :q1 OR c.judul LIKE :q2 OR c.isi LIKE :q3 OR u.nama LIKE :q4)';
    $likeSearch = '%' . $search . '%';
    $params['q1'] = $likeSearch;
    $params['q2'] = $likeSearch;
    $params['q3'] = $likeSearch;
    $params['q4'] = $likeSearch;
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

$pageTitle  = 'Data Seluruh Pengaduan';
$activeMenu = 'pengaduan';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter & Pencarian -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-lg-4">
        <form method="GET" action="" class="row g-2 g-md-3 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold">Cari Pengaduan / Pelapor</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text"
                           class="form-control"
                           id="q"
                           name="q"
                           value="<?= e($search) ?>"
                           placeholder="Nomor, judul, isi, atau nama pelapor...">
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
                <a href="<?= e(url('petugas/pengaduan.php')) ?>" class="btn btn-light border" title="Reset Filter">
                    <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Tabel Seluruh Pengaduan -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-inboxes-fill text-primary me-2"></i>Seluruh Pengaduan Masuk
            <span class="badge bg-primary-subtle text-primary ms-1"><?= count($complaints) ?></span>
        </h2>
    </div>
    <div class="card-body p-0">
        <?php if (empty($complaints)): ?>
            <div class="text-center py-5 px-3">
                <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                <p class="text-muted mb-2">Tidak ada data pengaduan yang ditemukan.</p>
                <?php if ($search !== '' || $categoryId > 0 || $status !== ''): ?>
                    <a href="<?= e(url('petugas/pengaduan.php')) ?>" class="btn btn-sm btn-outline-primary">
                        Tampilkan Semua Pengaduan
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
                            <th>Pelapor</th>
                            <th>Judul &amp; Kategori</th>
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
                                    <div class="fw-medium small"><?= e($row['nama_pelapor']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">@<?= e($row['username_pelapor']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= e($row['judul']) ?></div>
                                    <span class="badge bg-light text-dark border fw-normal mt-1"><?= e($row['nama_kategori']) ?></span>
                                </td>
                                <td class="text-muted small"><?= e(format_tanggal($row['tanggal'])) ?></td>
                                <td>
                                    <span class="badge rounded-pill <?= e(status_badge_class($row['status'])) ?>">
                                        <i class="bi <?= e(status_icon($row['status'])) ?> me-1"></i>
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-primary btn-kelola-pengaduan"
                                            data-bs-toggle="modal"
                                            data-bs-target="#prosesPengaduanModal"
                                            data-id="<?= (int) $row['id'] ?>"
                                            data-nomor="<?= e($row['nomor_pengaduan']) ?>"
                                            data-pelapor="<?= e($row['nama_pelapor']) ?>"
                                            data-kategori="<?= e($row['nama_kategori']) ?>"
                                            data-tanggal="<?= e(format_tanggal($row['tanggal'])) ?>"
                                            data-judul="<?= e($row['judul']) ?>"
                                            data-isi="<?= e($row['isi']) ?>"
                                            data-status="<?= e($row['status']) ?>"
                                            data-attachments="<?= e(implode(',', array_column($attachmentsByComplaint[(int) $row['id']] ?? [], 'id'))) ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Detail &amp; Status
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

<!-- Modal Detail & Ubah Status Pengaduan -->
<div class="modal fade" id="prosesPengaduanModal" tabindex="-1" aria-labelledby="prosesPengaduanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="complaint_id" id="petugasModalId">
                <input type="hidden" name="filter_q" value="<?= e($search) ?>">
                <input type="hidden" name="filter_kategori" value="<?= $categoryId > 0 ? (int) $categoryId : '' ?>">
                <input type="hidden" name="filter_status" value="<?= e($status) ?>">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="prosesPengaduanLabel">
                        <i class="bi bi-clipboard-check me-2"></i>Detail &amp; Tindak Lanjut Pengaduan
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <div class="text-muted small">Nomor Pengaduan</div>
                            <div class="fw-bold text-primary" id="petugasModalNomor">-</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Nama Pelapor</div>
                            <div class="fw-medium" id="petugasModalPelapor">-</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Kategori</div>
                            <div class="fw-medium" id="petugasModalKategori">-</div>
                        </div>
                        <div class="col-sm-6">
                            <div class="text-muted small">Tanggal Pengaduan</div>
                            <div class="fw-medium" id="petugasModalTanggal">-</div>
                        </div>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <div class="text-muted small mb-1">Judul Pengaduan</div>
                        <h6 class="fw-bold mb-0" id="petugasModalJudul">-</h6>
                    </div>

                    <div class="mb-4">
                        <div class="text-muted small mb-1">Isi Pengaduan</div>
                        <div class="p-3 bg-light rounded-3 border" id="petugasModalIsi" style="white-space: pre-line;">-</div>
                    </div>

                    <div class="mb-4">
                        <div class="text-muted small fw-semibold mb-2">Bukti Foto Pengaduan</div>
                        <div id="petugasBuktiGallery" class="evidence-gallery" data-view-url="<?= e(url('view_attachment.php')) ?>"></div>
                    </div>

                    <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle">
                        <label for="petugasModalStatus" class="form-label fw-bold text-dark mb-2">
                            <i class="bi bi-arrow-repeat me-1 text-primary"></i>Ubah Status Pengaduan
                        </label>
                        <select class="form-select" id="petugasModalStatus" name="status" required>
                            <option value="Baru">Baru (Menunggu Penanganan)</option>
                            <option value="Diproses">Diproses (Sedang Ditindaklanjuti)</option>
                            <option value="Selesai">Selesai (Telah Diselesaikan)</option>
                        </select>
                        <div class="invalid-feedback">Silakan pilih status pengaduan.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check-lg me-1"></i>Simpan Perubahan Status
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
