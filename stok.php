<?php
/**
 * Endpoint JSON untuk memperbarui stok obat dengan cepat (+1 / -1) dari tabel.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Token CSRF tidak valid. Muat ulang halaman.']);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$delta = (int) ($_POST['delta'] ?? 0);

if ($id <= 0 || $delta === 0 || abs($delta) > 100) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Parameter perubahan stok tidak valid.']);
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, nama_obat, stok, stok_minimum FROM obat WHERE id = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Obat tidak ditemukan.']);
    exit;
}

$newStok = max(0, (int) $row['stok'] + $delta);

$upd = $pdo->prepare("UPDATE obat SET stok = :stok, updated_at = datetime('now', 'localtime') WHERE id = :id");
$upd->execute([':stok' => $newStok, ':id' => $id]);

$status = getStatusStok($newStok, (int) $row['stok_minimum']);

echo json_encode([
    'ok'        => true,
    'id'        => $id,
    'nama_obat' => $row['nama_obat'],
    'stok'      => $newStok,
    'status'    => $status,
]);
