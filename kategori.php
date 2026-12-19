<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$errors = [];

// Handle POST: tambah / edit / hapus kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Token keamanan tidak valid.');
        redirect('kategori.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $warna = trim((string) ($_POST['warna'] ?? '#0f766e'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $warna)) {
            $warna = '#0f766e';
        }

        if ($nama === '') {
            $errors[] = 'Nama kategori wajib diisi.';
        } else {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE LOWER(nama) = LOWER(:nama)');
            $chk->execute([':nama' => $nama]);
            if ((int) $chk->fetchColumn() > 0) {
                $errors[] = 'Kategori dengan nama tersebut sudah ada.';
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('INSERT INTO kategori (nama, deskripsi, warna) VALUES (:nama, :deskripsi, :warna)');
            $stmt->execute([':nama' => $nama, ':deskripsi' => $deskripsi, ':warna' => $warna]);
            setFlash('success', "Kategori \"{$nama}\" berhasil ditambahkan.");
            redirect('kategori.php');
        }
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $warna = trim((string) ($_POST['warna'] ?? '#0f766e'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $warna)) {
            $warna = '#0f766e';
        }

        if ($nama === '') {
            $errors[] = 'Nama kategori wajib diisi.';
        } else {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE LOWER(nama) = LOWER(:nama) AND id != :id');
            $chk->execute([':nama' => $nama, ':id' => $id]);
            if ((int) $chk->fetchColumn() > 0) {
                $errors[] = 'Nama kategori sudah digunakan oleh kategori lain.';
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('UPDATE kategori SET nama = :nama, deskripsi = :deskripsi, warna = :warna WHERE id = :id');
            $stmt->execute([':nama' => $nama, ':deskripsi' => $deskripsi, ':warna' => $warna, ':id' => $id]);
            setFlash('success', "Kategori \"{$nama}\" berhasil diperbarui.");
            redirect('kategori.php');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM obat WHERE kategori_id = :id');
        $cntStmt->execute([':id' => $id]);
        $usedCount = (int) $cntStmt->fetchColumn();

        if ($usedCount > 0) {
            setFlash('error', "Kategori tidak bisa dihapus karena masih digunakan oleh {$usedCount} obat.");
        } else {
            $del = $pdo->prepare('DELETE FROM kategori WHERE id = :id');
            $del->execute([':id' => $id]);
            setFlash('success', 'Kategori berhasil dihapus.');
        }
        redirect('kategori.php');
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM kategori WHERE id = :id');
    $st->execute([':id' => $editId]);
    $editing = $st->fetch() ?: null;
}

$categories = $pdo->query("
    SELECT k.*, COUNT(o.id) AS jumlah_obat, COALESCE(SUM(o.stok), 0) AS total_stok
    FROM kategori k
    LEFT JOIN obat o ON o.kategori_id = k.id
    GROUP BY k.id
    ORDER BY k.nama ASC
")->fetchAll();

$pageTitle = 'Kategori Obat';
$pageSubtitle = 'Kelompokkan obat berdasarkan fungsi atau jenisnya';
$activeNav = 'kategori';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-error">
        <span><?= e($err) ?></span>
        <button type="button" class="alert-close" aria-label="Tutup">&times;</button>
    </div>
<?php endforeach; ?>

<div class="grid-2" style="grid-template-columns: 1fr 1.6fr;">
    <!-- Form Tambah / Edit -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">
                <?= icon($editing ? 'edit' : 'plus', 18) ?>
                <?= $editing ? 'Edit Kategori' : 'Tambah Kategori' ?>
            </h2>
            <?php if ($editing): ?>
                <a href="kategori.php" class="btn btn-ghost btn-xs">Batal</a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="POST" action="kategori.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
                <?php endif; ?>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="nama">Nama Kategori <span class="req">*</span></label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        class="form-control"
                        required
                        placeholder="Contoh: Obat Mata"
                        value="<?= e($editing['nama'] ?? '') ?>"
                    >
                </div>

                <div class="form-group" style="margin-bottom:14px;">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        class="form-control"
                        placeholder="Keterangan singkat kategori..."
                    ><?= e($editing['deskripsi'] ?? '') ?></textarea>
                </div>

                <div class="form-group" style="margin-bottom:18px;">
                    <label for="warna">Warna Label</label>
                    <input
                        type="color"
                        id="warna"
                        name="warna"
                        class="form-control color-input"
                        value="<?= e($editing['warna'] ?? '#0f766e') ?>"
                    >
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">
                    <?= icon('check', 16) ?> <?= $editing ? 'Simpan Perubahan' : 'Tambahkan Kategori' ?>
                </button>
            </form>
        </div>
    </section>

    <!-- Daftar Kategori -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title"><?= icon('tag', 18) ?> Daftar Kategori (<?= count($categories) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="text-center">Jumlah Obat</th>
                        <th class="text-center">Total Unit</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="4" class="text-center text-muted">Belum ada kategori.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:9px;">
                                        <span class="cat-dot" style="width:12px; height:12px; background:<?= e($cat['warna']) ?>;"></span>
                                        <div>
                                            <a href="obat.php?kategori=<?= (int) $cat['id'] ?>" class="med-name"><?= e($cat['nama']) ?></a>
                                            <?php if ($cat['deskripsi'] !== ''): ?>
                                                <div class="med-meta"><?= e($cat['deskripsi']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center"><strong><?= (int) $cat['jumlah_obat'] ?></strong></td>
                                <td class="text-center"><?= (int) $cat['total_stok'] ?></td>
                                <td class="text-center nowrap">
                                    <div class="action-group">
                                        <a href="kategori.php?edit=<?= (int) $cat['id'] ?>" class="action-btn" title="Edit kategori">
                                            <?= icon('edit', 15) ?>
                                        </a>
                                        <?php if ((int) $cat['jumlah_obat'] === 0): ?>
                                            <form
                                                method="POST"
                                                action="kategori.php"
                                                style="display:inline;"
                                                data-confirm-title="Hapus Kategori"
                                                data-confirm="Hapus kategori '<?= e($cat['nama']) ?>'?"
                                            >
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                                <button type="submit" class="action-btn danger" title="Hapus kategori">
                                                    <?= icon('trash', 15) ?>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="action-btn" style="opacity:0.35; cursor:not-allowed;" title="Masih digunakan oleh <?= (int) $cat['jumlah_obat'] ?> obat">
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
