<?php
/**
 * Halaman Kelola Akun Pengguna (Administrator)
 * Admin dapat melihat daftar pengguna, mencari/memfilter berdasarkan role,
 * menambahkan akun baru, serta mengubah data dan role pengguna (Admin, Petugas, Pelapor).
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

require_role($pdo, 'admin');

$currentUser = current_user();
$validRoles  = ['admin', 'petugas', 'pelapor'];
$errors      = [];

// Proses Tambah / Edit Pengguna
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $action    = $_POST['action'] ?? '';

    if (!verify_csrf($csrfToken)) {
        $errors[] = 'Token keamanan tidak valid. Silakan coba lagi.';
    } elseif ($action === 'add_user') {
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $role     = trim($_POST['role'] ?? '');

        if ($nama === '' || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap wajib diisi (2 - 100 karakter).';
        }
        if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username harus 3 - 50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).';
        }
        if (mb_strlen($password) < 6) {
            $errors[] = 'Password untuk akun baru minimal 6 karakter.';
        }
        if (!in_array($role, $validRoles, true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }

        if (empty($errors)) {
            // Cek keunikan username
            $stmtDup = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
            $stmtDup->execute(['username' => $username]);
            if ($stmtDup->fetch()) {
                $errors[] = 'Username "' . $username . '" sudah digunakan. Pilih username lain.';
            } else {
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

                set_flash('success', 'Akun pengguna "' . $nama . '" (' . role_label($role) . ') berhasil ditambahkan.');
                header('Location: ' . url('admin/kelola_user.php'));
                exit;
            }
        }
    } elseif ($action === 'edit_user') {
        $userId   = (int) ($_POST['user_id'] ?? 0);
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $role     = trim($_POST['role'] ?? '');

        if ($userId <= 0) {
            $errors[] = 'ID pengguna tidak valid.';
        }
        if ($nama === '' || mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap wajib diisi (2 - 100 karakter).';
        }
        if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username harus 3 - 50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).';
        }
        if ($password !== '' && mb_strlen($password) < 6) {
            $errors[] = 'Jika ingin mengganti password, minimal 6 karakter.';
        }
        if (!in_array($role, $validRoles, true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }
        if ($userId === $currentUser['id'] && $role !== 'admin') {
            $errors[] = 'Anda tidak dapat menurunkan role akun Administrator yang sedang Anda gunakan sendiri.';
        }

        if (empty($errors)) {
            $stmtExist = $pdo->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
            $stmtExist->execute(['id' => $userId]);
            if (!$stmtExist->fetch()) {
                $errors[] = 'Akun pengguna tidak ditemukan.';
            } else {
                // Pastikan username baru tidak dipakai oleh pengguna lain
                $stmtDup = $pdo->prepare('SELECT id FROM users WHERE username = :username AND id != :id LIMIT 1');
                $stmtDup->execute([
                    'username' => $username,
                    'id'       => $userId,
                ]);
                if ($stmtDup->fetch()) {
                    $errors[] = 'Username "' . $username . '" sudah digunakan oleh akun lain.';
                } else {
                    if ($password !== '') {
                        $stmtUpdate = $pdo->prepare('
                            UPDATE users
                            SET nama = :nama, username = :username, password = :password, role = :role
                            WHERE id = :id
                        ');
                        $stmtUpdate->execute([
                            'nama'     => $nama,
                            'username' => $username,
                            'password' => password_hash($password, PASSWORD_DEFAULT),
                            'role'     => $role,
                            'id'       => $userId,
                        ]);
                    } else {
                        $stmtUpdate = $pdo->prepare('
                            UPDATE users
                            SET nama = :nama, username = :username, role = :role
                            WHERE id = :id
                        ');
                        $stmtUpdate->execute([
                            'nama'     => $nama,
                            'username' => $username,
                            'role'     => $role,
                            'id'       => $userId,
                        ]);
                    }

                    set_flash('success', 'Data pengguna "' . $nama . '" berhasil diperbarui.');
                    header('Location: ' . url('admin/kelola_user.php'));
                    exit;
                }
            }
        }
    }
}

// Pencarian & Filter Daftar Pengguna
$search     = trim($_GET['q'] ?? '');
$roleFilter = trim($_GET['role'] ?? '');

$sql = '
    SELECT u.id, u.nama, u.username, u.role, u.created_at,
           COUNT(c.id) AS jumlah_pengaduan
    FROM users u
    LEFT JOIN complaints c ON u.id = c.user_id
    WHERE 1=1
';
$params = [];

if ($search !== '') {
    $sql .= ' AND (u.nama LIKE :q1 OR u.username LIKE :q2)';
    $likeSearch = '%' . $search . '%';
    $params['q1'] = $likeSearch;
    $params['q2'] = $likeSearch;
}

if (in_array($roleFilter, $validRoles, true)) {
    $sql .= ' AND u.role = :role';
    $params['role'] = $roleFilter;
}

$sql .= ' GROUP BY u.id, u.nama, u.username, u.role, u.created_at ORDER BY u.id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle  = 'Kelola Pengguna';
$activeMenu = 'kelola_user';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Gagal menyimpan data pengguna:
        </div>
        <ul class="mb-0 ps-3 small">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Filter & Tombol Tambah -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-lg-4">
        <div class="row g-3 align-items-end justify-content-between">
            <div class="col-lg-8">
                <form method="GET" action="" class="row g-2 align-items-end">
                    <div class="col-sm-6">
                        <label for="q" class="form-label small fw-semibold">Cari Pengguna</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text"
                                   class="form-control"
                                   id="q"
                                   name="q"
                                   value="<?= e($search) ?>"
                                   placeholder="Nama atau username...">
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <label for="role" class="form-label small fw-semibold">Filter Role</label>
                        <select class="form-select" id="role" name="role">
                            <option value="">Semua Role</option>
                            <option value="admin" <?= ($roleFilter === 'admin') ? 'selected' : '' ?>>Admin</option>
                            <option value="petugas" <?= ($roleFilter === 'petugas') ? 'selected' : '' ?>>Petugas</option>
                            <option value="pelapor" <?= ($roleFilter === 'pelapor') ? 'selected' : '' ?>>Pelapor</option>
                        </select>
                    </div>
                    <div class="col-sm-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i>Filter
                        </button>
                        <a href="<?= e(url('admin/kelola_user.php')) ?>" class="btn btn-light border" title="Reset Filter">
                            <i class="bi bi-arrow-clockwise"></i>
                        </a>
                    </div>
                </form>
            </div>
            <div class="col-lg-auto text-lg-end">
                <button type="button"
                        class="btn btn-primary fw-semibold w-100"
                        data-bs-toggle="modal"
                        data-bs-target="#tambahUserModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Daftar Pengguna -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">
            <i class="bi bi-people-fill text-primary me-2"></i>Daftar Akun Pengguna
            <span class="badge bg-primary-subtle text-primary ms-1"><?= count($users) ?></span>
        </h2>
    </div>
    <div class="card-body p-0">
        <?php if (empty($users)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-person-x fs-1 d-block mb-2"></i>
                Tidak ada akun pengguna yang sesuai dengan filter.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Lengkap</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Pengaduan</th>
                            <th>Terdaftar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $index => $u): ?>
                            <tr>
                                <td class="text-muted small"><?= $index + 1 ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($u['nama']) ?></div>
                                    <?php if ((int) $u['id'] === $currentUser['id']): ?>
                                        <span class="badge bg-light text-primary border" style="font-size: 0.7rem;">Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><code>@<?= e($u['username']) ?></code></td>
                                <td>
                                    <span class="badge rounded-pill <?= e(role_badge_class($u['role'])) ?>">
                                        <?= e(role_label($u['role'])) ?>
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    <?= $u['role'] === 'pelapor' ? (int) $u['jumlah_pengaduan'] . ' laporan' : '-' ?>
                                </td>
                                <td class="small text-muted"><?= e(format_tanggal($u['created_at'])) ?></td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary btn-edit-user"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editUserModal"
                                            data-id="<?= (int) $u['id'] ?>"
                                            data-nama="<?= e($u['nama']) ?>"
                                            data-username="<?= e($u['username']) ?>"
                                            data-role="<?= e($u['role']) ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Ubah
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

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="tambahUserModal" tabindex="-1" aria-labelledby="tambahUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_user">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="tambahUserLabel">
                        <i class="bi bi-person-plus-fill me-2"></i>Tambah Akun Pengguna
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="addNama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addNama" name="nama" minlength="2" maxlength="100" required>
                        <div class="invalid-feedback">Nama lengkap wajib diisi (2 - 100 karakter).</div>
                    </div>

                    <div class="mb-3">
                        <label for="addUsername" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="addUsername" name="username"
                               pattern="[a-zA-Z0-9._-]{3,50}" minlength="3" maxlength="50" required>
                        <div class="form-text">Huruf, angka, titik, underscore, atau strip (3-50 karakter).</div>
                        <div class="invalid-feedback">Username wajib valid (3 - 50 karakter tanpa spasi).</div>
                    </div>

                    <div class="mb-3">
                        <label for="addPassword" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="addPassword" name="password" minlength="6" required>
                        <div class="form-text">Minimal 6 karakter.</div>
                        <div class="invalid-feedback">Password minimal 6 karakter.</div>
                    </div>

                    <div class="mb-0">
                        <label for="addRole" class="form-label fw-semibold">Role Pengguna <span class="text-danger">*</span></label>
                        <select class="form-select" id="addRole" name="role" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="pelapor">Pelapor (Siswa)</option>
                            <option value="petugas">Petugas Layanan</option>
                            <option value="admin">Administrator</option>
                        </select>
                        <div class="invalid-feedback">Silakan pilih role pengguna.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-save me-1"></i>Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="user_id" id="editUserId">

                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold" id="editUserLabel">
                        <i class="bi bi-pencil-square me-2"></i>Ubah Data &amp; Role Pengguna
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="editNama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editNama" name="nama" minlength="2" maxlength="100" required>
                        <div class="invalid-feedback">Nama lengkap wajib diisi (2 - 100 karakter).</div>
                    </div>

                    <div class="mb-3">
                        <label for="editUsername" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editUsername" name="username"
                               pattern="[a-zA-Z0-9._-]{3,50}" minlength="3" maxlength="50" required>
                        <div class="invalid-feedback">Username wajib valid (3 - 50 karakter tanpa spasi).</div>
                    </div>

                    <div class="mb-3">
                        <label for="editPassword" class="form-label fw-semibold">Password Baru <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="password" class="form-control" id="editPassword" name="password" minlength="6"
                               placeholder="Kosongkan jika tidak ingin mengubah password">
                        <div class="form-text">Jika diisi, minimal 6 karakter.</div>
                        <div class="invalid-feedback">Password baru minimal 6 karakter.</div>
                    </div>

                    <div class="mb-0">
                        <label for="editRole" class="form-label fw-semibold">Role Pengguna <span class="text-danger">*</span></label>
                        <select class="form-select" id="editRole" name="role" required>
                            <option value="pelapor">Pelapor (Siswa)</option>
                            <option value="petugas">Petugas Layanan</option>
                            <option value="admin">Administrator</option>
                        </select>
                        <div class="invalid-feedback">Silakan pilih role pengguna.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="bi bi-check-lg me-1"></i>Perbarui Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
