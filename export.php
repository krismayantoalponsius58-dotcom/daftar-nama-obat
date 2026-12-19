<?php
/**
 * Export daftar obat ke file CSV (UTF-8 BOM, pemisah ';') agar rapi saat dibuka di Excel.
 * Menghormati filter yang sedang aktif di halaman obat.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();

$q = trim((string) ($_GET['q'] ?? ''));
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$rumahSakitId = (int) ($_GET['rumah_sakit'] ?? 0);
$ruanganId = (int) ($_GET['ruangan'] ?? 0);
$golongan = trim((string) ($_GET['golongan'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(o.nama_obat LIKE :q1 OR o.nama_generik LIKE :q2 OR o.kode_obat LIKE :q3 OR o.produsen LIKE :q4 OR o.lokasi_rak LIKE :q5 OR COALESCE(r.nama_ruangan, \'\') LIKE :q6 OR COALESCE(rs.nama_rs, \'\') LIKE :q7)';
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

$stmt = $pdo->prepare("
    SELECT o.*, k.nama AS kategori_nama,
           r.kode_ruangan, r.nama_ruangan, r.lantai, r.jenis_ruangan,
           rs.nama_rs
    FROM obat o
    JOIN kategori k ON k.id = o.kategori_id
    LEFT JOIN ruangan r ON r.id = o.ruangan_id
    LEFT JOIN rumah_sakit rs ON rs.id = r.rumah_sakit_id
    $whereSql
    ORDER BY o.nama_obat ASC
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'daftar-nama-obat-' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
// UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan benar
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Kode Obat',
    'Nama Obat',
    'Nama Generik',
    'Kategori',
    'Golongan',
    'Bentuk',
    'Dosis',
    'Satuan',
    'Stok Tersedia',
    'Stok Minimum',
    'Status Stok',
    'Harga Satuan (Rp)',
    'Nilai Total (Rp)',
    'Tanggal Kedaluwarsa',
    'Status Kedaluwarsa',
    'Produsen',
    'Rumah Sakit',
    'Ruangan',
    'Lantai',
    'Jenis Ruangan',
    'Lokasi Rak',
    'Catatan',
], ';');

foreach ($rows as $row) {
    $st = getStatusStok((int) $row['stok'], (int) $row['stok_minimum']);
    $ex = getStatusKedaluwarsa($row['tanggal_kedaluwarsa']);
    $nilai = (int) $row['stok'] * (int) $row['harga'];

    fputcsv($out, [
        $row['kode_obat'],
        $row['nama_obat'],
        $row['nama_generik'],
        $row['kategori_nama'],
        $row['golongan'],
        $row['bentuk'],
        $row['dosis'],
        $row['satuan'],
        $row['stok'],
        $row['stok_minimum'],
        $st['label'],
        $row['harga'],
        $nilai,
        $row['tanggal_kedaluwarsa'] ?? '',
        $ex['label'],
        $row['produsen'],
        $row['nama_rs'] ?? '',
        $row['nama_ruangan'] ?? '',
        $row['lantai'] ?? '',
        $row['jenis_ruangan'] ?? '',
        $row['lokasi_rak'],
        $row['catatan'],
    ], ';');
}

fclose($out);
exit;
