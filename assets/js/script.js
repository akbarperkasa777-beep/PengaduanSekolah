/**
 * Script Interaksi UI & Validasi Form
 * Sistem Pengaduan Layanan Sekolah
 */

document.addEventListener('DOMContentLoaded', () => {
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const mobileSidebar = document.getElementById('mobileSidebar');
    const appWrapper = document.querySelector('.app-wrapper');
    if (sidebarToggle && mobileSidebar && appWrapper) {
        sidebarToggle.addEventListener('click', () => {
            if (window.matchMedia('(min-width: 992px)').matches) {
                appWrapper.classList.toggle('sidebar-collapsed');
                sidebarToggle.setAttribute('aria-expanded', String(!appWrapper.classList.contains('sidebar-collapsed')));
            } else if (window.bootstrap && bootstrap.Offcanvas) {
                bootstrap.Offcanvas.getOrCreateInstance(mobileSidebar).show();
                sidebarToggle.setAttribute('aria-expanded', 'true');
            }
        });
        mobileSidebar.addEventListener('hidden.bs.offcanvas', () => sidebarToggle.setAttribute('aria-expanded', 'false'));
    }

    // 1. Aktifkan validasi Bootstrap 5 pada seluruh form dengan class .needs-validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    const evidenceInput = document.getElementById('foto_bukti');
    const evidencePreview = document.getElementById('fotoBuktiPreview');
    const evidenceFeedback = document.getElementById('fotoBuktiFeedback');
    if (evidenceInput && evidencePreview && evidenceFeedback) {
        let previewUrls = [];

        const renderEvidencePreviews = () => {
            previewUrls.forEach((url) => URL.revokeObjectURL(url));
            previewUrls = [];
            evidencePreview.replaceChildren();

            const files = Array.from(evidenceInput.files || []);
            let validationMessage = '';
            if (files.length > 3) {
                validationMessage = 'Maksimal 3 foto bukti.';
            } else if (files.some((file) => !/\.(jpe?g|png|webp)$/i.test(file.name))) {
                validationMessage = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
            } else if (files.some((file) => file.size > 2 * 1024 * 1024)) {
                validationMessage = 'Ukuran setiap foto maksimal 2 MB.';
            }

            evidenceInput.setCustomValidity(validationMessage);
            evidenceFeedback.textContent = validationMessage;
            if (validationMessage) return;

            files.forEach((file, index) => {
                const objectUrl = URL.createObjectURL(file);
                previewUrls.push(objectUrl);

                const item = document.createElement('div');
                item.className = 'evidence-preview-item';

                const image = document.createElement('img');
                image.src = objectUrl;
                image.alt = `Preview foto bukti ${index + 1}`;

                const caption = document.createElement('div');
                caption.className = 'evidence-preview-caption';

                const name = document.createElement('span');
                name.className = 'text-truncate';
                name.textContent = file.name;

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'btn btn-sm btn-outline-danger py-0 px-2';
                removeButton.dataset.removeEvidence = String(index);
                removeButton.setAttribute('aria-label', `Hapus foto ${file.name}`);
                removeButton.innerHTML = '<i class="bi bi-trash"></i>';

                caption.append(name, removeButton);
                item.append(image, caption);
                evidencePreview.append(item);
            });
        };

        evidenceInput.addEventListener('change', renderEvidencePreviews);
        evidencePreview.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-evidence]');
            if (!button) return;

            const removeIndex = Number(button.dataset.removeEvidence);
            const transfer = new DataTransfer();
            Array.from(evidenceInput.files || []).forEach((file, index) => {
                if (index !== removeIndex) transfer.items.add(file);
            });
            evidenceInput.files = transfer.files;
            renderEvidencePreviews();
        });

        const uploadForm = evidenceInput.closest('form');
        if (uploadForm) {
            uploadForm.addEventListener('reset', () => {
                window.setTimeout(() => {
                    evidenceInput.setCustomValidity('');
                    evidenceFeedback.textContent = '';
                    renderEvidencePreviews();
                }, 0);
            });
        }
    }

    // 2. Toggle tampilkan / sembunyikan password pada halaman login & registrasi
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    if (togglePasswordBtn && passwordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isPassword = passwordInput.getAttribute('type') === 'password';
            passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
            const icon = togglePasswordBtn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    }

    const multiPasswordToggles = document.querySelectorAll('.toggle-password[data-target]');
    multiPasswordToggles.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.target;
            const targetInput = targetId ? document.getElementById(targetId) : null;
            if (!targetInput) return;

            const isPassword = targetInput.getAttribute('type') === 'password';
            targetInput.setAttribute('type', isPassword ? 'text' : 'password');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });

    // Validasi kecocokan password & konfirmasi password pada halaman registrasi siswa
    const registerForm = document.getElementById('registerForm');
    const confirmPasswordInput = document.getElementById('confirm_password');
    if (registerForm && passwordInput && confirmPasswordInput) {
        const syncPasswordMatch = () => {
            if (confirmPasswordInput.value !== '' && confirmPasswordInput.value !== passwordInput.value) {
                confirmPasswordInput.setCustomValidity('Konfirmasi password tidak sama dengan password.');
            } else {
                confirmPasswordInput.setCustomValidity('');
            }
        };

        passwordInput.addEventListener('input', syncPasswordMatch);
        confirmPasswordInput.addEventListener('input', syncPasswordMatch);
        registerForm.addEventListener('submit', syncPasswordMatch);
    }

    // Login demo tetap menggunakan form, CSRF token, dan autentikasi server biasa.
    const demoLoginButtons = document.querySelectorAll('[data-demo-login]');
    demoLoginButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const usernameInput = document.getElementById('username');
            const form = document.getElementById('loginForm');
            if (!usernameInput || !passwordInput || !form) return;

            usernameInput.value = button.dataset.username || '';
            passwordInput.value = button.dataset.password || '';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    });

    // 3. Isi data Modal Detail Pengaduan (Halaman Pelapor)
    const detailButtons = document.querySelectorAll('.btn-detail-pengaduan');
    detailButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const modalNomor = document.getElementById('modalNomor');
            const modalJudul = document.getElementById('modalJudul');
            const modalKategori = document.getElementById('modalKategori');
            const modalTanggal = document.getElementById('modalTanggal');
            const modalStatus = document.getElementById('modalStatus');
            const modalIsi = document.getElementById('modalIsi');

            if (modalNomor) modalNomor.textContent = btn.dataset.nomor || '-';
            if (modalJudul) modalJudul.textContent = btn.dataset.judul || '-';
            if (modalKategori) modalKategori.textContent = btn.dataset.kategori || '-';
            if (modalTanggal) modalTanggal.textContent = btn.dataset.tanggal || '-';
            if (modalIsi) modalIsi.textContent = btn.dataset.isi || '-';

            if (modalStatus) {
                const status = btn.dataset.status || 'Baru';
                const badgeMap = {
                    'Baru': 'badge-status-baru',
                    'Diproses': 'badge-status-diproses',
                    'Selesai': 'badge-status-selesai',
                };
                const badgeClass = badgeMap[status] || 'bg-secondary';
                modalStatus.innerHTML = `<span class="badge rounded-pill ${badgeClass}">${escapeHtml(status)}</span>`;
            }
            renderEvidenceGallery(document.getElementById('modalBuktiGallery'), btn.dataset.attachments, {
                nomor: btn.dataset.nomor || '-',
                judul: btn.dataset.judul || 'Detail Pengaduan',
            });
        });
    });

    // 4. Isi data Modal Detail & Ubah Status Pengaduan (Halaman Petugas)
    const kelolaButtons = document.querySelectorAll('.btn-kelola-pengaduan');
    kelolaButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.value = val || '';
            };
            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.textContent = val || '-';
            };

            setVal('petugasModalId', btn.dataset.id);
            setText('petugasModalNomor', btn.dataset.nomor);
            setText('petugasModalPelapor', btn.dataset.pelapor);
            setText('petugasModalKategori', btn.dataset.kategori);
            setText('petugasModalTanggal', btn.dataset.tanggal);
            setText('petugasModalJudul', btn.dataset.judul);
            setText('petugasModalIsi', btn.dataset.isi);
            setVal('petugasModalStatus', btn.dataset.status);
            renderEvidenceGallery(document.getElementById('petugasBuktiGallery'), btn.dataset.attachments, {
                nomor: btn.dataset.nomor || '-',
                judul: btn.dataset.judul || 'Detail Pengaduan',
            });
        });
    });

    // 5. Isi data Modal Edit Pengguna (Halaman Admin)
    const editUserButtons = document.querySelectorAll('.btn-edit-user');
    editUserButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idEl = document.getElementById('editUserId');
            const namaEl = document.getElementById('editNama');
            const usernameEl = document.getElementById('editUsername');
            const passEl = document.getElementById('editPassword');
            const roleEl = document.getElementById('editRole');

            if (idEl) idEl.value = btn.dataset.id || '';
            if (namaEl) namaEl.value = btn.dataset.nama || '';
            if (usernameEl) usernameEl.value = btn.dataset.username || '';
            if (passEl) passEl.value = '';
            if (roleEl) roleEl.value = btn.dataset.role || 'pelapor';
        });
    });

    // 6. Kontrol Lightbox Pratinjau Foto Bukti (bertingkat di atas modal detail)
    initEvidenceLightbox();

    // 7. Tutup notifikasi flash secara otomatis setelah 5 detik
    const alerts = document.querySelectorAll('.alert.auto-dismiss');
    alerts.forEach((alertEl) => {
        window.setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
            bsAlert.close();
        }, 5000);
    });
});

