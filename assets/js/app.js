/**
 * Daftar Nama Obat — Interaksi JavaScript (100% Vanilla, Tanpa CDN)
 * Fitur:
 * - Toggle sidebar mobile
 * - Auto-dismiss alert flash
 * - Modal konfirmasi hapus
 * - Format input Rupiah otomatis
 * - Live status preview pada form tambah/edit obat
 * - Quick update stok (+/-) via fetch AJAX ke stok.php
 * - Filter pencarian instan baris tabel
 * - Toast notification
 */

(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // ---------- Sidebar Mobile Toggle ----------
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');

    function setSidebar(open) {
        if (!sidebar || !sidebarBackdrop) return;
        sidebar.classList.toggle('open', open);
        sidebarBackdrop.classList.toggle('open', open);
    }

    if (sidebarToggle) sidebarToggle.addEventListener('click', () => setSidebar(true));
    if (sidebarClose) sidebarClose.addEventListener('click', () => setSidebar(false));
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', () => setSidebar(false));

    // ---------- Toast Notification ----------
    const toastContainer = document.getElementById('toastContainer');

    function showToast(message, type) {
        if (!toastContainer) return;
        const el = document.createElement('div');
        el.className = 'toast' + (type === 'error' ? ' error' : '');
        el.textContent = message;
        toastContainer.appendChild(el);
        setTimeout(() => {
            el.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            setTimeout(() => el.remove(), 260);
        }, 2800);
    }

    // ---------- Auto Dismiss Flash Alert ----------
    document.querySelectorAll('.alert').forEach((alert) => {
        const closeBtn = alert.querySelector('.alert-close');
        const removeAlert = () => {
            alert.style.transition = 'opacity 0.2s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 220);
        };
        if (closeBtn) closeBtn.addEventListener('click', removeAlert);
        const timeout = parseInt(alert.getAttribute('data-auto-dismiss') || '0', 10);
        if (timeout > 0) setTimeout(removeAlert, timeout);
    });

    // ---------- Delete Confirmation Modal ----------
    const confirmModal = document.getElementById('confirmModal');
    const confirmTitle = document.getElementById('confirmModalTitle');
    const confirmMessage = document.getElementById('confirmModalMessage');
    const confirmCancel = document.getElementById('confirmCancel');
    const confirmSubmit = document.getElementById('confirmSubmit');
    let pendingForm = null;

    function openConfirmModal(form, title, message) {
        if (!confirmModal) return;
        pendingForm = form;
        if (confirmTitle) confirmTitle.textContent = title || 'Hapus Data';
        if (confirmMessage) confirmMessage.textContent = message || 'Apakah Anda yakin ingin menghapus data ini?';
        confirmModal.classList.add('open');
        confirmModal.setAttribute('aria-hidden', 'false');
        if (confirmSubmit) confirmSubmit.focus();
    }

    function closeConfirmModal() {
        if (!confirmModal) return;
        pendingForm = null;
        confirmModal.classList.remove('open');
        confirmModal.setAttribute('aria-hidden', 'true');
    }

    document.addEventListener('submit', (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (!form.hasAttribute('data-confirm')) return;
        if (form.dataset.confirmed === 'true') return;

        e.preventDefault();
        openConfirmModal(
            form,
            form.getAttribute('data-confirm-title') || 'Konfirmasi Hapus',
            form.getAttribute('data-confirm')
        );
    });

    if (confirmCancel) confirmCancel.addEventListener('click', closeConfirmModal);
    if (confirmModal) {
        confirmModal.addEventListener('click', (e) => {
            if (e.target === confirmModal) closeConfirmModal();
        });
    }
    if (confirmSubmit) {
        confirmSubmit.addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                pendingForm.submit();
            }
            closeConfirmModal();
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeConfirmModal();
            setSidebar(false);
        }
    });

    // ---------- Rupiah Formatting ----------
    function formatDigits(str) {
        const digits = String(str || '').replace(/\D/g, '');
        if (!digits) return '';
        return parseInt(digits, 10).toLocaleString('id-ID');
    }

    document.querySelectorAll('[data-rupiah]').forEach((input) => {
        if (input.value) {
            input.value = formatDigits(input.value);
        }
        input.addEventListener('input', () => {
            input.value = formatDigits(input.value);
        });
    });

    // ---------- Live Preview Status Stok pada Form ----------
    const stokInput = document.getElementById('stok');
    const stokMinInput = document.getElementById('stok_minimum');
    const statusPreview = document.getElementById('statusPreview');

    function updateStatusPreview() {
        if (!stokInput || !stokMinInput || !statusPreview) return;
        const stok = parseInt(stokInput.value || '0', 10);
        const min = parseInt(stokMinInput.value || '0', 10);
        if (isNaN(stok) || stok <= 0) {
            statusPreview.className = 'badge badge-danger';
            statusPreview.textContent = 'Status: Habis';
        } else if (stok <= (isNaN(min) ? 0 : min)) {
            statusPreview.className = 'badge badge-warning';
            statusPreview.textContent = 'Status: Stok Menipis';
        } else {
            statusPreview.className = 'badge badge-success';
            statusPreview.textContent = 'Status: Tersedia';
        }
    }

    if (stokInput && stokMinInput && statusPreview) {
        stokInput.addEventListener('input', updateStatusPreview);
        stokMinInput.addEventListener('input', updateStatusPreview);
        updateStatusPreview();
    }

    // ---------- Quick Stock Adjustment (+/- AJAX) ----------
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.stock-btn');
        if (!btn) return;

        const id = btn.getAttribute('data-id');
        const delta = parseInt(btn.getAttribute('data-delta') || '0', 10);
        if (!id || !delta) return;

        const row = btn.closest('tr');
        const numEl = row ? row.querySelector('.stock-num') : null;
        const badgeEl = row ? row.querySelector('[data-stock-badge]') : null;
        const minusBtn = row ? row.querySelector('.stock-btn[data-delta="-1"]') : null;

        btn.disabled = true;

        try {
            const body = new URLSearchParams();
            body.set('id', id);
            body.set('delta', String(delta));
            body.set('csrf_token', csrfToken);

            const res = await fetch('stok.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body: body.toString(),
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal memperbarui stok.');
            }

            if (numEl) numEl.textContent = String(data.stok);
            if (minusBtn) minusBtn.disabled = data.stok <= 0;

            if (badgeEl && data.status) {
                badgeEl.className = 'badge ' + data.status.class;
                badgeEl.textContent = data.status.label;
            }

            if (row) {
                row.classList.toggle('row-habis', data.stok <= 0);
            }

            showToast(data.nama_obat + ' — stok sekarang: ' + data.stok, 'success');
        } catch (err) {
            showToast(err.message || 'Terjadi kesalahan saat mengubah stok.', 'error');
        } finally {
            if (delta > 0 || (numEl && parseInt(numEl.textContent, 10) > 0)) {
                btn.disabled = false;
            }
        }
    });

    // ---------- Instant Client-Side Filter on Table ----------
    const liveSearch = document.getElementById('liveSearch');
    const obatTableBody = document.getElementById('obatTableBody');
    const liveCountInfo = document.getElementById('liveCountInfo');

    if (liveSearch && obatTableBody) {
        liveSearch.addEventListener('input', () => {
            const q = liveSearch.value.trim().toLowerCase();
            const rows = Array.from(obatTableBody.querySelectorAll('tr[data-search]'));
            let visible = 0;

            rows.forEach((tr) => {
                const hay = (tr.getAttribute('data-search') || '').toLowerCase();
                const match = q === '' || hay.includes(q);
                tr.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            if (liveCountInfo) {
                if (q === '') {
                    liveCountInfo.textContent = '';
                } else {
                    liveCountInfo.textContent = 'Menampilkan ' + visible + ' baris cocok pada halaman ini';
                }
            }
        });
    }

    // ---------- Print Button ----------
    document.querySelectorAll('[data-print]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // ---------- Cascading Filter: Rumah Sakit -> Ruangan ----------
    document.querySelectorAll('[data-rs-select]').forEach((rsSelect) => {
        const targetId = rsSelect.getAttribute('data-rs-select');
        const roomSelect = targetId ? document.getElementById(targetId) : null;
        if (!roomSelect) return;

        const allOptions = Array.from(roomSelect.querySelectorAll('option')).map((opt) => ({
            value: opt.value,
            text: opt.textContent,
            rsId: opt.getAttribute('data-rs-id') || '',
        }));

        function syncRooms(keepValue) {
            const selectedRs = rsSelect.value;
            const prevValue = keepValue ? roomSelect.value : '';
            roomSelect.innerHTML = '';

            allOptions.forEach((opt) => {
                if (opt.value === '' || !selectedRs || opt.rsId === selectedRs) {
                    const el = document.createElement('option');
                    el.value = opt.value;
                    el.textContent = opt.text;
                    if (opt.rsId) el.setAttribute('data-rs-id', opt.rsId);
                    if (opt.value === prevValue) el.selected = true;
                    roomSelect.appendChild(el);
                }
            });
        }

        // Inisialisasi awal (pertahankan nilai terpilih dari server)
        syncRooms(true);
        rsSelect.addEventListener('change', () => syncRooms(false));
    });
})();
