<?php
/**
 * hapus.php — Page Controller Khusus Aksi Penghapusan Data Transaksi (Non-view)
 * FR-05: Menerima parameter ID transaksi, menghapus elemen terkait dari $_SESSION['transaksi'],
 * menyimpan flash message, dan melakukan redirect kembali ke index.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/helpers.php';

$id     = trim((string) ($_POST['id'] ?? $_GET['id'] ?? ''));
$filter = trim((string) ($_POST['filter'] ?? $_GET['filter'] ?? 'semua'));

if (!in_array($filter, ['semua', 'masuk', 'keluar'], true)) {
    $filter = 'semua';
}

if ($id === '') {
    setFlash('error', 'ID transaksi tidak ditemukan.');
} else {
    $ditemukan = false;
    $baru      = [];

    foreach ($_SESSION['transaksi'] as $item) {
        if (($item['id'] ?? '') === $id && !$ditemukan) {
            $ditemukan = true;
            continue;
        }
        $baru[] = $item;
    }

    if ($ditemukan) {
        $_SESSION['transaksi'] = $baru;
        setFlash('warning', 'Transaksi berhasil dihapus dari sesi.');
    } else {
        setFlash('error', 'Data transaksi yang ingin dihapus tidak ditemukan.');
    }
}

$redirectUrl = $filter !== 'semua' ? 'index.php?filter=' . rawurlencode($filter) : 'index.php';
header('Location: ' . $redirectUrl);
exit;
