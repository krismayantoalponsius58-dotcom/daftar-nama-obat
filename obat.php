<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();

// Ambil daftar kategori, rumah sakit, dan ruangan untuk filter
$categories = $pdo->query('SELECT id, nama, warna FROM kategori ORDER BY nama ASC')->fetchAll();
$hospitals = $pdo->query('SELECT id, kode_rs, nama_rs FROM rumah_sakit ORDER BY nama_rs ASC')->fetchAll();
$allRooms = $pdo->query('SELECT id, rumah_sakit_id, kode_ruangan, nama_ruangan FROM ruangan ORDER BY nama_ruangan ASC')->fetchAll();

// Parameter filter & sorting
$q = trim((string) ($_GET['q'] ?? ''));
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$rumahSakitId = (int) ($_GET['rumah_sakit'] ?? 0);
$ruanganId = (int) ($_GET['ruangan'] ?? 0);
$golongan = trim((string) ($_GET['golongan'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'nama_obat'));
$dir = strtoupper(trim((string) ($_GET['dir'] ?? 'ASC'))) === 'DESC' ? 'DESC' : 'ASC';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

// Jika filter ruangan aktif, pastikan rumah sakit ikut terdeteksi untuk dropdown
if ($ruanganId > 0 && $rumahSakitId === 0) {
    foreach ($allRooms as $rm) {
        if ((int) $rm['id'] === $ruanganId) {
            $rumahSakitId = (int) $rm['rumah_sakit_id'];
            break;
        }
    }
}

$allowedSort = [
    'kode_obat'           => 'o.kode_obat',
    'nama_obat'           => 'o.nama_obat',
    'kategori'            => 'k.nama',
    'ruangan'             => 'r.nama_ruangan',
    'stok'                => 'o.stok',
    'harga'               => 'o.harga',
    'tanggal_kedaluwarsa' => 'o.tanggal_kedaluwarsa',
];
$orderCol = $allowedSort[$sort] ?? 'o.nama_obat';

$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(o.nama_obat LIKE :q1 OR o.nama_generik LIKE :q2 OR o.kode_obat LIKE :q3 OR o.produsen LIKE :q4 OR o.lokasi_rak LIKE :q5 OR COALESCE(r.nama_ruangan, '') LIKE :q6 OR COALESCE(rs.nama_rs, '') LIKE :q7)";
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
    $params[':q5'] = $like;
    $params[':q6'] = $like;
    $params[':q7'] = $like;
}

if ($kategoriId > 0) {
    $where[] = 'o.kategori_id = :kategori_id';
    $params[':kategori_id'] = $kategoriId;
}

if ($ruanganId > 0) {
    $where[] = 'o.ruangan_id = :ruangan_id';
    $params[':ruangan_id'] = $ruanganId;
} elseif ($rumahSakitId > 0) {
    $where[] = 'r.rumah_sakit_id = :rs_id';
    $params[':rs_id'] = $rumahSakitId;
}

if ($golongan !== '' && in_array($golongan, getGolonganOptions(), true)) {
    $where[] = 'o.golongan = :golongan';
    $params[':golongan'] = $golongan;
}

$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+30 days'));

