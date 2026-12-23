<?php
/**
 * includes/header.php
 * Komponen header dokumen HTML5 & navigasi utama FinU — SAVING MONEY.
 * Mengharapkan variabel $pageTitle (opsional) dan $activePage ('index' | 'tambah' | 'rekap').
 */

$pageTitle  = $pageTitle ?? 'FinU — SAVING MONEY | Catatan Keuangan Pribadi';
$activePage = $activePage ?? 'index';
$flash      = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#059669">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <!-- Brand Logo Custom SVG: FinU — SAVING MONEY -->
            <a href="index.php" class="brand" title="Beranda & Daftar Transaksi FinU">
                <div class="brand-icon" aria-hidden="true">
                    <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="20" cy="8.5" r="4.5" fill="#F59E0B" stroke="#FEF3C7" stroke-width="1.2"/>
                        <path d="M20 6.5V10.5M18.8 8.5H21.2" stroke="#FFFBEB" stroke-width="1.2" stroke-linecap="round"/>
                        <path d="M11 14V23C11 27.9706 15.0294 32 20 32C24.9706 32 29 27.9706 29 23V17.5" stroke="#FFFFFF" stroke-width="3.6" stroke-linecap="round"/>
                        <path d="M24.5 18.5L29.5 13.5L33 17" stroke="#FBBF24" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M29.5 13.5V22" stroke="#FBBF24" stroke-width="2.6" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="brand-text">
                    <span class="brand-name">Fin<span class="brand-accent">U</span></span>
                    <span class="brand-sub">SAVING MONEY</span>
                </div>
            </a>

            <!-- Navigasi 3 Halaman Utama -->
            <nav class="main-nav" aria-label="Navigasi Utama">
                <a href="index.php" class="nav-link <?= $activePage === 'index' ? 'is-active' : '' ?>">
                    Daftar Transaksi
                </a>
                <a href="tambah.php" class="nav-link <?= $activePage === 'tambah' ? 'is-active' : '' ?>">
                    + Tambah Transaksi
                </a>
                <a href="rekap.php" class="nav-link <?= $activePage === 'rekap' ? 'is-active' : '' ?>">
                    Rekap &amp; Alokasi
                </a>
            </nav>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            <?php if ($flash !== null && $flash['message'] !== ''): ?>
                <?php
                $flashClass = 'flash-success';
                $flashIcon  = '✓';
                if ($flash['type'] === 'warning') {
                    $flashClass = 'flash-warning';
                    $flashIcon  = '🗑';
                } elseif ($flash['type'] === 'error') {
                    $flashClass = 'flash-error';
                    $flashIcon  = '!';
                }
                ?>
                <div class="flash-banner <?= $flashClass ?>" role="status">
                    <div class="flash-content">
                        <span class="flash-icon" aria-hidden="true"><?= $flashIcon ?></span>
                        <p class="flash-message"><?= e($flash['message']) ?></p>
                    </div>
                </div>
            <?php endif; ?>
