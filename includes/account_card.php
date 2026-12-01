<section class="card account-card shadow-sm h-100">
    <div class="card-header px-3 py-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-vcard me-2"></i>Informasi Akun</h2>
    </div>
    <div class="card-body p-3">
        <div class="d-flex align-items-center gap-3">
            <div class="account-avatar"><?= e(strtoupper(substr($accountProfile['nama'], 0, 1))) ?></div>
            <div class="min-w-0">
                <div class="fw-bold text-truncate"><?= e($accountProfile['nama']) ?></div>
                <div class="small text-muted">ID: <?= e($accountProfile['username']) ?></div>
                <span class="badge rounded-pill <?= e(role_badge_class($accountProfile['role'])) ?> mt-1"><?= e(role_label($accountProfile['role'])) ?></span>
            </div>
        </div>
        <div class="account-meta small">
            <div class="d-flex gap-2 mb-2">
                <i class="bi bi-calendar-check text-primary"></i>
                <span><span class="text-muted">Bergabung sejak</span><br><strong><?= e(format_tanggal($accountProfile['created_at'])) ?></strong></span>
            </div>
            <div class="d-flex gap-2">
                <i class="bi bi-patch-check-fill text-success"></i>
                <span><span class="text-muted">Status akun</span><br><strong class="text-success">Aktif</strong></span>
            </div>
        </div>
    </div>
</section>
