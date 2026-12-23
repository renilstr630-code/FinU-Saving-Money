<?php
/**
 * tambah.php — Page Controller & View Halaman Form Tambah Transaksi
 * Menangani GET (tampil form) dan POST (validasi sisi server PHP, simpan ke $_SESSION,
 * lalu redirect dengan pola Post-Redirect-Get ke index.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/helpers.php';

$daftarKategori = getDaftarKategori();
$errors         = [];

// Nilai default form (tetap terjaga saat validasi gagal)
$old = [
    'tanggal'    => date('Y-m-d'),
    'jenis'      => 'keluar',
    'kategori'   => '',
    'keterangan' => '',
    'nominal'    => '',
];

// FR-03 & FR-04: Proses submit form dengan validasi sisi server (PHP)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'tanggal'    => trim((string) ($_POST['tanggal'] ?? '')),
        'jenis'      => trim((string) ($_POST['jenis'] ?? '')),
        'kategori'   => trim((string) ($_POST['kategori'] ?? '')),
        'keterangan' => trim((string) ($_POST['keterangan'] ?? '')),
        'nominal'    => trim((string) ($_POST['nominal'] ?? '')),
    ];

    $hasil  = validasiTransaksi($_POST);
    $errors = $hasil['errors'];

    if (count($errors) === 0) {
        $data = $hasil['data'];
        $_SESSION['transaksi'][] = [
            'id'         => uniqid('trx_'),
            'tanggal'    => $data['tanggal'],
            'jenis'      => $data['jenis'],
            'kategori'   => $data['kategori'],
            'keterangan' => $data['keterangan'],
            'nominal'    => $data['nominal'],
        ];

        $labelJenis = $data['jenis'] === 'masuk' ? 'Pemasukan' : 'Pengeluaran';
        setFlash('success', $labelJenis . ' sebesar ' . formatRupiah($data['nominal']) . ' berhasil disimpan ke sesi!');

        // Post-Redirect-Get (PRG) agar tidak terjadi pengiriman ulang saat refresh
        header('Location: index.php');
        exit;
    }
}

$pageTitle  = 'FinU — SAVING MONEY | Tambah Transaksi';
$activePage = 'tambah';

require_once __DIR__ . '/includes/header.php';
?>

<section class="form-wrapper">
    <div class="card form-card <?= count($errors) > 0 ? 'has-error' : '' ?>">
        <div class="form-header">
            <span class="pill-tag pill-emerald">Form Transaksi Baru</span>
            <h1 class="page-title">Tambah Transaksi Baru</h1>
            <p class="page-subtitle">Semua kolom wajib diisi dengan benar. Validasi dilakukan secara otomatis di sisi server (PHP).</p>
        </div>

        <?php if (count($errors) > 0): ?>
            <!-- FR-04: Kotak Pesan Error Validasi Sisi Server -->
            <div class="error-box" role="alert">
                <div class="error-box-title">
                    <span aria-hidden="true">⚠️</span>
                    <span>Validasi Gagal — Mohon periksa kembali isian berikut:</span>
                </div>
                <ul class="error-list">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="tambah.php" novalidate class="trx-form">
            <div class="form-group">
                <label for="input-tanggal" class="form-label">Tanggal Transaksi</label>
                <input
                    type="date"
                    id="input-tanggal"
                    name="tanggal"
                    value="<?= e($old['tanggal']) ?>"
                    class="form-control"
                >
            </div>

            <div class="form-group">
                <span class="form-label">Jenis Transaksi</span>
                <div class="radio-grid">
                    <label class="radio-card radio-masuk">
                        <input
                            type="radio"
                            name="jenis"
                            value="masuk"
                            <?= $old['jenis'] === 'masuk' ? 'checked' : '' ?>
                        >
                        <span class="radio-card-box">↗ Pemasukan</span>
                    </label>
                    <label class="radio-card radio-keluar">
                        <input
                            type="radio"
                            name="jenis"
                            value="keluar"
                            <?= $old['jenis'] === 'keluar' ? 'checked' : '' ?>
                        >
                        <span class="radio-card-box">↘ Pengeluaran</span>
                    </label>
                </div>
            </div>

            <div class="form-group">
                <label for="input-kategori" class="form-label">Kategori</label>
                <select id="input-kategori" name="kategori" class="form-control">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($daftarKategori as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $old['kategori'] === $kat ? 'selected' : '' ?>>
                            <?= e($kat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="input-keterangan" class="form-label">Keterangan</label>
                <input
                    type="text"
                    id="input-keterangan"
                    name="keterangan"
                    maxlength="150"
                    value="<?= e($old['keterangan']) ?>"
                    placeholder="Contoh: Beli vitamin C di apotek"
                    class="form-control"
                >
            </div>

            <div class="form-group">
                <label for="input-nominal" class="form-label">Nominal (Rp)</label>
                <div class="input-prefix-wrap">
                    <span class="input-prefix" aria-hidden="true">Rp</span>
                    <input
                        type="number"
                        id="input-nominal"
                        name="nominal"
                        min="1"
                        step="any"
                        value="<?= e($old['nominal']) ?>"
                        placeholder="50000"
                        class="form-control has-prefix tabular-nums"
                    >
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-grow">Simpan Transaksi</button>
                <a href="index.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
