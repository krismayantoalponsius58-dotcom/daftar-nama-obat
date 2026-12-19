<?php
/**
 * Layout header, sidebar navigasi, dan topbar.
 * Variabel opsional sebelum include:
 * - $pageTitle (string)
 * - $pageSubtitle (string)
 * - $activeNav (string): 'dashboard' | 'obat' | 'tambah' | 'kategori'
 */

$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? 'Sistem Pencatatan & Tabel Obat Tersedia';
$activeNav = $activeNav ?? 'dashboard';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="sidebar" id="sidebar" aria-label="Menu navigasi">
        <div class="sidebar-brand">
            <div class="brand-logo" aria-hidden="true">
                <?= icon('pill', 22) ?>
            </div>
            <div class="brand-text">
                <strong>Daftar Obat</strong>
                <span>Inventaris Apotek</span>
            </div>
            <button type="button" class="icon-btn sidebar-close" id="sidebarClose" aria-label="Tutup menu">
                <?= icon('close', 20) ?>
            </button>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-label">Menu Utama</div>
            <a href="index.php" class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <?= icon('dashboard', 18) ?>
                <span>Dashboard</span>
            </a>
            <a href="obat.php" class="nav-link <?= $activeNav === 'obat' ? 'active' : '' ?>">
                <?= icon('table', 18) ?>
                <span>Tabel Obat Tersedia</span>
            </a>
            <a href="tambah.php" class="nav-link <?= $activeNav === 'tambah' ? 'active' : '' ?>">
                <?= icon('plus', 18) ?>
                <span>Tambah Obat</span>
            </a>

            <div class="nav-label">Fasilitas</div>
            <a href="rumah_sakit.php" class="nav-link <?= $activeNav === 'rumah_sakit' ? 'active' : '' ?>">
                <?= icon('hospital', 18) ?>
                <span>Rumah Sakit</span>
            </a>
            <a href="ruangan.php" class="nav-link <?= $activeNav === 'ruangan' ? 'active' : '' ?>">
                <?= icon('door', 18) ?>
                <span>Manajemen Ruangan</span>
            </a>

            <div class="nav-label">Master Data</div>
            <a href="kategori.php" class="nav-link <?= $activeNav === 'kategori' ? 'active' : '' ?>">
                <?= icon('tag', 18) ?>
                <span>Kategori Obat</span>
            </a>
            <a href="export.php" class="nav-link">
                <?= icon('download', 18) ?>
                <span>Export CSV</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-note">
                <span class="dot-live"></span>
                <span>Database SQLite Lokal</span>
            </div>
            <small>100% Offline • PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?></small>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn mobile-menu-btn" id="sidebarToggle" aria-label="Buka menu">
                    <?= icon('menu', 22) ?>
                </button>
                <div>
                    <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    <p class="page-subtitle"><?= e($pageSubtitle) ?></p>
                </div>
            </div>
            <div class="topbar-actions no-print">
                <a href="tambah.php" class="btn btn-primary btn-sm">
                    <?= icon('plus', 16) ?>
                    <span>Tambah Obat</span>
                </a>
            </div>
        </header>

        <main class="content">
            <div class="print-only print-header">
                <h2><?= e(APP_NAME) ?> — <?= e($pageTitle) ?></h2>
                <p>Dicetak pada: <?= e(date('d/m/Y H:i')) ?></p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> no-print" role="alert" data-auto-dismiss="5000">
                    <span class="alert-text"><?= e($flash['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Tutup pesan">&times;</button>
                </div>
            <?php endif; ?>
