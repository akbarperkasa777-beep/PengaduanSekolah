<?php
/**
 * Sidebar Navigasi Berbasis Role (Desktop & Mobile Offcanvas)
 * Sistem Pengaduan Layanan Sekolah
 */

$authUser = current_user();
$userRole = $authUser['role'];
$activeMenu = $activeMenu ?? '';

// Daftar menu disesuaikan secara dinamis berdasarkan role pengguna
$menuItems = [];

if ($userRole === 'admin') {
    $menuItems = [
        [
            'key'   => 'dashboard',
            'label' => 'Dashboard',
            'icon'  => 'bi-speedometer2',
            'href'  => url('admin/dashboard.php'),
        ],
        [
            'key'   => 'kelola_user',
            'label' => 'Kelola Pengguna',
            'icon'  => 'bi-people-fill',
            'href'  => url('admin/kelola_user.php'),
        ],
    ];
} elseif ($userRole === 'petugas') {
    $menuItems = [
        [
            'key'   => 'dashboard',
            'label' => 'Dashboard',
            'icon'  => 'bi-speedometer2',
            'href'  => url('petugas/dashboard.php'),
        ],
        [
            'key'   => 'pengaduan',
            'label' => 'Data Pengaduan',
            'icon'  => 'bi-inboxes-fill',
            'href'  => url('petugas/pengaduan.php'),
        ],
    ];
} elseif ($userRole === 'pelapor') {
    $menuItems = [
        [
            'key'   => 'dashboard',
            'label' => 'Dashboard',
            'icon'  => 'bi-speedometer2',
            'href'  => url('pelapor/dashboard.php'),
        ],
        [
            'key'   => 'tambah_pengaduan',
            'label' => 'Tambah Pengaduan',
            'icon'  => 'bi-pencil-square',
            'href'  => url('pelapor/tambah_pengaduan.php'),
        ],
        [
            'key'   => 'riwayat_pengaduan',
            'label' => 'Riwayat Pengaduan',
            'icon'  => 'bi-clock-history',
            'href'  => url('pelapor/riwayat_pengaduan.php'),
        ],
    ];
}

/**
 * Helper lokal untuk merender isi sidebar agar konsisten di desktop dan mobile.
 */
$renderSidebarContent = static function () use ($menuItems, $activeMenu, $authUser): void {
    $schoolLogoUrl = school_logo_url();
    ?>
    <div class="sidebar-brand text-center px-3 py-4">
        <div class="brand-logo-wrap d-flex align-items-center justify-content-center mx-auto mb-2">
            <?php if ($schoolLogoUrl !== null): ?>
                <img src="<?= e($schoolLogoUrl) ?>"
                     alt="Logo SMK PGRI 2 Ponorogo"
                     class="brand-logo-img">
            <?php else: ?>
                <i class="bi bi-mortarboard-fill brand-logo-fallback"></i>
            <?php endif; ?>
        </div>
        <div class="brand-title fw-bold">Sistem Pengaduan<br>Layanan Sekolah</div>
        <div class="brand-subtitle mt-2">SMK PGRI 2 Ponorogo</div>
    </div>

    <div class="sidebar-section-label px-3 mt-3 mb-2">MENU <?= e(strtoupper(role_label($authUser['role']))) ?></div>
    <nav class="nav flex-column px-2 gap-1 flex-grow-1">
        <?php foreach ($menuItems as $item): ?>
            <?php $isActive = ($activeMenu === $item['key']); ?>
            <a class="nav-link sidebar-link d-flex align-items-center gap-2 <?= $isActive ? 'active' : '' ?>"
               href="<?= e($item['href']) ?>">
                <i class="bi <?= e($item['icon']) ?>"></i>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-school-art" aria-hidden="true">
        <i class="bi bi-buildings-fill"></i>
        <i class="bi bi-tree-fill"></i>
        <i class="bi bi-tree-fill"></i>
    </div>

    <div class="p-3 mt-auto border-top border-white border-opacity-10">
        <div class="sidebar-quote text-center small mb-3">“Bersama Mewujudkan Pelayanan Sekolah yang Lebih Baik”</div>
        <a href="<?= e(url('logout.php')) ?>"
           class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-box-arrow-right"></i>
            <span>Keluar / Logout</span>
        </a>
    </div>
    <?php
};
?>

<!-- Sidebar Desktop -->
<aside class="sidebar d-none d-lg-flex flex-column">
    <?php $renderSidebarContent(); ?>
</aside>

<!-- Sidebar Mobile (Offcanvas) -->
<div class="offcanvas offcanvas-start sidebar-offcanvas d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header border-bottom border-white border-opacity-10 py-2 justify-content-end">
        <h5 class="visually-hidden" id="mobileSidebarLabel">Menu Navigasi</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-0 d-flex flex-column">
        <?php $renderSidebarContent(); ?>
    </div>
</div>