/**
 * Helper escape HTML sederhana di sisi klien.
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

let lastLightboxTrigger = null;

function initEvidenceLightbox() {
    const lightbox = document.getElementById('evidenceLightboxModal');
    if (!lightbox) return;

    lightbox.querySelectorAll('[data-lightbox-close]').forEach((btn) => {
        btn.addEventListener('click', closeEvidenceLightbox);
    });

    // Tutup saat mengklik area gelap di luar kotak dialog foto
    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox) {
            closeEvidenceLightbox();
        }
    });

    // Tangkap tombol Esc sebelum Bootstrap modal di bawahnya ikut tertutup
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !lightbox.classList.contains('d-none')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            closeEvidenceLightbox();
        }
    }, true);
}

function openEvidenceLightbox({ imageUrl, nomor, judul, caption, triggerEl }) {
    const lightbox = document.getElementById('evidenceLightboxModal');
    const imgEl = document.getElementById('lightboxImage');
    const nomorEl = document.getElementById('lightboxNomor');
    const titleEl = document.getElementById('lightboxTitle');
    const captionEl = document.getElementById('lightboxCaption');
    const fullLinkEl = document.getElementById('lightboxFullLink');

    if (!lightbox || !imgEl) return;

    lastLightboxTrigger = triggerEl || document.activeElement;
    imgEl.src = imageUrl;
    imgEl.alt = `${caption} — ${judul}`;
    if (nomorEl) nomorEl.textContent = nomor || '-';
    if (titleEl) titleEl.textContent = judul || 'Pratinjau Foto Bukti';
    if (captionEl) captionEl.textContent = caption || '';
    if (fullLinkEl) fullLinkEl.href = imageUrl;

    lightbox.classList.remove('d-none');
    lightbox.focus();
}

function closeEvidenceLightbox() {
    const lightbox = document.getElementById('evidenceLightboxModal');
    const imgEl = document.getElementById('lightboxImage');
    if (!lightbox || lightbox.classList.contains('d-none')) return;

    lightbox.classList.add('d-none');
    if (imgEl) imgEl.removeAttribute('src');

    if (lastLightboxTrigger && typeof lastLightboxTrigger.focus === 'function') {
        lastLightboxTrigger.focus();
    }
    lastLightboxTrigger = null;
}

function renderEvidenceGallery(gallery, attachmentIds, meta = {}) {
    if (!gallery) return;

    gallery.replaceChildren();
    const ids = (attachmentIds || '')
        .split(',')
        .map((id) => Number(id))
        .filter((id) => Number.isSafeInteger(id) && id > 0);

    if (ids.length === 0) {
        const emptyMessage = document.createElement('div');
        emptyMessage.className = 'evidence-empty';
        emptyMessage.textContent = 'Belum ada foto bukti yang dilampirkan.';
        gallery.append(emptyMessage);
        return;
    }

    ids.forEach((id, index) => {
        const imageUrl = `${gallery.dataset.viewUrl}?id=${encodeURIComponent(id)}`;
        const photoLabel = `Foto bukti ${index + 1} dari ${ids.length}`;

        const itemBtn = document.createElement('button');
        itemBtn.type = 'button';
        itemBtn.className = 'evidence-gallery-item';
        itemBtn.setAttribute('aria-label', `Perbesar ${photoLabel}`);

        const image = document.createElement('img');
        image.src = imageUrl;
        image.alt = `Foto bukti pengaduan ${index + 1}`;
        image.loading = 'lazy';

        const caption = document.createElement('span');
        caption.className = 'evidence-gallery-caption';
        caption.textContent = `Foto bukti ${index + 1} · Klik untuk memperbesar`;

        itemBtn.addEventListener('click', () => {
            openEvidenceLightbox({
                imageUrl,
                nomor: meta.nomor || '-',
                judul: meta.judul || 'Detail Pengaduan',
                caption: photoLabel,
                triggerEl: itemBtn,
            });
        });

        itemBtn.append(image, caption);
        gallery.append(itemBtn);
    });
}
