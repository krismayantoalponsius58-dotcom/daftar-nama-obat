<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT o.*, k.nama AS kategori_nama, k.warna AS kategori_warna,
           r.kode_ruangan, r.nama_ruangan, r.lantai, r.jenis_ruangan, r.penanggung_jawab,
           rs.id AS rs_id, rs.kode_rs, rs.nama_rs
    FROM obat o
    JOIN kategori k ON k.id = o.kategori_id
    LEFT JOIN ruangan r ON r.id = o.ruangan_id
    LEFT JOIN rumah_sakit rs ON rs.id = r.rumah_sakit_id
    WHERE o.id = :id
");
$stmt->execute([':id' => $id]);
$obat = $stmt->fetch();

if (!$obat) {
    setFlash('error', 'Data obat tidak ditemukan.');
    redirect('obat.php');
}

$statusStok = getStatusStok((int) $obat['stok'], (int) $obat['stok_minimum']);
$statusExp = getStatusKedaluwarsa($obat['tanggal_kedaluwarsa']);
$nilaiTotal = (int) $obat['stok'] * (int) $obat['harga'];

$pageTitle = 'Detail Obat';
$pageSubtitle = $obat['kode_obat'] . ' — ' . $obat['nama_obat'];
$activeNav = 'obat';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="code-chip"><?= e($obat['kode_obat']) ?></span>
            <h2 class="card-title"><?= e($obat['nama_obat']) ?></h2>
            <span class="badge <?= e($statusStok['class']) ?>"><?= e($statusStok['label']) ?></span>
            <?php if ($statusExp['key'] !== 'aman'): ?>
                <span class="badge <?= e($statusExp['class']) ?>"><?= e($statusExp['label']) ?></span>
            <?php endif; ?>
        </div>
        <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-secondary btn-sm" data-print><?= icon('print', 15) ?> Cetak</button>
            <a href="edit.php?id=<?= (int) $obat['id'] ?>" class="btn btn-primary btn-sm"><?= icon('edit', 15) ?> Edit</a>
            <form
                method="POST"
                action="hapus.php"
                style="display:inline;"
                data-confirm-title="Hapus Data Obat"
                data-confirm="Hapus obat '<?= e($obat['nama_obat']) ?>' dari daftar?"
            >
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $obat['id'] ?>">
                <button type="submit" class="btn btn-danger-outline btn-sm"><?= icon('trash', 15) ?> Hapus</button>
            </form>
            <a href="obat.php" class="btn btn-ghost btn-sm"><?= icon('arrow-left', 15) ?> Kembali</a>
        </div>
    </div>

    <div class="card-body">
        <div class="detail-grid">
            <div class="detail-item">
                <div class="detail-label">Nama Generik / Zat Aktif</div>
                <div class="detail-value"><?= e($obat['nama_generik'] !== '' ? $obat['nama_generik'] : '-') ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Kategori</div>
                <div class="detail-value">
                    <span class="cat-pill" style="font-size:14.5px; color:var(--text);">
                        <span class="cat-dot" style="background: <?= e($obat['kategori_warna']) ?>;"></span>
                        <?= e($obat['kategori_nama']) ?>
                    </span>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Golongan Obat</div>
                <div class="detail-value">
                    <span class="gol-badge <?= e(getGolonganBadgeClass($obat['golongan'])) ?>"><?= e($obat['golongan']) ?></span>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Bentuk / Dosis / Satuan</div>
                <div class="detail-value">
                    <?= e($obat['bentuk']) ?>
                    <?= $obat['dosis'] !== '' ? ' &bull; ' . e($obat['dosis']) : '' ?>
                    &bull; per <?= e($obat['satuan']) ?>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Stok Tersedia</div>
                <div class="detail-value">
                    <?= (int) $obat['stok'] ?> <?= e($obat['satuan']) ?>
                    <span class="text-muted" style="font-weight:500; font-size:12.5px;">(Minimum: <?= (int) $obat['stok_minimum'] ?>)</span>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Harga Satuan</div>
                <div class="detail-value"><?= e(formatRupiah((int) $obat['harga'])) ?> / <?= e($obat['satuan']) ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Estimasi Nilai Persediaan</div>
                <div class="detail-value"><?= e(formatRupiah($nilaiTotal)) ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Tanggal Kedaluwarsa</div>
                <div class="detail-value"><?= e(formatTanggalIndo($obat['tanggal_kedaluwarsa'])) ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Produsen / Pabrikan</div>
                <div class="detail-value"><?= e($obat['produsen'] !== '' ? $obat['produsen'] : '-') ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Rumah Sakit</div>
                <div class="detail-value">
                    <?php if (!empty($obat['nama_rs'])): ?>
                        <a href="obat.php?rumah_sakit=<?= (int) $obat['rs_id'] ?>"><?= e($obat['nama_rs']) ?></a>
                        <span class="text-muted" style="font-weight:500; font-size:12px;">(<?= e($obat['kode_rs']) ?>)</span>
                    <?php else: ?>
                        <span class="text-muted">Belum ditetapkan</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Ruangan / Penempatan</div>
                <div class="detail-value">
                    <?php if (!empty($obat['nama_ruangan'])): ?>
                        <a href="obat.php?ruangan=<?= (int) $obat['ruangan_id'] ?>"><?= e($obat['nama_ruangan']) ?></a>
                        <span class="room-badge <?= e(getJenisRuanganBadgeClass($obat['jenis_ruangan'])) ?>" style="margin-left:6px;"><?= e($obat['jenis_ruangan']) ?></span>
                        <div class="med-meta">
                            <?= e($obat['kode_ruangan']) ?>
                            <?= $obat['lantai'] !== '' ? ' &bull; ' . e($obat['lantai']) : '' ?>
                            <?= $obat['penanggung_jawab'] !== '' ? ' &bull; PJ: ' . e($obat['penanggung_jawab']) : '' ?>
                        </div>
                    <?php else: ?>
                        <span class="text-muted">Belum ditempatkan di ruangan</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Lokasi Rak</div>
                <div class="detail-value"><?= e($obat['lokasi_rak'] !== '' ? $obat['lokasi_rak'] : '-') ?></div>
            </div>

            <div class="detail-item" style="grid-column: 1 / -1;">
                <div class="detail-label">Catatan / Aturan Pakai</div>
                <div class="detail-value" style="font-weight:400; line-height:1.6;">
                    <?= $obat['catatan'] !== '' ? nl2br(e($obat['catatan'])) : '<span class="text-muted">Tidak ada catatan tambahan.</span>' ?>
                </div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Dicatat Pada</div>
                <div class="detail-value text-muted" style="font-weight:500; font-size:13px;"><?= e($obat['created_at']) ?></div>
            </div>

            <div class="detail-item">
                <div class="detail-label">Terakhir Diperbarui</div>
                <div class="detail-value text-muted" style="font-weight:500; font-size:13px;"><?= e($obat['updated_at']) ?></div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
