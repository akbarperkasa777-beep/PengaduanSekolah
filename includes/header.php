<?php
/**
 * Header HTML & Top Navbar Aplikasi
 * Sistem Pengaduan Layanan Sekolah
 */

$pageTitle = $pageTitle ?? 'Sistem Pengaduan Layanan Sekolah';
$authUser  = current_user();
$flash     = get_flash();
$notificationCount = 0;

if ($authUser['role'] === 'pelapor') {
    $notificationStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = :user_id AND status IN ('Baru', 'Diproses')");
    $notificationStmt->execute(['user_id' => $authUser['id']]);
    $notificationCount = (int) $notificationStmt->fetchColumn();
} elseif (in_array($authUser['role'], ['admin', 'petugas'], true)) {
    $notificationCount = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Baru'")->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Sistem Pengaduan Layanan Sekolah</title>
    <link rel="icon" href="<?= e(school_favicon_url()) ?>">
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-wrapper">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="main-wrapper d-flex flex-column min-vh-100">
        <!-- Top Navbar -->
        <header class="topbar navbar navbar-expand bg-white border-bottom sticky-top px-3 px-lg-4">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light border" type="button"
                        data-sidebar-toggle
                        aria-controls="mobileSidebar" aria-label="Buka atau tutup menu"
                        aria-expanded="false">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h6 mb-0 fw-bold text-dark"><?= e($pageTitle) ?></h1>
                    <small class="text-muted d-none d-sm-inline">SMK PGRI 2 Ponorogo</small>
                </div>
            </div>

            <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
                <?php
                $notificationUrl = match ($authUser['role']) {
                    'pelapor' => url('pelapor/riwayat_pengaduan.php'),
                    'petugas' => url('petugas/pengaduan.php?status=Baru'),
                    default => url('admin/dashboard.php#aktivitas-pengaduan'),
                };
                ?>
                <a class="topbar-notification" href="<?= e($notificationUrl) ?>" aria-label="<?= $notificationCount ?> notifikasi pengaduan">
                    <i class="bi bi-bell"></i>
                    <?php if ($notificationCount > 0): ?>
                        <span class="notification-count"><?= $notificationCount > 99 ? '99+' : $notificationCount ?></span>
                    <?php endif; ?>
                </a>

                <div class="dropdown">
                    <button class="btn user-menu d-flex align-items-center gap-2 px-2 py-1 dropdown-toggle"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar-circle">
                            <?= e(strtoupper(substr($authUser['nama'], 0, 1))) ?>
                        </span>
                        <span class="text-start d-none d-sm-inline">
                            <span class="fw-semibold small d-block"><?= e($authUser['nama']) ?></span>
                            <span class="text-muted" style="font-size:.72rem"><?= e(role_label($authUser['role'])) ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-semibold small"><?= e($authUser['nama']) ?></div>
                            <div class="text-muted" style="font-size: 0.78rem;">@<?= e($authUser['username']) ?></div>
                        </li>
                        <li>
                            <a class="dropdown-item text-danger d-flex align-items-center gap-2 py-2"
                               href="<?= e(url('logout.php')) ?>">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Logout</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Konten Utama -->
        <main class="content-area flex-grow-1 p-3 p-lg-4">
            <?php if ($flash): ?>
                <?php
                $flashType = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
                    ? $flash['type']
                    : 'info';
                $flashIcon = match ($flashType) {
                    'success' => 'bi-check-circle-fill',
                    'danger'  => 'bi-exclamation-triangle-fill',
                    'warning' => 'bi-exclamation-circle-fill',
                    default   => 'bi-info-circle-fill',
                };
                ?>
                <div class="alert alert-<?= e($flashType) ?> alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm border-0 auto-dismiss" role="alert">
                    <i class="bi <?= e($flashIcon) ?> fs-5"></i>
                    <div><?= e($flash['message']) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
