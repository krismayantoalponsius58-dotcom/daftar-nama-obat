<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$errors = [];

$hospitals = $pdo->query('SELECT id, kode_rs, nama_rs FROM rumah_sakit ORDER BY nama_rs ASC')->fetchAll();
$validRsIds = array_map(static fn($r) => (int) $r['id'], $hospitals);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('ruangan.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $rsId = (int) ($_POST['rumah_sakit_id'] ?? 0);
        $kode = trim((string) ($_POST['kode_ruangan'] ?? ''));
        $nama = trim((string) ($_POST['nama_ruangan'] ?? ''));
        $lantai = trim((string) ($_POST['lantai'] ?? ''));
        $jenis = trim((string) ($_POST['jenis_ruangan'] ?? 'Gudang Farmasi'));
        $pj = trim((string) ($_POST['penanggung_jawab'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if (!in_array($rsId, $validRsIds, true)) {
            $errors[] = 'Pilih rumah sakit yang valid.';
        }
        if ($kode === '') {
            $errors[] = 'Kode ruangan wajib diisi.';
        } else {
            $sql = $action === 'create'
                ? 'SELECT COUNT(*) FROM ruangan WHERE rumah_sakit_id = :rs_id AND LOWER(kode_ruangan) = LOWER(:kode)'
                : 'SELECT COUNT(*) FROM ruangan WHERE rumah_sakit_id = :rs_id AND LOWER(kode_ruangan) = LOWER(:kode) AND id != :id';
            $chk = $pdo->prepare($sql);
            $params = [':rs_id' => $rsId, ':kode' => $kode];
            if ($action === 'update') {
                $params[':id'] = $id;
            }
            $chk->execute($params);
            if ((int) $chk->fetchColumn() > 0) {
                $errors[] = 'Kode ruangan tersebut sudah ada di rumah sakit yang dipilih.';
            }
        }
        if ($nama === '') {
            $errors[] = 'Nama ruangan wajib diisi.';
        }
        if (!in_array($jenis, getJenisRuanganOptions(), true)) {
            $errors[] = 'Jenis ruangan tidak valid.';
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $pdo->prepare(<<<'SQL'
                    INSERT INTO ruangan (rumah_sakit_id, kode_ruangan, nama_ruangan, lantai, jenis_ruangan, penanggung_jawab, keterangan)
                    VALUES (:rs_id, :kode, :nama, :lantai, :jenis, :pj, :ket)
                SQL);
                $stmt->execute([
                    ':rs_id'  => $rsId,
                    ':kode'   => $kode,
                    ':nama'   => $nama,
                    ':lantai' => $lantai,
                    ':jenis'  => $jenis,
                    ':pj'     => $pj,
                    ':ket'    => $keterangan,
                ]);
                setFlash('success', "Ruangan \"{$nama}\" berhasil ditambahkan.");
            } else {
                $stmt = $pdo->prepare(<<<'SQL'
                    UPDATE ruangan SET
                        rumah_sakit_id = :rs_id,
                        kode_ruangan = :kode,
                        nama_ruangan = :nama,
                        lantai = :lantai,
                        jenis_ruangan = :jenis,
                        penanggung_jawab = :pj,
                        keterangan = :ket
                    WHERE id = :id
                SQL);
                $stmt->execute([
                    ':rs_id'  => $rsId,
                    ':kode'   => $kode,
                    ':nama'   => $nama,
                    ':lantai' => $lantai,
                    ':jenis'  => $jenis,
                    ':pj'     => $pj,
                    ':ket'    => $keterangan,
                    ':id'     => $id,
                ]);
                setFlash('success', "Data ruangan \"{$nama}\" berhasil diperbarui.");
            }
            redirect('ruangan.php' . ($rsId > 0 ? '?rs=' . $rsId : ''));
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM obat WHERE ruangan_id = :id');
        $cntStmt->execute([':id' => $id]);
        $usedCount = (int) $cntStmt->fetchColumn();

        if ($usedCount > 0) {
            setFlash('error', "Ruangan tidak bisa dihapus karena masih menyimpan {$usedCount} data obat. Pindahkan obatnya terlebih dahulu.");
        } else {
            $del = $pdo->prepare('DELETE FROM ruangan WHERE id = :id');
            $del->execute([':id' => $id]);
            setFlash('success', 'Ruangan berhasil dihapus.');
        }
        $backRs = (int) ($_POST['back_rs'] ?? 0);
        redirect('ruangan.php' . ($backRs > 0 ? '?rs=' . $backRs : ''));
    }
}

$filterRs = (int) ($_GET['rs'] ?? 0);
$filterJenis = trim((string) ($_GET['jenis'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM ruangan WHERE id = :id');
    $st->execute([':id' => $editId]);
    $editing = $st->fetch() ?: null;
}

$where = [];
$params = [];

if ($filterRs > 0) {
    $where[] = 'r.rumah_sakit_id = :rs_id';
    $params[':rs_id'] = $filterRs;
}
if ($filterJenis !== '' && in_array($filterJenis, getJenisRuanganOptions(), true)) {
    $where[] = 'r.jenis_ruangan = :jenis';
    $params[':jenis'] = $filterJenis;
}
if ($q !== '') {
    $where[] = '(r.nama_ruangan LIKE :q1 OR r.kode_ruangan LIKE :q2 OR r.penanggung_jawab LIKE :q3 OR rs.nama_rs LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("
    SELECT
        r.*,
        rs.kode_rs,
        rs.nama_rs,
        COUNT(o.id) AS jumlah_obat,
        COALESCE(SUM(o.stok), 0) AS total_unit
    FROM ruangan r
    JOIN rumah_sakit rs ON rs.id = r.rumah_sakit_id
    LEFT JOIN obat o ON o.ruangan_id = r.id
    $whereSql
    GROUP BY r.id
    ORDER BY rs.nama_rs ASC, r.nama_ruangan ASC
");
$stmt->execute($params);
$rooms = $stmt->fetchAll();

$selectedFormRs = $editing ? (int) $editing['rumah_sakit_id'] : ($filterRs > 0 ? $filterRs : (int) ($hospitals[0]['id'] ?? 0));

$pageTitle = 'Manajemen Ruangan';
$pageSubtitle = 'Atur ruangan, depo, apotek, dan gudang obat pada setiap rumah sakit';
$activeNav = 'ruangan';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error">
        <span><?= e($err) ?></span>
        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
    </div>
<?php endforeach; ?>

<?php if (empty($hospitals)): ?>
    <div class="alert alert-warning">
        <span>Belum ada rumah sakit terdaftar. Silakan <a href="rumah_sakit.php"><strong>tambah rumah sakit terlebih dahulu</strong></a> sebelum membuat ruangan.</span>
    </div>
<?php endif; ?>

<div class="grid-2" style="grid-template-columns: 1fr 1.85fr;">
    <!-- Form Tambah / Edit Ruangan -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= icon($editing ? 'edit' : 'plus', 18) ?>
                <?= $editing ? 'Edit Ruangan' : 'Tambah Ruangan' ?>
            </h2>
            <?php if ($editing): ?>
                <a href="ruangan.php<?= $filterRs > 0 ? '?rs=' . $filterRs : '' ?>" class="btn btn-ghost btn-xs">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="ruangan.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                <?php endif; ?>

                <div class="form-group" style="margin-bottom:13px;">
                    <label for="rumah_sakit_id">Rumah Sakit <span class="req">*</span></label>
                    <select id="rumah_sakit_id" name="rumah_sakit_id" class="form-control" required <?= empty($hospitals) ? 'disabled' : '' ?>>
                        <?php foreach ($hospitals as $rs): ?>
                            <option value="<?= (int) $rs['id'] ?>" <?= $selectedFormRs === (int) $rs['id'] ? 'selected' : '' ?>>
                                <?= e($rs['kode_rs']) ?> — <?= e($rs['nama_rs']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grid" style="gap:12px; margin-bottom:13px;">
                    <div class="form-group">
                        <label for="kode_ruangan">Kode Ruangan <span class="req">*</span></label>
                        <input
                            type="text"
                            id="kode_ruangan"
                            name="kode_ruangan"
                            class="form-control"
                            required
                            placeholder="Contoh: APT-01"
                            value="<?= e($editing['kode_ruangan'] ?? '') ?>"
                        >
                    </div>
                    <div class="form-group">
                        <label for="lantai">Lantai / Gedung</label>
                        <input
                            type="text"
                            id="lantai"
                            name="lantai"
                            class="form-control"
                            placeholder="Contoh: Lt. 2"
                            value="<?= e($editing['lantai'] ?? '') ?>"
                        >
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label for="nama_ruangan">Nama Ruangan <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_ruangan"
                        name="nama_ruangan"
                        class="form-control"
                        required
                        placeholder="Contoh: Depo Farmasi IGD"
                        value="<?= e($editing['nama_ruangan'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label for="jenis_ruangan">Jenis Ruangan <span class="req">*</span></label>
                    <select id="jenis_ruangan" name="jenis_ruangan" class="form-control" required>
                        <?php foreach (getJenisRuanganOptions() as $j): ?>
                            <option value="<?= e($j) ?>" <?= ($editing['jenis_ruangan'] ?? 'Gudang Farmasi') === $j ? 'selected' : '' ?>>
                                <?= e($j) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom:13px;">
                    <label for="penanggung_jawab">Penanggung Jawab</label>
                    <input
                        type="text"
                        id="penanggung_jawab"
                        name="penanggung_jawab"
                        class="form-control"
                        placeholder="Contoh: apt. Rina Wulandari"
                        value="<?= e($editing['penanggung_jawab'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:18px;">
                    <label for="keterangan">Keterangan</label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        class="form-control"
                        placeholder="Fungsi ruangan, jam layanan, atau catatan suhu penyimpanan..."
                    ><?= e($editing['keterangan'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;" <?= empty($hospitals) ? 'disabled' : '' ?>>
                    <?= icon('check', 16) ?> <?= $editing ? 'Simpan Perubahan' : 'Tambahkan Ruangan' ?>
                </button>
            </form>
        </div>
    </section>

    <!-- Daftar Ruangan & Filter -->
    <div>
        <section class="card no-print">
            <div class="card-body">
                <form method="GET" action="ruangan.php" class="filter-bar">
                    <div class="search-box">
                        <?= icon('search', 16) ?>
                        <input type="text" name="q" class="form-control" placeholder="Cari kode, nama ruangan, PJ, atau rumah sakit..." value="<?= e($q) ?>">
                    </div>
                    <select name="rs" class="form-control filter-select" aria-label="Filter rumah sakit">
                        <option value="">Semua Rumah Sakit</option>
                        <?php foreach ($hospitals as $rs): ?>
                            <option value="<?= (int) $rs['id'] ?>" <?= $filterRs === (int) $rs['id'] ? 'selected' : '' ?>>
                                <?= e($rs['nama_rs']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="jenis" class="form-control filter-select" aria-label="Filter jenis ruangan">
                        <option value="">Semua Jenis</option>
                        <?php foreach (getJenisRuanganOptions() as $j): ?>
                            <option value="<?= e($j) ?>" <?= $filterJenis === $j ? 'selected' : '' ?>>
                                <?= e($j) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm"><?= icon('filter', 14) ?> Filter</button>
                    <?php if ($filterRs > 0 || $filterJenis !== '' || $q !== ''): ?>
                        <a href="ruangan.php" class="btn btn-ghost btn-sm">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title"><?= icon('door', 18) ?> Daftar Ruangan (<?= count($rooms) ?>)</h2>
                <a href="rumah_sakit.php" class="btn btn-secondary btn-sm"><?= icon('hospital', 15) ?> Kelola RS</a>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Ruangan</th>
                            <th>Rumah Sakit</th>
                            <th>Jenis</th>
                            <th class="text-center">Obat / Unit</th>
                            <th class="text-center no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rooms)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted" style="padding:30px;">
                                    Tidak ada ruangan ditemukan.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rooms as $room): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:7px; flex-wrap:wrap;">
                                            <span class="code-chip"><?= e($room['kode_ruangan']) ?></span>
                                            <a href="obat.php?ruangan=<?= (int) $room['id'] ?>" class="med-name"><?= e($room['nama_ruangan']) ?></a>
                                        </div>
                                        <div class="med-meta">
                                            <?= $room['lantai'] !== '' ? e($room['lantai']) : 'Lantai -' ?>
                                            <?= $room['penanggung_jawab'] !== '' ? ' &bull; PJ: ' . e($room['penanggung_jawab']) : '' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight:600; font-size:13px;"><?= e($room['nama_rs']) ?></div>
                                        <div class="med-meta"><?= e($room['kode_rs']) ?></div>
                                    </td>
                                    <td>
                                        <span class="room-badge <?= e(getJenisRuanganBadgeClass($room['jenis_ruangan'])) ?>">
                                            <?= e($room['jenis_ruangan']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center nowrap">
                                        <a href="obat.php?ruangan=<?= (int) $room['id'] ?>" style="color:var(--text);">
                                            <strong><?= (int) $room['jumlah_obat'] ?></strong> item
                                        </a>
                                        <div class="med-meta"><?= number_format((int) $room['total_unit'], 0, ',', '.') ?> unit</div>
                                    </td>
                                    <td class="text-center no-print nowrap">
                                        <div class="action-group">
                                            <a href="obat.php?ruangan=<?= (int) $room['id'] ?>" class="action-btn" title="Lihat obat di ruangan ini">
                                                <?= icon('eye', 15) ?>
                                            </a>
                                            <a href="ruangan.php?edit=<?= (int) $room['id'] ?><?= $filterRs > 0 ? '&rs=' . $filterRs : '' ?>" class="action-btn" title="Edit ruangan">
                                                <?= icon('edit', 15) ?>
                                            </a>
                                            <?php if ((int) $room['jumlah_obat'] === 0): ?>
                                                <form
                                                    method="POST"
                                                    action="ruangan.php"
                                                    style="display:inline;"
                                                    data-confirm-title="Hapus Ruangan"
                                                    data-confirm="Hapus ruangan '<?= e($room['nama_ruangan']) ?>' dari <?= e($room['nama_rs']) ?>?"
                                                >
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
                                                    <input type="hidden" name="back_rs" value="<?= $filterRs ?>">
                                                    <button type="submit" class="action-btn danger" title="Hapus ruangan">
                                                        <?= icon('trash', 15) ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="action-btn" style="opacity:0.35; cursor:not-allowed;" title="Masih berisi <?= (int) $room['jumlah_obat'] ?> obat">
                                                    <?= icon('trash', 15) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
