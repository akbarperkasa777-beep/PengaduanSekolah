<?php
/**
 * Footer Aplikasi & Script CDN
 * Sistem Pengaduan Layanan Sekolah
 */
?>
        </main>

        <footer class="app-footer py-3 px-3 px-lg-4 small d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <div>&copy; 2026 Sistem Pengaduan Layanan Sekolah. All rights reserved.</div>
            <div><i class="bi bi-building me-1"></i>SMK PGRI 2 Ponorogo</div>
        </footer>
    </div>
</div>

<!-- Lightbox / Modal Bertingkat Pratinjau Foto Bukti -->
<div id="evidenceLightboxModal"
     class="evidence-lightbox d-none"
     role="dialog"
     aria-modal="true"
     aria-labelledby="lightboxTitle"
     tabindex="-1">
    <div class="evidence-lightbox-dialog shadow-lg">
        <div class="evidence-lightbox-header d-flex align-items-start justify-content-between gap-3">
            <div class="min-w-0">
                <div class="small fw-semibold text-primary-emphasis" id="lightboxNomor">-</div>
                <h6 class="fw-bold text-dark mb-0 text-truncate" id="lightboxTitle">Pratinjau Foto Bukti</h6>
                <div class="small text-muted" id="lightboxCaption">-</div>
            </div>
            <button type="button"
                    class="btn-close flex-shrink-0"
                    data-lightbox-close
                    aria-label="Tutup pratinjau foto"></button>
        </div>
        <div class="evidence-lightbox-body">
            <img id="lightboxImage" src="" alt="Pratinjau foto bukti pengaduan" class="evidence-lightbox-image">
        </div>
        <div class="evidence-lightbox-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <a id="lightboxFullLink"
               href="#"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-outline-primary btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>Buka Gambar Penuh
            </a>
            <button type="button"
                    class="btn btn-primary btn-sm fw-semibold"
                    data-lightbox-close>
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Detail Pengaduan
            </button>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= e(url('assets/js/script.js')) ?>"></script>
</body>
</html>
