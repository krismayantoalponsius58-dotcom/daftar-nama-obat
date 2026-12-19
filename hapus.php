<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('obat.php');
}

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    setFlash('error', 'Token keamanan tidak valid.');
    redirect('obat.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'ID obat tidak valid.');
    redirect('obat.php');
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT nama_obat FROM obat WHERE id = :id');
$stmt->execute([':id' => $id]);
$nama = $stmt->fetchColumn();

if ($nama === false) {
    setFlash('error', 'Data obat tidak ditemukan.');
    redirect('obat.php');
}

$del = $pdo->prepare('DELETE FROM obat WHERE id = :id');
$del->execute([':id' => $id]);

setFlash('success', "Obat \"{$nama}\" telah dihapus dari daftar.");
redirect('obat.php');
