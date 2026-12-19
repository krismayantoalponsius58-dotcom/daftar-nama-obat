<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT o.*, r.rumah_sakit_id AS current_rs_id
    FROM obat o
    LEFT JOIN ruangan r ON r.id = o.ruangan_id
    WHERE o.id = :id
');
$stmt->execute([':id' => $id]);
$existing = $stmt->fetch();

if (!$existing) {
    setFlash('error', 'Data obat tidak ditemukan.');
    redirect('obat.php');
}

$categories = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
$hospitals = $pdo->query('SELECT id, kode_rs, nama_rs FROM rumah_sakit ORDER BY nama_rs ASC')->fetchAll();
$allRooms = $pdo->query('SELECT id, rumah_sakit_id, kode_ruangan, nama_ruangan FROM ruangan ORDER BY nama_ruangan ASC')->fetchAll();

$form = [
    'kode_obat'           => (string) $existing['kode_obat'],
    'nama_obat'           => (string) $existing['nama_obat'],
    'nama_generik'        => (string) $existing['nama_generik'],
    'kategori_id'         => (string) $existing['kategori_id'],
    'rumah_sakit_id'      => (string) ($existing['current_rs_id'] ?? ''),
    'ruangan_id'          => (string) ($existing['ruangan_id'] ?? ''),
    'bentuk'              => (string) $existing['bentuk'],
    'satuan'              => (string) $existing['satuan'],
    'dosis'               => (string) $existing['dosis'],
    'stok'                => (string) $existing['stok'],
    'stok_minimum'        => (string) $existing['stok_minimum'],
    'harga'               => $existing['harga'] > 0 ? number_format((int) $existing['harga'], 0, ',', '.') : '0',
    'tanggal_kedaluwarsa' => (string) ($existing['tanggal_kedaluwarsa'] ?? ''),
    'produsen'            => (string) $existing['produsen'],
    'lokasi_rak'          => (string) $existing['lokasi_rak'],
    'golongan'            => (string) $existing['golongan'],
    'catatan'             => (string) $existing['catatan'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect('edit.php?id=' . $id);
    }

    foreach ($form as $k => $_) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $stok = filter_var($form['stok'], FILTER_VALIDATE_INT);
    $stokMin = filter_var($form['stok_minimum'], FILTER_VALIDATE_INT);
    $harga = parseRupiah($form['harga']);
    $kategoriId = (int) $form['kategori_id'];

    if ($form['kode_obat'] === '') {
        $errors['kode_obat'] = 'Kode obat wajib diisi.';
    } else {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM obat WHERE kode_obat = :kode AND id != :id');
        $chk->execute([':kode' => $form['kode_obat'], ':id' => $id]);
        if ((int) $chk->fetchColumn() > 0) {
            $errors['kode_obat'] = 'Kode obat sudah dipakai oleh obat lain.';
        }
    }

    if ($form['nama_obat'] === '') {
        $errors['nama_obat'] = 'Nama obat wajib diisi.';
    }

    $validCatIds = array_map(static fn($c) => (int) $c['id'], $categories);
    if (!in_array($kategoriId, $validCatIds, true)) {
        $errors['kategori_id'] = 'Pilih kategori obat yang valid.';
    }

    $ruanganId = $form['ruangan_id'] !== '' ? (int) $form['ruangan_id'] : null;
    if ($ruanganId !== null) {
        $validRoomIds = array_map(static fn($rm) => (int) $rm['id'], $allRooms);
        if (!in_array($ruanganId, $validRoomIds, true)) {
            $errors['ruangan_id'] = 'Ruangan yang dipilih tidak valid.';
        }
    }

    if (!in_array($form['bentuk'], getBentukOptions(), true)) {
        $errors['bentuk'] = 'Bentuk sediaan tidak valid.';
    }
    if (!in_array($form['satuan'], getSatuanOptions(), true)) {
        $errors['satuan'] = 'Satuan tidak valid.';
    }
    if (!in_array($form['golongan'], getGolonganOptions(), true)) {
        $errors['golongan'] = 'Golongan obat tidak valid.';
    }

    if ($stok === false || $stok < 0) {
        $errors['stok'] = 'Stok harus berupa angka 0 atau lebih.';
    }
    if ($stokMin === false || $stokMin < 0) {
        $errors['stok_minimum'] = 'Stok minimum harus berupa angka 0 atau lebih.';
    }

    if ($form['tanggal_kedaluwarsa'] !== '') {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $form['tanggal_kedaluwarsa']);
        if (!$d || $d->format('Y-m-d') !== $form['tanggal_kedaluwarsa']) {
            $errors['tanggal_kedaluwarsa'] = 'Format tanggal kedaluwarsa tidak valid.';
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare(<<<'SQL'
            UPDATE obat SET
                kode_obat = :kode_obat,
                nama_obat = :nama_obat,
                nama_generik = :nama_generik,
                kategori_id = :kategori_id,
                ruangan_id = :ruangan_id,
                bentuk = :bentuk,
                satuan = :satuan,
                dosis = :dosis,
                stok = :stok,
                stok_minimum = :stok_minimum,
                harga = :harga,
                tanggal_kedaluwarsa = :tanggal_kedaluwarsa,
                produsen = :produsen,
                lokasi_rak = :lokasi_rak,
                golongan = :golongan,
                catatan = :catatan,
                updated_at = datetime('now', 'localtime')
            WHERE id = :id
        SQL);
        $upd->execute([
            ':kode_obat'           => $form['kode_obat'],
            ':nama_obat'           => $form['nama_obat'],
            ':nama_generik'        => $form['nama_generik'],
            ':kategori_id'         => $kategoriId,
            ':ruangan_id'          => $ruanganId,
            ':bentuk'              => $form['bentuk'],
            ':satuan'              => $form['satuan'],
            ':dosis'               => $form['dosis'],
            ':stok'                => (int) $stok,
            ':stok_minimum'        => (int) $stokMin,
            ':harga'               => $harga,
            ':tanggal_kedaluwarsa' => $form['tanggal_kedaluwarsa'] !== '' ? $form['tanggal_kedaluwarsa'] : null,
            ':produsen'            => $form['produsen'],
            ':lokasi_rak'          => $form['lokasi_rak'],
            ':golongan'            => $form['golongan'],
            ':catatan'             => $form['catatan'],
            ':id'                  => $id,
        ]);

        setFlash('success', "Perubahan pada \"{$form['nama_obat']}\" berhasil disimpan.");
        redirect('obat.php');
    }
}