if ($status === 'tersedia') {
    $where[] = 'o.stok > o.stok_minimum';
} elseif ($status === 'menipis') {
    $where[] = 'o.stok > 0 AND o.stok <= o.stok_minimum';
} elseif ($status === 'habis') {
    $where[] = 'o.stok <= 0';
} elseif ($status === 'expired') {
    $where[] = 'o.tanggal_kedaluwarsa IS NOT NULL AND o.tanggal_kedaluwarsa < :today_exp';
    $params[':today_exp'] = $today;
} elseif ($status === 'segera') {
    $where[] = 'o.tanggal_kedaluwarsa IS NOT NULL AND o.tanggal_kedaluwarsa >= :today_soon AND o.tanggal_kedaluwarsa <= :soon';
    $params[':today_soon'] = $today;
    $params[':soon'] = $soon;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Ringkasan sesuai filter
$summaryStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_rows,
        COALESCE(SUM(o.stok), 0) AS total_unit,
        COALESCE(SUM(o.stok * o.harga), 0) AS total_nilai
    FROM obat o
    JOIN kategori k ON k.id = o.kategori_id
    LEFT JOIN ruangan r ON r.id = o.ruangan_id
    LEFT JOIN rumah_sakit rs ON rs.id = r.rumah_sakit_id
    $whereSql
");
$summaryStmt->execute($params);
$summary = $summaryStmt->fetch();

$totalRows = (int) $summary['total_rows'];
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Ambil data obat
$dataSql = "
    SELECT o.*, k.nama AS kategori_nama, k.warna AS kategori_warna,
           r.kode_ruangan, r.nama_ruangan, r.lantai,
           rs.nama_rs
    FROM obat o
    JOIN kategori k ON k.id = o.kategori_id
    LEFT JOIN ruangan r ON r.id = o.ruangan_id
    LEFT JOIN rumah_sakit rs ON rs.id = r.rumah_sakit_id
    $whereSql
    ORDER BY $orderCol $dir, o.id ASC
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($dataSql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

$exportUrl = buildQueryUrl('export.php', ['page' => null]);

$sortUrl = static function (string $col) use ($sort, $dir): string {
    $nextDir = ($sort === $col && $dir === 'ASC') ? 'DESC' : 'ASC';
    return buildQueryUrl('obat.php', ['sort' => $col, 'dir' => $nextDir, 'page' => 1]);
};

$hasActiveFilter = ($q !== '' || $kategoriId > 0 || $rumahSakitId > 0 || $ruanganId > 0 || $golongan !== '' || $status !== '');

$pageTitle = 'Tabel Obat Yang Tersedia';
$pageSubtitle = 'Cari, filter, ubah stok cepat, cetak, atau export daftar obat';
$activeNav = 'obat';
require __DIR__ . '/includes/header.php';
?>

<!-- Filter & Pencarian -->
<section class="card no-print">
    <div class="card-body">
        <form method="GET" action="obat.php" class="filter-bar">
            <div class="search-box">
                <?= icon('search', 16) ?>
                <input
                    type="text"
                    name="q"
                    id="liveSearch"
                    class="form-control"
                    placeholder="Cari nama obat, generik, kode, produsen, atau rak..."
                    value="<?= e($q) ?>"
                    autocomplete="off"
                >
            </div>

            <select name="rumah_sakit" id="filterRs" data-rs-select="filterRuangan" class="form-control filter-select" aria-label="Filter rumah sakit">
                <option value="">Semua Rumah Sakit</option>
                <?php foreach ($hospitals as $rs): ?>
                    <option value="<?= (int) $rs['id'] ?>" <?= $rumahSakitId === (int) $rs['id'] ? 'selected' : '' ?>>
                        <?= e($rs['nama_rs']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="ruangan" id="filterRuangan" class="form-control filter-select" aria-label="Filter ruangan">
                <option value="">Semua Ruangan</option>
                <?php foreach ($allRooms as $rm): ?>
                    <option value="<?= (int) $rm['id'] ?>" data-rs-id="<?= (int) $rm['rumah_sakit_id'] ?>" <?= $ruanganId === (int) $rm['id'] ? 'selected' : '' ?>>
                        <?= e($rm['nama_ruangan']) ?> (<?= e($rm['kode_ruangan']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="kategori" class="form-control filter-select" aria-label="Filter kategori">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $kategoriId === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="golongan" class="form-control filter-select" aria-label="Filter golongan">
                <option value="">Semua Golongan</option>
                <?php foreach (getGolonganOptions() as $gol): ?>
                    <option value="<?= e($gol) ?>" <?= $golongan === $gol ? 'selected' : '' ?>>
                        <?= e($gol) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="form-control filter-select" aria-label="Filter status">
                <option value="">Semua Status</option>
                <option value="tersedia" <?= $status === 'tersedia' ? 'selected' : '' ?>>Tersedia (Aman)</option>
                <option value="menipis" <?= $status === 'menipis' ? 'selected' : '' ?>>Stok Menipis</option>
                <option value="habis" <?= $status === 'habis' ? 'selected' : '' ?>>Habis</option>
                <option value="segera" <?= $status === 'segera' ? 'selected' : '' ?>>Hampir Kedaluwarsa (&le;30 hr)</option>
                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Sudah Kedaluwarsa</option>
            </select>

            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <input type="hidden" name="dir" value="<?= e($dir) ?>">

            <button type="submit" class="btn btn-primary"><?= icon('filter', 15) ?> Terapkan</button>
            <?php if ($hasActiveFilter): ?>
                <a href="obat.php" class="btn btn-ghost">Reset</a>
            <?php endif; ?>
        </form>

        <div class="summary-pills">
            <span class="summary-pill">Total hasil: <strong><?= number_format($totalRows, 0, ',', '.') ?></strong> jenis obat</span>
            <span class="summary-pill">Total unit stok: <strong><?= number_format((int) $summary['total_unit'], 0, ',', '.') ?></strong></span>
            <span class="summary-pill">Nilai persediaan: <strong><?= e(formatRupiah((int) $summary['total_nilai'])) ?></strong></span>
            <span id="liveCountInfo" class="text-muted" style="font-size:12px; align-self:center;"></span>
        </div>
    </div>
</section>

<!-- Tabel Data Obat -->
<section class="card">
    <div class="card-header">
        <h2 class="card-title"><?= icon('package', 18) ?> Daftar Obat (<?= $totalRows ?>)</h2>
        <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-secondary btn-sm" data-print>
                <?= icon('print', 15) ?> Cetak
            </button>
            <a href="<?= e($exportUrl) ?>" class="btn btn-secondary btn-sm">
                <?= icon('download', 15) ?> Export CSV
            </a>
            <a href="tambah.php" class="btn btn-primary btn-sm">
                <?= icon('plus', 15) ?> Tambah Obat
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <?php if (empty($rows)): ?>
            <div class="empty-state">
                <?= icon('search', 38) ?>
                <h3>Tidak ada obat yang ditemukan</h3>
                <p>
                    <?= $hasActiveFilter
                        ? 'Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.'
                        : 'Tabel masih kosong. Silakan tambahkan nama obat baru.' ?>
                </p>
                <?php if ($hasActiveFilter): ?>
                    <a href="obat.php" class="btn btn-secondary">Reset Filter</a>
                <?php else: ?>
                    <a href="tambah.php" class="btn btn-primary">Tambah Obat</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><a href="<?= e($sortUrl('kode_obat')) ?>" class="sort-link">Kode <?= icon('sort', 13) ?></a></th>
                        <th><a href="<?= e($sortUrl('nama_obat')) ?>" class="sort-link">Nama Obat <?= icon('sort', 13) ?></a></th>
                        <th><a href="<?= e($sortUrl('kategori')) ?>" class="sort-link">Kategori <?= icon('sort', 13) ?></a></th>
                        <th><a href="<?= e($sortUrl('ruangan')) ?>" class="sort-link">Rumah Sakit / Ruangan <?= icon('sort', 13) ?></a></th>
                        <th>Golongan</th>
                        <th class="text-right"><a href="<?= e($sortUrl('harga')) ?>" class="sort-link" style="justify-content:flex-end;">Harga <?= icon('sort', 13) ?></a></th>
                        <th class="text-center"><a href="<?= e($sortUrl('stok')) ?>" class="sort-link" style="justify-content:center;">Stok Tersedia <?= icon('sort', 13) ?></a></th>
                        <th>Status</th>
                        <th><a href="<?= e($sortUrl('tanggal_kedaluwarsa')) ?>" class="sort-link">Kedaluwarsa <?= icon('sort', 13) ?></a></th>
                        <th class="text-center no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody id="obatTableBody">
                    <?php foreach ($rows as $row): ?>
                        <?php
                            $st = getStatusStok((int) $row['stok'], (int) $row['stok_minimum']);
                            $ex = getStatusKedaluwarsa($row['tanggal_kedaluwarsa']);
                            $rowClass = '';
                            if ($ex['key'] === 'expired') {
                                $rowClass = 'row-expired';
                            } elseif ($st['key'] === 'habis') {
                                $rowClass = 'row-habis';
                            }
                            $searchBlob = implode(' ', [
                                $row['kode_obat'], $row['nama_obat'], $row['nama_generik'],
                                $row['kategori_nama'], $row['golongan'], $row['bentuk'],
                                $row['produsen'], $row['lokasi_rak'],
                                $row['nama_rs'] ?? '', $row['nama_ruangan'] ?? '',
                            ]);
                        ?>
                        <tr class="<?= $rowClass ?>" data-search="<?= e($searchBlob) ?>">
                            <td>
                                <span class="code-chip"><?= e($row['kode_obat']) ?></span>
                                <?php if ($row['lokasi_rak'] !== ''): ?>
                                    <div class="med-meta"><?= e($row['lokasi_rak']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="med-name">
                                    <?= e($row['nama_obat']) ?>
                                </a>
                                <div class="med-meta">
                                    <?= e($row['nama_generik'] !== '' ? $row['nama_generik'] . ' • ' : '') ?>
                                    <?= e($row['bentuk']) ?><?= $row['dosis'] !== '' ? ' ' . e($row['dosis']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <span class="cat-pill">
                                    <span class="cat-dot" style="background: <?= e($row['kategori_warna']) ?>;"></span>
                                    <?= e($row['kategori_nama']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($row['nama_ruangan'])): ?>
                                    <div style="font-weight:600; font-size:12.5px; color:var(--text);">
                                        <?= e($row['nama_ruangan']) ?>
                                    </div>
                                    <div class="med-meta">
                                        <?= e($row['nama_rs'] ?? '') ?>
                                        <?= !empty($row['lantai']) ? ' • ' . e($row['lantai']) : '' ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:12px;">Belum diatur</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="gol-badge <?= e(getGolonganBadgeClass($row['golongan'])) ?>">
                                    <?= e($row['golongan']) ?>
                                </span>
                            </td>
                            <td class="text-right nowrap">
                                <strong><?= e(formatRupiah((int) $row['harga'])) ?></strong>
                                <div class="med-meta">/ <?= e($row['satuan']) ?></div>
                            </td>
                            <td class="text-center nowrap">
                                <div class="stock-control">
                                    <button
                                        type="button"
                                        class="stock-btn"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-delta="-1"
                                        title="Kurangi 1 stok"
                                        aria-label="Kurangi stok <?= e($row['nama_obat']) ?>"
                                        <?= (int) $row['stok'] <= 0 ? 'disabled' : '' ?>
                                    ><?= icon('minus', 13) ?></button>
                                    <span class="stock-num"><?= (int) $row['stok'] ?></span>
                                    <button
                                        type="button"
                                        class="stock-btn"
                                        data-id="<?= (int) $row['id'] ?>"
                                        data-delta="1"
                                        title="Tambah 1 stok"
                                        aria-label="Tambah stok <?= e($row['nama_obat']) ?>"
                                    ><?= icon('plus', 13) ?></button>
                                </div>
                                <div class="med-meta"><?= e($row['satuan']) ?> (min <?= (int) $row['stok_minimum'] ?>)</div>
                            </td>
                            <td>
                                <span class="badge <?= e($st['class']) ?>" data-stock-badge><?= e($st['label']) ?></span>
                            </td>
                            <td class="nowrap">
                                <div class="exp-stack">
                                    <span><?= e(formatTanggalIndo($row['tanggal_kedaluwarsa'])) ?></span>
                                    <?php if ($ex['key'] !== 'aman'): ?>
                                        <span class="badge <?= e($ex['class']) ?>"><?= e($ex['label']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-center no-print nowrap">
                                <div class="action-group">
                                    <a href="detail.php?id=<?= (int) $row['id'] ?>" class="action-btn" title="Lihat detail">
                                        <?= icon('eye', 15) ?>
                                    </a>
                                    <a href="edit.php?id=<?= (int) $row['id'] ?>" class="action-btn" title="Edit obat">
                                        <?= icon('edit', 15) ?>
                                    </a>
                                    <form
                                        method="POST"
                                        action="hapus.php"
                                        style="display:inline;"
                                        data-confirm-title="Hapus Data Obat"
                                        data-confirm="Hapus obat '<?= e($row['nama_obat']) ?>' (<?= e($row['kode_obat']) ?>) dari daftar?"
                                    >
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="action-btn danger" title="Hapus obat">
                                            <?= icon('trash', 15) ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination no-print">
            <div class="pagination-info">
                Menampilkan <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> dari <?= $totalRows ?> obat
            </div>
            <div class="pagination-links">
                <a class="page-link <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e(buildQueryUrl('obat.php', ['page' => $page - 1])) ?>">&lsaquo;</a>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a class="page-link <?= $p === $page ? 'active' : '' ?>" href="<?= e(buildQueryUrl('obat.php', ['page' => $p])) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <a class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= e(buildQueryUrl('obat.php', ['page' => $page + 1])) ?>">&rsaquo;</a>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
