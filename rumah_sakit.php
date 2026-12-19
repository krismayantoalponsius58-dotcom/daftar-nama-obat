<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('rumah_sakit.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create' || $action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = trim((string) ($_POST['kode_rs'] ?? ''));
        $nama = trim((string) ($_POST['nama_rs'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $telepon = trim((string) ($_POST['telepon'] ?? ''));
        $keterangan = trim((string) ($_POST['keterangan'] ?? ''));

        if ($kode === '') {
            $errors[] = 'Kode rumah sakit wajib diisi.';
        } else {
            $sql = $action === 'create'
                ? 'SELECT COUNT(*) FROM rumah_sakit WHERE LOWER(kode_rs) = LOWER(:kode)'
                : 'SELECT COUNT(*) FROM rumah_sakit WHERE LOWER(kode_rs) = LOWER(:kode) AND id != :id';
            $chk = $pdo->prepare($sql);
            $params = [':kode' => $kode];
            if ($action === 'update') {
                $params[':id'] = $id;
            }
            $chk->execute($params);
            if ((int) $chk->fetchColumn() > 0) {
                $errors[] = 'Kode rumah sakit sudah digunakan.';
            }
        }

        if ($nama === '') {
            $errors[] = 'Nama rumah sakit wajib diisi.';
        } else {
            $sql = $action === 'create'
                ? 'SELECT COUNT(*) FROM rumah_sakit WHERE LOWER(nama_rs) = LOWER(:nama)'
                : 'SELECT COUNT(*) FROM rumah_sakit WHERE LOWER(nama_rs) = LOWER(:nama) AND id != :id';
            $chk = $pdo->prepare($sql);
            $params = [':nama' => $nama];
            if ($action === 'update') {
                $params[':id'] = $id;
            }
            $chk->execute($params);
            if ((int) $chk->fetchColumn() > 0) {
                $errors[] = 'Nama rumah sakit sudah terdaftar.';
            }
        }

        if (empty($errors)) {
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO rumah_sakit (kode_rs, nama_rs, alamat, telepon, keterangan) VALUES (:kode, :nama, :alamat, :telepon, :ket)');
                $stmt->execute([
                    ':kode'    => $kode,
                    ':nama'    => $nama,
                    ':alamat'  => $alamat,
                    ':telepon' => $telepon,
                    ':ket'     => $keterangan,
                ]);
                setFlash('success', "Rumah sakit \"{$nama}\" berhasil ditambahkan.");
            } else {
                $stmt = $pdo->prepare('UPDATE rumah_sakit SET kode_rs = :kode, nama_rs = :nama, alamat = :alamat, telepon = :telepon, keterangan = :ket WHERE id = :id');
                $stmt->execute([
                    ':kode'    => $kode,
                    ':nama'    => $nama,
                    ':alamat'  => $alamat,
                    ':telepon' => $telepon,
                    ':ket'     => $keterangan,
                    ':id'      => $id,
                ]);
                setFlash('success', "Data rumah sakit \"{$nama}\" berhasil diperbarui.");
            }
            redirect('rumah_sakit.php');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM ruangan WHERE rumah_sakit_id = :id');
        $cntStmt->execute([':id' => $id]);
        $roomCount = (int) $cntStmt->fetchColumn();

        if ($roomCount > 0) {
            setFlash('error', "Rumah sakit tidak bisa dihapus karena masih memiliki {$roomCount} ruangan terdaftar.");
        } else {
            $del = $pdo->prepare('DELETE FROM rumah_sakit WHERE id = :id');
            $del->execute([':id' => $id]);
            setFlash('success', 'Rumah sakit berhasil dihapus.');
        }
        redirect('rumah_sakit.php');
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM rumah_sakit WHERE id = :id');
    $st->execute([':id' => $editId]);
    $editing = $st->fetch() ?: null;
}

$defaultKode = generateNextKodeRS($pdo);

$hospitals = $pdo->query("
    SELECT
        rs.*,
        COUNT(DISTINCT r.id) AS jumlah_ruangan,
        COUNT(DISTINCT o.id) AS jumlah_obat,
        COALESCE(SUM(o.stok), 0) AS total_unit
    FROM rumah_sakit rs
    LEFT JOIN ruangan r ON r.rumah_sakit_id = rs.id
    LEFT JOIN obat o ON o.ruangan_id = r.id
    GROUP BY rs.id
    ORDER BY rs.nama_rs ASC
")->fetchAll();

$pageTitle = 'Data Rumah Sakit';
$pageSubtitle = 'Kelola daftar rumah sakit sebelum mengatur ruangan dan penempatan obat';
$activeNav = 'rumah_sakit';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error">
        <span><?= e($err) ?></span>
        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
    </div>
<?php endforeach; ?>

<div class="grid-2" style="grid-template-columns: 1fr 1.7fr;">
    <!-- Form Tambah / Edit Rumah Sakit -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= icon($editing ? 'edit' : 'plus', 18) ?>
                <?= $editing ? 'Edit Rumah Sakit' : 'Tambah Rumah Sakit' ?>
            </h2>
            <?php if ($editing): ?>
                <a href="rumah_sakit.php" class="btn btn-ghost btn-xs">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="rumah_sakit.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                <?php endif; ?>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="kode_rs">Kode Rumah Sakit <span class="req">*</span></label>
                    <input
                        type="text"
                        id="kode_rs"
                        name="kode_rs"
                        class="form-control"
                        required
                        placeholder="Contoh: RS-004"
                        value="<?= e($editing['kode_rs'] ?? $defaultKode) ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="nama_rs">Nama Rumah Sakit <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama_rs"
                        name="nama_rs"
                        class="form-control"
                        required
                        placeholder="Contoh: RS Sehat Sentosa"
                        value="<?= e($editing['nama_rs'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="alamat">Alamat</label>
                    <input
                        type="text"
                        id="alamat"
                        name="alamat"
                        class="form-control"
                        placeholder="Jl. Contoh No. 123, Kota"
                        value="<?= e($editing['alamat'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="telepon">Telepon</label>
                    <input
                        type="text"
                        id="telepon"
                        name="telepon"
                        class="form-control"
                        placeholder="(021) 5551234"
                        value="<?= e($editing['telepon'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:18px;">
                    <label for="keterangan">Keterangan</label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        class="form-control"
                        placeholder="Tipe rumah sakit atau catatan lainnya..."
                    ><?= e($editing['keterangan'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">
                    <?= icon('check', 16) ?> <?= $editing ? 'Simpan Perubahan' : 'Tambahkan Rumah Sakit' ?>
                </button>
            </form>
        </div>
    </section>

    <!-- Daftar Rumah Sakit -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><?= icon('hospital', 18) ?> Daftar Rumah Sakit (<?= count($hospitals) ?>)</h2>
            <a href="ruangan.php" class="btn btn-secondary btn-sm"><?= icon('door', 15) ?> Kelola Ruangan</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rumah Sakit</th>
                        <th class="text-center">Ruangan</th>
                        <th class="text-center">Obat / Unit</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hospitals)): ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted" style="padding:28px;">
                                Belum ada rumah sakit terdaftar.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($hospitals as $rs): ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <span class="code-chip"><?= e($rs['kode_rs']) ?></span>
                                        <a href="ruangan.php?rs=<?= (int) $rs['id'] ?>" class="med-name"><?= e($rs['nama_rs']) ?></a>
                                    </div>
                                    <div class="med-meta">
                                        <?= e($rs['alamat'] !== '' ? $rs['alamat'] : 'Alamat belum diisi') ?>
                                        <?= $rs['telepon'] !== '' ? ' &bull; ' . e($rs['telepon']) : '' ?>
                                    </div>
                                </td>
                                <td class="text-center nowrap">
                                    <a href="ruangan.php?rs=<?= (int) $rs['id'] ?>" class="badge badge-info">
                                        <?= (int) $rs['jumlah_ruangan'] ?> ruangan
                                    </a>
                                </td>
                                <td class="text-center nowrap">
                                    <a href="obat.php?rumah_sakit=<?= (int) $rs['id'] ?>" style="color:var(--text);">
                                        <strong><?= (int) $rs['jumlah_obat'] ?></strong> item
                                    </a>
                                    <div class="med-meta"><?= number_format((int) $rs['total_unit'], 0, ',', '.') ?> unit</div>
                                </td>
                                <td class="text-center nowrap">
                                    <div class="action-group">
                                        <a href="ruangan.php?rs=<?= (int) $rs['id'] ?>" class="action-btn" title="Kelola ruangan">
                                            <?= icon('door', 15) ?>
                                        </a>
                                        <a href="rumah_sakit.php?edit=<?= (int) $rs['id'] ?>" class="action-btn" title="Edit rumah sakit">
                                            <?= icon('edit', 15) ?>
                                        </a>
                                        <?php if ((int) $rs['jumlah_ruangan'] === 0): ?>
                                            <form
                                                method="POST"
                                                action="rumah_sakit.php"
                                                style="display:inline;"
                                                data-confirm-title="Hapus Rumah Sakit"
                                                data-confirm="Hapus rumah sakit '<?= e($rs['nama_rs']) ?>'?"
                                            >
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $rs['id'] ?>">
                                                <button type="submit" class="action-btn danger" title="Hapus rumah sakit">
                                                    <?= icon('trash', 15) ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="action-btn" style="opacity:0.35; cursor:not-allowed;" title="Masih memiliki <?= (int) $rs['jumlah_ruangan'] ?> ruangan">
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

<?php require __DIR__ . '/includes/footer.php'; ?>
