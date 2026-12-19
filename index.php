<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();

$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+30 days'));

// Ringkasan KPI
$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_item,
        COALESCE(SUM(stok), 0) AS total_unit,
        COALESCE(SUM(CASE WHEN stok > stok_minimum THEN 1 ELSE 0 END), 0) AS tersedia_count,
        COALESCE(SUM(CASE WHEN stok > 0 AND stok <= stok_minimum THEN 1 ELSE 0 END), 0) AS menipis_count,
        COALESCE(SUM(CASE WHEN stok <= 0 THEN 1 ELSE 0 END), 0) AS habis_count,
        COALESCE(SUM(stok * harga), 0) AS total_nilai
    FROM obat
")->fetch();

$expStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa < :today1 THEN 1 ELSE 0 END), 0) AS expired_count,
        COALESCE(SUM(CASE WHEN tanggal_kedaluwarsa IS NOT NULL AND tanggal_kedaluwarsa >= :today2 AND tanggal_kedaluwarsa <= :soon THEN 1 ELSE 0 END), 0) AS segera_count
    FROM obat
");
$expStmt->execute([':today1' => $today, ':today2' => $today, ':soon' => $soon]);
$expStats = $expStmt->fetch();

// Distribusi per kategori
$catDist = $pdo->query("
    SELECT k.id, k.nama, k.warna, COUNT(o.id) AS jumlah_obat, COALESCE(SUM(o.stok), 0) AS total_stok
    FROM kategori k
    LEFT JOIN obat o ON o.kategori_id = k.id
    GROUP BY k.id, k.nama, k.warna
    ORDER BY jumlah_obat DESC, k.nama ASC
")->fetchAll();

// Obat yang perlu perhatian (habis, menipis, kedaluwarsa, hampir kedaluwarsa)
$attStmt = $pdo->prepare("
    SELECT o.*, k.nama AS kategori_nama, k.warna AS kategori_warna
    FROM obat o
    JOIN kategori k ON k.id = o.kategori_id
    WHERE o.stok <= o.stok_minimum
       OR (o.tanggal_kedaluwarsa IS NOT NULL AND o.tanggal_kedaluwarsa <= :soon)
    ORDER BY
        CASE WHEN o.tanggal_kedaluwarsa IS NOT NULL AND o.tanggal_kedaluwarsa < :today THEN 0
             WHEN o.stok <= 0 THEN 1
             WHEN o.stok <= o.stok_minimum THEN 2
             ELSE 3 END,
        o.tanggal_kedaluwarsa ASC,
        o.stok ASC
    LIMIT 6
");
$attStmt->execute([':soon' => $soon, ':today' => $today]);
$attentionList = $attStmt->fetchAll();

// Daftar obat terbaru
$recentList = $pdo->query("
    SELECT o.*, k.nama AS kategori_nama, k.warna AS kategori_warna,
           r.nama_ruangan, r.kode_ruangan, rs.nama_rs
    FROM obat o
    JOIN kategori k ON k.id = o.kategori_id
    LEFT JOIN ruangan r ON r.id = o.ruangan_id
    LEFT JOIN rumah_sakit rs ON rs.id = r.rumah_sakit_id
    ORDER BY o.updated_at DESC, o.id DESC
    LIMIT 6
")->fetchAll();

// Ringkasan per Rumah Sakit & Ruangan
$hospitalSummary = $pdo->query("
    SELECT
        rs.id, rs.kode_rs, rs.nama_rs,
        COUNT(DISTINCT r.id) AS jumlah_ruangan,
        COUNT(DISTINCT o.id) AS jumlah_obat,
        COALESCE(SUM(o.stok), 0) AS total_unit
    FROM rumah_sakit rs
    LEFT JOIN ruangan r ON r.rumah_sakit_id = rs.id
    LEFT JOIN obat o ON o.ruangan_id = r.id
    GROUP BY rs.id
    ORDER BY rs.nama_rs ASC
")->fetchAll();

$totalItem = (int) $stats['total_item'];
$maxCatCount = 1;
foreach ($catDist as $c) {
    if ((int) $c['jumlah_obat'] > $maxCatCount) {
        $maxCatCount = (int) $c['jumlah_obat'];
    }
}

$pageTitle = 'Dashboard';
$pageSubtitle = 'Ringkasan persediaan dan status obat yang tersedia';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<!-- Kartu Statistik -->
<section class="stats-grid">
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Jenis Obat</div>
            <div class="stat-value"><?= number_format($totalItem, 0, ',', '.') ?></div>
            <div class="stat-sub"><?= number_format((int) $stats['total_unit'], 0, ',', '.') ?> total unit stok</div>
        </div>
        <div class="stat-icon stat-icon-teal"><?= icon('pill', 22) ?></div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Obat Tersedia (Aman)</div>
            <div class="stat-value"><?= number_format((int) $stats['tersedia_count'], 0, ',', '.') ?></div>
            <div class="stat-sub"><?= (int) $stats['menipis_count'] ?> stok menipis &bull; <?= (int) $stats['habis_count'] ?> habis</div>
        </div>
        <div class="stat-icon stat-icon-emerald"><?= icon('check', 22) ?></div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Perlu Perhatian Exp.</div>
            <div class="stat-value"><?= (int) $expStats['expired_count'] + (int) $expStats['segera_count'] ?></div>
            <div class="stat-sub"><?= (int) $expStats['expired_count'] ?> kedaluwarsa &bull; <?= (int) $expStats['segera_count'] ?> &le; 30 hari</div>
        </div>
        <div class="stat-icon stat-icon-amber"><?= icon('clock', 22) ?></div>
    </div>

    <div class="stat-card">
        <div>
            <div class="stat-label">Estimasi Nilai Stok</div>
            <div class="stat-value" style="font-size: 20px;"><?= e(formatRupiah((int) $stats['total_nilai'])) ?></div>
            <div class="stat-sub">Akumulasi harga &times; stok</div>
        </div>
        <div class="stat-icon stat-icon-rose"><?= icon('wallet', 22) ?></div>
    </div>
</section>

<div class="grid-2">
    <!-- Obat Perlu Perhatian -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><?= icon('alert', 18) ?> Perlu Perhatian Segera</h2>
            <a href="obat.php?status=menipis" class="btn btn-ghost btn-xs">Lihat di Tabel</a>
        </div>
        <div class="card-body">
            <?php if (empty($attentionList)): ?>
                <div class="empty-state" style="padding: 24px 10px;">
                    <?= icon('check', 34) ?>
                    <h3>Semua Obat Aman</h3>
                    <p>Tidak ada obat yang habis, menipis, atau mendekati tanggal kedaluwarsa.</p>
                </div>
            <?php else: ?>
                <div class="attention-list">
                    <?php foreach ($attentionList as $item): ?>
                        <?php
                            $st = getStatusStok((int) $item['stok'], (int) $item['stok_minimum']);
                            $ex = getStatusKedaluwarsa($item['tanggal_kedaluwarsa']);
                        ?>
                        <div class="attention-item">
                            <div style="min-width: 0;">
                                <a href="detail.php?id=<?= (int) $item['id'] ?>" class="med-name">
                                    <?= e($item['nama_obat']) ?>
                                </a>
                                <div class="med-meta">
                                    <?= e($item['kode_obat']) ?> &bull;
                                    Stok: <strong><?= (int) $item['stok'] ?></strong> <?= e($item['satuan']) ?>
                                    (min. <?= (int) $item['stok_minimum'] ?>)
                                    <?php if ($item['tanggal_kedaluwarsa']): ?>
                                        &bull; Exp: <?= e(formatTanggalIndo($item['tanggal_kedaluwarsa'])) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div style="display:flex; gap:5px; flex-wrap:wrap; justify-content:flex-end;">
                                <?php if ($st['key'] !== 'tersedia'): ?>
                                    <span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span>
                                <?php endif; ?>
                                <?php if ($ex['key'] !== 'aman'): ?>
                                    <span class="badge <?= e($ex['class']) ?>"><?= e($ex['label']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Distribusi Kategori -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><?= icon('tag', 18) ?> Distribusi Kategori</h2>
            <a href="kategori.php" class="btn btn-ghost btn-xs">Kelola</a>
        </div>
        <div class="card-body">
            <?php if (empty($catDist)): ?>
                <p class="text-muted">Belum ada kategori obat.</p>
            <?php else: ?>
                <div class="cat-bar-list">
                    <?php foreach ($catDist as $cat): ?>
                        <?php $pct = $maxCatCount > 0 ? round(((int) $cat['jumlah_obat'] / $maxCatCount) * 100) : 0; ?>
                        <div>
                            <div class="cat-bar-top">
                                <a href="obat.php?kategori=<?= (int) $cat['id'] ?>" class="cat-pill">
                                    <span class="cat-dot" style="background: <?= e($cat['warna']) ?>;"></span>
                                    <?= e($cat['nama']) ?>
                                </a>
                                <span class="text-muted">
                                    <strong><?= (int) $cat['jumlah_obat'] ?></strong> item (<?= (int) $cat['total_stok'] ?> unit)
                                </span>
                            </div>
                            <div class="cat-bar-track">
                                <div class="cat-bar-fill" style="width: <?= $pct ?>%; background: <?= e($cat['warna']) ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Ringkasan per Rumah Sakit & Ruangan -->
<section class="card">
    <div class="card-header">
        <h2 class="card-title"><?= icon('hospital', 18) ?> Sebaran Rumah Sakit &amp; Ruangan</h2>
        <div style="display:flex; gap:8px;">
            <a href="rumah_sakit.php" class="btn btn-ghost btn-xs">Rumah Sakit</a>
            <a href="ruangan.php" class="btn btn-secondary btn-sm"><?= icon('door', 14) ?> Kelola Ruangan</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($hospitalSummary)): ?>
            <p class="text-muted">Belum ada data rumah sakit. <a href="rumah_sakit.php">Tambahkan rumah sakit</a> untuk mulai mengatur ruangan.</p>
        <?php else: ?>
            <div class="rs-grid">
                <?php foreach ($hospitalSummary as $rs): ?>
                    <div class="rs-summary-card">
                        <div class="rs-summary-head">
                            <div>
                                <div class="rs-summary-title"><?= e($rs['nama_rs']) ?></div>
                                <span class="med-meta"><?= e($rs['kode_rs']) ?></span>
                            </div>
                            <span class="badge badge-info"><?= (int) $rs['jumlah_ruangan'] ?> ruangan</span>
                        </div>
                        <div class="rs-summary-metrics">
                            <span><strong><?= (int) $rs['jumlah_obat'] ?></strong> jenis obat</span>
                            <span><strong><?= number_format((int) $rs['total_unit'], 0, ',', '.') ?></strong> unit stok</span>
                        </div>
                        <div class="rs-summary-actions">
                            <a href="ruangan.php?rs=<?= (int) $rs['id'] ?>" class="btn btn-secondary btn-xs">Ruangan</a>
                            <a href="obat.php?rumah_sakit=<?= (int) $rs['id'] ?>" class="btn btn-primary btn-xs">Lihat Obat</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Tabel Ringkas Obat Terbaru -->
<section class="card">
    <div class="card-header">
        <h2 class="card-title"><?= icon('table', 18) ?> Pembaruan Obat Terbaru</h2>
        <div style="display:flex; gap:8px;">
            <a href="obat.php" class="btn btn-secondary btn-sm">Buka Tabel Lengkap</a>
            <a href="tambah.php" class="btn btn-primary btn-sm"><?= icon('plus', 15) ?> Tambah Obat</a>
        </div>
    </div>
    <div class="table-responsive">
        <?php if (empty($recentList)): ?>
            <div class="empty-state">
                <?= icon('pill', 38) ?>
                <h3>Belum ada data obat</h3>
                <p>Mulai catat obat pertama Anda agar tabel persediaan langsung terisi.</p>
                <a href="tambah.php" class="btn btn-primary">Tambah Obat Pertama</a>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Obat</th>
                        <th>Kategori</th>
                        <th>Golongan</th>
                        <th class="text-right">Harga</th>
                        <th class="text-center">Stok</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentList as $row): ?>
                        <?php $st = getStatusStok((int) $row['stok'], (int) $row['stok_minimum']); ?>
                        <tr>
                            <td><span class="code-chip"><?= e($row['kode_obat']) ?></span></td>
                            <td>
                                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="med-name"><?= e($row['nama_obat']) ?></a>
                                <div class="med-meta"><?= e($row['bentuk']) ?><?= $row['dosis'] !== '' ? ' • ' . e($row['dosis']) : '' ?></div>
                            </td>
                            <td>
                                <span class="cat-pill">
                                    <span class="cat-dot" style="background: <?= e($row['kategori_warna']) ?>;"></span>
                                    <?= e($row['kategori_nama']) ?>
                                </span>
                            </td>
                            <td><span class="gol-badge <?= e(getGolonganBadgeClass($row['golongan'])) ?>"><?= e($row['golongan']) ?></span></td>
                            <td class="text-right nowrap"><?= e(formatRupiah((int) $row['harga'])) ?></td>
                            <td class="text-center nowrap"><strong><?= (int) $row['stok'] ?></strong> <span class="text-muted"><?= e($row['satuan']) ?></span></td>
                            <td><span class="badge <?= e($st['class']) ?>"><?= e($st['label']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
