<?php
/**
 * rekap.php — Page Controller & View Halaman Rekap Mingguan, Bulanan & Alokasi Dana
 * FR-06: Rekap Keuangan Mingguan (ISO tahun & minggu kalender)
 * FR-07: Rekap Keuangan Bulanan (bulan & tahun)
 * FR-08: Rincian pengeluaran per kategori & Panduan Alokasi Dana (50% / 20% / 30%)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/helpers.php';

$transaksi           = $_SESSION['transaksi'];
$ringkasan           = hitungRingkasanSaldo($transaksi);
$rekapMingguan       = hitungRekapMingguan($transaksi);
$rekapBulanan        = hitungRekapBulanan($transaksi);
$pengeluaranKategori = hitungPengeluaranPerKategori($transaksi);
$alokasi             = hitungRekomendasiAlokasi($ringkasan['total_masuk']);

// Hitung total realisasi pos Kesehatan & Dana Darurat/Cadangan
$realisasiKesehatanDarurat = 0;
foreach ($transaksi as $item) {
    if (
        ($item['jenis'] ?? '') === 'keluar'
        && in_array($item['kategori'] ?? '', ['Kesehatan', 'Dana Darurat', 'Dana Cadangan'], true)
    ) {
        $realisasiKesehatanDarurat += (float) ($item['nominal'] ?? 0);
    }
}

$pageTitle  = 'FinU — SAVING MONEY | Rekap & Alokasi Dana';
$activePage = 'rekap';

require_once __DIR__ . '/includes/header.php';
?>

<section class="page-head-row">
    <div>
        <span class="pill-tag pill-sky">Analisis Berkala &amp; Pos Kesehatan</span>
        <h1 class="page-title">Rekap Berkala &amp; Panduan Alokasi</h1>
        <p class="page-subtitle">Pantau arus kas mingguan, bulanan, rincian kategori pengeluaran, dan porsi dana kesehatan.</p>
    </div>
    <a href="tambah.php" class="btn btn-primary">+ Tambah Transaksi</a>
</section>

<!-- Ringkasan Singkat -->
<section class="summary-grid" aria-label="Ringkasan Total Periode">
    <article class="card summary-card summary-teal summary-saldo-full">
        <div class="summary-top">
            <span class="summary-label">Saldo Bersih</span>
            <span class="summary-icon icon-teal" aria-hidden="true">Rp</span>
        </div>
        <p class="summary-value <?= $ringkasan['saldo'] < 0 ? 'text-red' : 'text-teal' ?> tabular-nums">
            <?= e(formatRupiah($ringkasan['saldo'])) ?>
        </p>
        <p class="summary-meta">Total <?= e((string) $ringkasan['jumlah']) ?> transaksi tercatat</p>
    </article>

    <article class="card summary-card summary-emerald">
        <div class="summary-top">
            <span class="summary-label">Total Pemasukan</span>
            <span class="summary-icon icon-emerald" aria-hidden="true">↗</span>
        </div>
        <p class="summary-value text-emerald tabular-nums"><?= e(formatRupiah($ringkasan['total_masuk'])) ?></p>
        <p class="summary-meta">Dasar perhitungan alokasi</p>
    </article>

    <article class="card summary-card summary-red">
        <div class="summary-top">
            <span class="summary-label">Total Pengeluaran</span>
            <span class="summary-icon icon-red" aria-hidden="true">↘</span>
        </div>
        <p class="summary-value text-red tabular-nums"><?= e(formatRupiah($ringkasan['total_keluar'])) ?></p>
        <p class="summary-meta"><?= e((string) count($pengeluaranKategori['items'])) ?> kategori pengeluaran</p>
    </article>
</section>

<!-- FR-06 & FR-07: Tabel Rekap Mingguan & Bulanan -->
<section class="two-col-grid">
    <!-- Rekap Mingguan -->
    <article class="card table-card">
        <div class="card-bar">
            <h2 class="section-title">📅 Rekap Mingguan</h2>
            <span class="bar-meta">Per Minggu Kalender</span>
        </div>
        <div class="table-responsive">
            <table class="data-table compact-table mobile-recap-table">
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        <th class="text-right">Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($rekapMingguan) === 0): ?>
                        <tr class="is-empty-row">
                            <td colspan="4" class="empty-cell">Belum ada data rekap mingguan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rekapMingguan as $row): ?>
                            <tr>
                                <td class="recap-period fw-bold nowrap"><?= e($row['label']) ?></td>
                                <td class="recap-metric text-right text-emerald fw-semibold tabular-nums nowrap" data-label="Masuk"><?= e(formatRupiah($row['masuk'])) ?></td>
                                <td class="recap-metric text-right text-red fw-semibold tabular-nums nowrap" data-label="Keluar"><?= e(formatRupiah($row['keluar'])) ?></td>
                                <td class="recap-metric text-right fw-extrabold tabular-nums nowrap <?= $row['bersih'] >= 0 ? 'text-teal' : 'text-red' ?>" data-label="Bersih">
                                    <?= e(formatRupiah($row['bersih'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <!-- Rekap Bulanan -->
    <article class="card table-card">
        <div class="card-bar">
            <h2 class="section-title">🗓️ Rekap Bulanan</h2>
            <span class="bar-meta">Per Bulan</span>
        </div>
        <div class="table-responsive">
            <table class="data-table compact-table mobile-recap-table">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="text-right">Masuk</th>
                        <th class="text-right">Keluar</th>
                        <th class="text-right">Bersih</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($rekapBulanan) === 0): ?>
                        <tr class="is-empty-row">
                            <td colspan="4" class="empty-cell">Belum ada data rekap bulanan.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rekapBulanan as $row): ?>
                            <tr>
                                <td class="recap-period fw-bold nowrap"><?= e($row['label']) ?></td>
                                <td class="recap-metric text-right text-emerald fw-semibold tabular-nums nowrap" data-label="Masuk"><?= e(formatRupiah($row['masuk'])) ?></td>
                                <td class="recap-metric text-right text-red fw-semibold tabular-nums nowrap" data-label="Keluar"><?= e(formatRupiah($row['keluar'])) ?></td>
                                <td class="recap-metric text-right fw-extrabold tabular-nums nowrap <?= $row['bersih'] >= 0 ? 'text-teal' : 'text-red' ?>" data-label="Bersih">
                                    <?= e(formatRupiah($row['bersih'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<!-- FR-08: Pengeluaran per Kategori & Panduan Alokasi Dana 50/20/30 -->
<section class="two-col-grid">
    <!-- Uangmu Habis ke Mana? -->
    <article class="card pad-card">
        <h2 class="section-title">📊 Uangmu Habis ke Mana?</h2>
        <p class="section-subtitle mb-lg">Rincian total pengeluaran berdasarkan kategori</p>

        <?php if (count($pengeluaranKategori['items']) === 0): ?>
            <p class="empty-cell">Belum ada pengeluaran yang tercatat pada sesi ini.</p>
        <?php else: ?>
            <div class="category-list">
                <?php foreach ($pengeluaranKategori['items'] as $cat): ?>
                    <div class="category-item">
                        <div class="category-item-top">
                            <span class="fw-bold">
                                <?= e($cat['kategori']) ?>
                                <span class="text-muted fw-semibold">(<?= e((string) $cat['persen']) ?>%)</span>
                            </span>
                            <span class="fw-extrabold tabular-nums"><?= e(formatRupiah($cat['total'])) ?></span>
                        </div>
                        <div class="progress-track">
                            <div class="progress-fill <?= e($cat['style']['bar']) ?>" style="width: <?= e((string) $cat['persen']) ?>%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>

    <!-- Panduan Alokasi Dana 50/20/30 -->
    <article class="card pad-card card-emerald-outline">
        <div class="alloc-head">
            <div>
                <h2 class="section-title">🛡️ Panduan Alokasi Dana</h2>
                <p class="section-subtitle">Estimasi otomatis dari total pemasukan</p>
            </div>
            <span class="pill-tag pill-emerald tabular-nums">
                Dasar: <?= e(formatRupiah($alokasi['dasar'])) ?>
            </span>
        </div>

        <div class="alloc-list">
            <div class="alloc-box alloc-sky">
                <div class="alloc-row">
                    <span>50% Kebutuhan Pokok</span>
                    <span class="text-sky tabular-nums"><?= e(formatRupiah($alokasi['kebutuhan_pokok'])) ?></span>
                </div>
                <p class="alloc-desc">Makan sehari-hari, transportasi, dan kebutuhan kuliah.</p>
                <div class="progress-track track-sky">
                    <div class="progress-fill bar-sky" style="width: 50%;"></div>
                </div>
            </div>

            <div class="alloc-box alloc-emerald">
                <div class="alloc-row">
                    <span>20% Kesehatan &amp; Dana Darurat ✨</span>
                    <span class="text-emerald tabular-nums"><?= e(formatRupiah($alokasi['kesehatan_darurat'])) ?></span>
                </div>
                <p class="alloc-desc">Simpanan prioritas untuk vitamin, berobat, dan keperluan mendadak.</p>
                <div class="progress-track track-emerald">
                    <div class="progress-fill bar-emerald-dark" style="width: 20%;"></div>
                </div>
                <p class="alloc-note tabular-nums">
                    Tercatat di pos Kesehatan &amp; Darurat/Cadangan: <strong><?= e(formatRupiah($realisasiKesehatanDarurat)) ?></strong>
                </p>
            </div>

            <div class="alloc-box alloc-amber">
                <div class="alloc-row">
                    <span>30% Kebutuhan Lainnya</span>
                    <span class="text-amber tabular-nums"><?= e(formatRupiah($alokasi['kebutuhan_lainnya'])) ?></span>
                </div>
                <p class="alloc-desc">Keperluan fleksibel, hiburan, atau tabungan tambahan.</p>
                <div class="progress-track track-amber">
                    <div class="progress-fill bar-amber" style="width: 30%;"></div>
                </div>
            </div>
        </div>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