$pageTitle = 'Edit Data Obat';
$pageSubtitle = $existing['kode_obat'] . ' — ' . $existing['nama_obat'];
$activeNav = 'obat';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?= icon('edit', 18) ?> Ubah Informasi Obat</h2>
        <div style="display:flex; gap:8px;">
            <a href="detail.php?id=<?= $id ?>" class="btn btn-secondary btn-sm"><?= icon('eye', 15) ?> Detail</a>
            <a href="obat.php" class="btn btn-ghost btn-sm"><?= icon('arrow-left', 15) ?> Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" action="edit.php?id=<?= $id ?>" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">

            <div class="form-section-title">Identitas Obat</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_obat">Kode Obat <span class="req">*</span></label>
                    <input type="text" id="kode_obat" name="kode_obat" class="form-control" value="<?= e($form['kode_obat']) ?>" required>
                    <?php if (isset($errors['kode_obat'])): ?><span class="form-error"><?= e($errors['kode_obat']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="kategori_id">Kategori <span class="req">*</span></label>
                    <select id="kategori_id" name="kategori_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (string) $cat['id'] === $form['kategori_id'] ? 'selected' : '' ?>>
                                <?= e($cat['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['kategori_id'])): ?><span class="form-error"><?= e($errors['kategori_id']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nama_obat">Nama Obat <span class="req">*</span></label>
                    <input type="text" id="nama_obat" name="nama_obat" class="form-control" value="<?= e($form['nama_obat']) ?>" required>
                    <?php if (isset($errors['nama_obat'])): ?><span class="form-error"><?= e($errors['nama_obat']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="nama_generik">Nama Generik / Zat Aktif</label>
                    <input type="text" id="nama_generik" name="nama_generik" class="form-control" value="<?= e($form['nama_generik']) ?>">
                </div>
            </div>

            <div class="form-section-title">Sediaan &amp; Golongan</div>
            <div class="form-grid-3">
                <div class="form-group">
                    <label for="bentuk">Bentuk Sediaan <span class="req">*</span></label>
                    <select id="bentuk" name="bentuk" class="form-control" required>
                        <?php foreach (getBentukOptions() as $b): ?>
                            <option value="<?= e($b) ?>" <?= $form['bentuk'] === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['bentuk'])): ?><span class="form-error"><?= e($errors['bentuk']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="satuan">Satuan Kemasan <span class="req">*</span></label>
                    <select id="satuan" name="satuan" class="form-control" required>
                        <?php foreach (getSatuanOptions() as $s): ?>
                            <option value="<?= e($s) ?>" <?= $form['satuan'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['satuan'])): ?><span class="form-error"><?= e($errors['satuan']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="dosis">Dosis / Ukuran</label>
                    <input type="text" id="dosis" name="dosis" class="form-control" value="<?= e($form['dosis']) ?>">
                </div>

                <div class="form-group">
                    <label for="golongan">Golongan Obat <span class="req">*</span></label>
                    <select id="golongan" name="golongan" class="form-control" required>
                        <?php foreach (getGolonganOptions() as $g): ?>
                            <option value="<?= e($g) ?>" <?= $form['golongan'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['golongan'])): ?><span class="form-error"><?= e($errors['golongan']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="produsen">Produsen / Pabrikan</label>
                    <input type="text" id="produsen" name="produsen" class="form-control" value="<?= e($form['produsen']) ?>">
                </div>

                <div class="form-group">
                    <label for="lokasi_rak">Lokasi Rak / Lemari</label>
                    <input type="text" id="lokasi_rak" name="lokasi_rak" class="form-control" value="<?= e($form['lokasi_rak']) ?>">
                </div>
            </div>

            <div class="form-section-title">Lokasi Rumah Sakit &amp; Ruangan</div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="rumah_sakit_id">Rumah Sakit</label>
                    <select id="rumah_sakit_id" name="rumah_sakit_id" data-rs-select="ruangan_id" class="form-control">
                        <option value="">-- Pilih Rumah Sakit --</option>
                        <?php foreach ($hospitals as $rs): ?>
                            <option value="<?= (int) $rs['id'] ?>" <?= (string) $rs['id'] === $form['rumah_sakit_id'] ? 'selected' : '' ?>>
                                <?= e($rs['nama_rs']) ?> (<?= e($rs['kode_rs']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-hint">Memilih rumah sakit akan menyaring daftar ruangan di samping.</span>
                </div>

                <div class="form-group">
                    <label for="ruangan_id">Ruangan / Depo / Apotek</label>
                    <select id="ruangan_id" name="ruangan_id" class="form-control">
                        <option value="">-- Belum Ditempatkan --</option>
                        <?php foreach ($allRooms as $rm): ?>
                            <option value="<?= (int) $rm['id'] ?>" data-rs-id="<?= (int) $rm['rumah_sakit_id'] ?>" <?= (string) $rm['id'] === $form['ruangan_id'] ? 'selected' : '' ?>>
                                <?= e($rm['nama_ruangan']) ?> (<?= e($rm['kode_ruangan']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['ruangan_id'])): ?><span class="form-error"><?= e($errors['ruangan_id']) ?></span><?php endif; ?>
                </div>
            </div>

            <div class="form-section-title">Stok, Harga &amp; Kedaluwarsa</div>
            <div class="form-grid-3">
                <div class="form-group">
                    <label for="stok">Jumlah Stok Tersedia <span class="req">*</span></label>
                    <input type="number" id="stok" name="stok" min="0" class="form-control" value="<?= e($form['stok']) ?>" required>
                    <div><span id="statusPreview" class="badge badge-success">Status: Tersedia</span></div>
                    <?php if (isset($errors['stok'])): ?><span class="form-error"><?= e($errors['stok']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="stok_minimum">Batas Stok Minimum <span class="req">*</span></label>
                    <input type="number" id="stok_minimum" name="stok_minimum" min="0" class="form-control" value="<?= e($form['stok_minimum']) ?>" required>
                    <?php if (isset($errors['stok_minimum'])): ?><span class="form-error"><?= e($errors['stok_minimum']) ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="harga">Harga Satuan (Rp)</label>
                    <div class="input-prefix-wrap">
                        <span class="input-prefix">Rp</span>
                        <input type="text" id="harga" name="harga" inputmode="numeric" data-rupiah class="form-control" value="<?= e($form['harga']) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="tanggal_kedaluwarsa">Tanggal Kedaluwarsa</label>
                    <input type="date" id="tanggal_kedaluwarsa" name="tanggal_kedaluwarsa" class="form-control" value="<?= e($form['tanggal_kedaluwarsa']) ?>">
                    <?php if (isset($errors['tanggal_kedaluwarsa'])): ?><span class="form-error"><?= e($errors['tanggal_kedaluwarsa']) ?></span><?php endif; ?>
                </div>

                <div class="form-group span-2">
                    <label for="catatan">Catatan / Aturan Pakai</label>
                    <textarea id="catatan" name="catatan" class="form-control"><?= e($form['catatan']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a href="obat.php" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
