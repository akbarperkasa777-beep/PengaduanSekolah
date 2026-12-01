<?php
/**
 * Halaman Buat Pengaduan Baru (Pelapor)
 * Membuat nomor pengaduan & tanggal otomatis, lalu menyimpan ke database.
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';

require_role($pdo, 'pelapor');

$user = current_user();

// Ambil daftar kategori untuk pilihan dropdown
$categories = $pdo->query('SELECT id, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();
$validCategoryIds = array_map(static fn($c) => (int) $c['id'], $categories);

$errors = [];
$maxPhotoCount = 3;
$maxPhotoSize = 2 * 1024 * 1024;
$uploadDirectory = __DIR__ . '/../uploads/bukti_pengaduan';
$formData = [
    'category_id' => '',
    'judul'       => '',
    'isi'         => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken   = $_POST['csrf_token'] ?? '';
    $categoryId  = (int) ($_POST['category_id'] ?? 0);
    $judul       = trim($_POST['judul'] ?? '');
    $isi         = trim($_POST['isi'] ?? '');

    $formData = [
        'category_id' => (string) $categoryId,
        'judul'       => $judul,
        'isi'         => $isi,
    ];

    // Validasi CSRF dan seluruh input form
    if (!verify_csrf($csrfToken)) {
        $errors[] = 'Token keamanan tidak valid. Silakan kirim ulang formulir.';
    }
    if (!in_array($categoryId, $validCategoryIds, true)) {
        $errors[] = 'Silakan pilih kategori pengaduan yang valid.';
    }
    if ($judul === '' || mb_strlen($judul) < 5 || mb_strlen($judul) > 150) {
        $errors[] = 'Judul pengaduan wajib diisi (minimal 5 karakter, maksimal 150 karakter).';
    }
    if ($isi === '' || mb_strlen($isi) < 10) {
        $errors[] = 'Isi pengaduan wajib diisi minimal 10 karakter agar petugas dapat menindaklanjuti.';
    }

    $validUploads = [];
    $uploadInput = $_FILES['foto_bukti'] ?? null;
    if (!is_array($uploadInput) || !isset($uploadInput['name'], $uploadInput['error'])) {
        $errors[] = 'Wajib mengunggah minimal satu foto bukti.';
    } else {
        $names = is_array($uploadInput['name']) ? $uploadInput['name'] : [$uploadInput['name']];
        $errorsByIndex = is_array($uploadInput['error']) ? $uploadInput['error'] : [$uploadInput['error']];
        $selectedIndexes = [];
        foreach ($names as $index => $name) {
            $uploadError = (int) ($errorsByIndex[$index] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError !== UPLOAD_ERR_NO_FILE || $name !== '') {
                $selectedIndexes[] = $index;
            }
        }

        if ($selectedIndexes === []) {
            $errors[] = 'Wajib mengunggah minimal satu foto bukti.';
        } elseif (count($selectedIndexes) > $maxPhotoCount) {
            $errors[] = 'Maksimal ' . $maxPhotoCount . ' foto bukti untuk satu pengaduan.';
        } else {
            $mimeByExtension = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'webp' => 'image/webp',
            ];
            $finfo = new finfo(FILEINFO_MIME_TYPE);

            foreach ($selectedIndexes as $index) {
                $uploadError = (int) ($errorsByIndex[$index] ?? UPLOAD_ERR_NO_FILE);
                if ($uploadError !== UPLOAD_ERR_OK) {
                    $errors[] = match ($uploadError) {
                        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto melebihi batas yang diizinkan.',
                        UPLOAD_ERR_PARTIAL => 'Unggahan foto tidak selesai. Silakan pilih ulang foto.',
                        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan foto. Hubungi administrator.',
                        default => 'Terjadi kesalahan saat menerima foto. Silakan pilih ulang.',
                    };
                    continue;
                }

                $originalName = (string) $names[$index];
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                $temporaryPath = (string) ($uploadInput['tmp_name'][$index] ?? '');
                $reportedSize = (int) ($uploadInput['size'][$index] ?? 0);
                $actualSize = $temporaryPath !== '' && is_file($temporaryPath) ? filesize($temporaryPath) : false;

                if (!isset($mimeByExtension[$extension])) {
                    $errors[] = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
                    continue;
                }
                if (!is_uploaded_file($temporaryPath) || $actualSize === false || $actualSize < 1) {
                    $errors[] = 'File foto tidak valid. Silakan pilih foto asli dari perangkat Anda.';
                    continue;
                }
                if ($actualSize > $maxPhotoSize || $reportedSize > $maxPhotoSize) {
                    $errors[] = 'Ukuran setiap foto maksimal 2 MB.';
                    continue;
                }

                $detectedMime = $finfo->file($temporaryPath);
                $imageInfo = @getimagesize($temporaryPath);
                if (
                    $detectedMime !== $mimeByExtension[$extension]
                    || $imageInfo === false
                    || ($imageInfo['mime'] ?? '') !== $detectedMime
                ) {
                    $errors[] = 'Isi foto tidak sesuai dengan format file yang diunggah.';
                    continue;
                }

                $validUploads[] = [
                    'tmp_name' => $temporaryPath,
                    'extension' => $extension,
                ];
            }
        }
    }

    if (count($validUploads) !== count($selectedIndexes ?? [])) {
        if (empty($errors)) {
            $errors[] = 'Pastikan semua foto bukti valid sebelum mengirim pengaduan.';
        }
    }

    if (empty($errors)) {
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
            $errors[] = 'Folder penyimpanan foto tidak dapat disiapkan. Hubungi administrator.';
        } elseif (!is_writable($uploadDirectory)) {
            $errors[] = 'Folder penyimpanan foto tidak dapat ditulis. Hubungi administrator.';
        }
    }

    if (empty($errors)) {
        $savedFiles = [];
        try {
            $pdo->beginTransaction();

            // Buat nomor pengaduan otomatis format: ADU-YYYYMMDD-XXXX
            $todayPrefix = 'ADU-' . date('Ymd') . '-';
            $stmtLast = $pdo->prepare('
                SELECT nomor_pengaduan
                FROM complaints
                WHERE nomor_pengaduan LIKE :prefix
                ORDER BY nomor_pengaduan DESC
                LIMIT 1
                FOR UPDATE
            ');
            $stmtLast->execute(['prefix' => $todayPrefix . '%']);
            $lastRow = $stmtLast->fetch();

            $nextSeq = 1;
            if ($lastRow) {
                $lastNumber = (int) substr($lastRow['nomor_pengaduan'], -4);
                $nextSeq = $lastNumber + 1;
            }
            $nomorPengaduan = $todayPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $tanggalSekarang = date('Y-m-d H:i:s');

            // Simpan pengaduan baru dengan status awal 'Baru'
            $stmtInsert = $pdo->prepare('
                INSERT INTO complaints (nomor_pengaduan, user_id, category_id, judul, isi, tanggal, status)
                VALUES (:nomor, :user_id, :category_id, :judul, :isi, :tanggal, :status)
            ');
            $stmtInsert->execute([
                'nomor'       => $nomorPengaduan,
                'user_id'     => $user['id'],
                'category_id' => $categoryId,
                'judul'       => $judul,
                'isi'         => $isi,
                'tanggal'     => $tanggalSekarang,
                'status'      => 'Baru',
            ]);

            $complaintId = (int) $pdo->lastInsertId();
            $stmtAttachment = $pdo->prepare(
                'INSERT INTO complaint_attachments (complaint_id, nama_file) VALUES (:complaint_id, :nama_file)'
            );
            foreach ($validUploads as $upload) {
                $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
                $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
                if (file_exists($destination) || !move_uploaded_file($upload['tmp_name'], $destination)) {
                    throw new RuntimeException('Gagal memindahkan foto bukti ke folder penyimpanan.');
                }

                $savedFiles[] = $destination;
                $stmtAttachment->execute([
                    'complaint_id' => $complaintId,
                    'nama_file' => $filename,
                ]);
            }

            $pdo->commit();

            set_flash(
                'success',
                'Pengaduan berhasil dikirim! Nomor pengaduan Anda: ' . $nomorPengaduan . '.'
            );
            header('Location: ' . url('pelapor/riwayat_pengaduan.php'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($savedFiles as $savedFile) {
                if (is_file($savedFile) && !unlink($savedFile)) {
                    error_log('Gagal menghapus file bukti setelah transaksi gagal: ' . $savedFile);
                }
            }
            error_log('Gagal menyimpan pengaduan beserta foto bukti: ' . $e->getMessage());
            $errors[] = 'Pengaduan atau foto bukti gagal disimpan. Silakan coba kembali.';
        }
    }
}

$pageTitle  = 'Buat Pengaduan Baru';
$activeMenu = 'tambah_pengaduan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="h6 fw-bold mb-0">
                        <i class="bi bi-pencil-square text-primary me-2"></i>Formulir Pengaduan Layanan Sekolah
                    </h2>
                    <small class="text-muted">Lengkapi informasi pengaduan Anda secara jelas dan sopan.</small>
                </div>
                <a href="<?= e(url('pelapor/riwayat_pengaduan.php')) ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger border-0 shadow-sm" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa kembali input Anda:
                        </div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Info Otomatis -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="text-muted small">Nomor Pengaduan</div>
                            <div class="fw-semibold text-primary">
                                <i class="bi bi-magic me-1"></i>Dibuat otomatis saat dikirim (ADU-<?= date('Ymd') ?>-XXXX)
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="text-muted small">Tanggal Pengaduan</div>
                            <div class="fw-semibold text-dark">
                                <i class="bi bi-calendar-check me-1"></i><?= e(format_tanggal(date('Y-m-d H:i:s'))) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <form method="POST" action="" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="category_id" class="form-label fw-semibold">
                            Kategori Pengaduan <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">-- Pilih Kategori Pengaduan --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"
                                    <?= ((string) $cat['id'] === $formData['category_id']) ? 'selected' : '' ?>>
                                    <?= e($cat['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Silakan pilih kategori pengaduan.</div>
                    </div>

                    <div class="mb-3">
                        <label for="judul" class="form-label fw-semibold">
                            Judul Pengaduan <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="judul"
                               name="judul"
                               value="<?= e($formData['judul']) ?>"
                               placeholder="Contoh: AC Ruang Kelas XI RPL 2 Tidak Dingin"
                               minlength="5"
                               maxlength="150"
                               required>
                        <div class="form-text">Ringkasan singkat masalah (5 - 150 karakter).</div>
                        <div class="invalid-feedback">Judul pengaduan minimal 5 karakter dan maksimal 150 karakter.</div>
                    </div>

                    <div class="mb-4">
                        <label for="isi" class="form-label fw-semibold">
                            Isi / Detail Pengaduan <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control"
                                  id="isi"
                                  name="isi"
                                  rows="5"
                                  minlength="10"
                                  placeholder="Jelaskan lokasi, kronologi kejadian, dan kendala yang dialami secara rinci..."
                                  required><?= e($formData['isi']) ?></textarea>
                        <div class="form-text">Minimal 10 karakter agar petugas mudah menindaklanjuti.</div>
                        <div class="invalid-feedback">Isi pengaduan wajib diisi minimal 10 karakter.</div>
                    </div>

                    <div class="mb-4">
                        <label for="foto_bukti" class="form-label fw-semibold">
                            Upload Foto Bukti <span class="text-danger">*</span>
                        </label>
                        <div class="evidence-dropzone p-3 p-md-4 text-center">
                            <i class="bi bi-camera-fill text-primary fs-2"></i>
                            <p class="fw-semibold mb-1">Pilih foto bukti pengaduan</p>
                            <p class="form-text mb-3">JPG, JPEG, PNG, atau WEBP · Maksimal 2 MB per foto ·</p>
                            <input type="file"
                                   class="form-control"
                                   id="foto_bukti"
                                   name="foto_bukti[]"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   multiple
                                   required
                                   aria-describedby="fotoBuktiHelp">
                            <div class="invalid-feedback text-start">Pilih minimal satu foto bukti sebelum mengirim.</div>
                        </div>
                        <div id="fotoBuktiHelp" class="form-text">Foto dapat diganti dengan memilih ulang, atau dihapus dari preview sebelum dikirim.</div>
                        <div id="fotoBuktiFeedback" class="small text-danger mt-2" role="status" aria-live="polite"></div>
                        <div id="fotoBuktiPreview" class="evidence-preview-grid mt-3" aria-live="polite"></div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                        <button type="reset" class="btn btn-light border">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Form
                        </button>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-send-fill me-1"></i>Kirim Pengaduan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
