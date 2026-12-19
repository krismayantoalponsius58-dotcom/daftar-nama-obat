        </main>

        <footer class="app-footer no-print">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> — Pencatatan Nama Obat Dinamis (PHP, HTML, CSS, JavaScript &amp; SQLite).</span>
        </footer>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-backdrop no-print" id="confirmModal" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
        <div class="modal-header">
            <div class="modal-icon modal-icon-danger">
                <?= icon('trash', 20) ?>
            </div>
            <div>
                <h3 id="confirmModalTitle">Hapus Data</h3>
                <p id="confirmModalMessage">Apakah Anda yakin ingin menghapus data ini?</p>
            </div>
        </div>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" id="confirmCancel">Batal</button>
            <button type="button" class="btn btn-danger" id="confirmSubmit">Ya, Hapus</button>
        </div>
    </div>
</div>

<!-- Toast Notification Container -->
<div class="toast-container no-print" id="toastContainer" aria-live="polite" aria-atomic="true"></div>

<script src="assets/js/app.js"></script>
</body>
</html>
