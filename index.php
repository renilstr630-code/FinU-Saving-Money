<?php
/**
 * index.php — Page Controller & View Halaman Daftar Transaksi (Halaman Utama)
 * Menampilkan ringkasan saldo (Total Pemasukan, Total Pengeluaran, Saldo Saat Ini),
 * grafik pergerakan saldo (SVG murni), filter transaksi, tabel riwayat, dan aksi hapus.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/helpers.php';

// Ambil dan validasi filter sederhana via query string (?filter=semua|masuk|keluar)
$allowedFilters = ['semua', 'masuk', 'keluar'];
$filter         = isset($_GET['filter']) ? trim((string) $_GET['filter']) : 'semua';
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'semua';
}

$semuaTransaksi  = $_SESSION['transaksi'];
$ringkasan       = hitungRingkasanSaldo($semuaTransaksi);
$daftarTransaksi = filterDanUrutkanTransaksi($semuaTransaksi, $filter);
$trenSaldo       = hitungTrenSaldo($semuaTransaksi);

$jumlahSemua  = count($semuaTransaksi);
$jumlahMasuk  = count(array_filter($semuaTransaksi, static fn(array $t): bool => ($t['jenis'] ?? '') === 'masuk'));
$jumlahKeluar = $jumlahSemua - $jumlahMasuk;

$pageTitle  = 'FinU — SAVING MONEY | Daftar Transaksi';
$activePage = 'index';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Kartu Sapaan Ringkas + Maskot Finny -->
<section class="card hero-card">
    <div class="hero-left">
        <div class="mascot-box" aria-hidden="true">
            <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g class="animate-coin">
                    <circle cx="60" cy="18" r="11" fill="#F59E0B" stroke="#FEF3C7" stroke-width="2.5"/>
                    <text x="60" y="22.5" text-anchor="middle" fill="#FFFBEB" font-size="11" font-weight="800" font-family="Plus Jakarta Sans, sans-serif">Rp</text>
                </g>
                <path d="M36 44C30 33 41 29 48 39" fill="#34D399" stroke="#065F46" stroke-width="2.5" stroke-linejoin="round"/>
                <path d="M84 44C90 33 79 29 72 39" fill="#34D399" stroke="#065F46" stroke-width="2.5" stroke-linejoin="round"/>
                <ellipse cx="60" cy="70" rx="36" ry="31" fill="#6EE7B7" stroke="#065F46" stroke-width="2.8"/>
                <path d="M34 56C38 48 46 44 54 44" stroke="#ECFDF5" stroke-width="3.5" stroke-linecap="round" opacity="0.8"/>
                <rect x="50" y="42" width="20" height="4.5" rx="2.25" fill="#065F46"/>
                <g class="animate-blink">
                    <circle cx="46" cy="65" r="4.2" fill="#0F172A"/>
                    <circle cx="47.5" cy="63.5" r="1.4" fill="#FFFFFF"/>
                    <circle cx="74" cy="65" r="4.2" fill="#0F172A"/>
                    <circle cx="75.5" cy="63.5" r="1.4" fill="#FFFFFF"/>
                </g>
                <ellipse cx="37" cy="73" rx="5" ry="3" fill="#FDA4AF" opacity="0.75"/>
                <ellipse cx="83" cy="73" rx="5" ry="3" fill="#FDA4AF" opacity="0.75"/>
                <ellipse cx="60" cy="75" rx="11" ry="7.5" fill="#A7F3D0" stroke="#065F46" stroke-width="2.2"/>
                <circle cx="56" cy="75" r="1.8" fill="#065F46"/>
                <circle cx="64" cy="75" r="1.8" fill="#065F46"/>
                <path d="M55 86C57.5 89 62.5 89 65 86" stroke="#065F46" stroke-width="2.2" stroke-linecap="round"/>
                <rect x="40" y="96" width="10" height="8" rx="4" fill="#34D399" stroke="#065F46" stroke-width="2.4"/>
                <rect x="70" y="96" width="10" height="8" rx="4" fill="#34D399" stroke="#065F46" stroke-width="2.4"/>
            </svg>
        </div>
        <div>
            <span class="greeting-badge"><?= e(getGreetingByTime()) ?></span>
            <h1 class="page-title">Ringkasan &amp; Daftar Transaksi</h1>
            <p class="page-subtitle">
                Tahu uangmu pergi ke mana setiap hari, lalu pantau rekap &amp; pos kesehatanmu bersama <strong>FinU</strong>.
            </p>
        </div>
    </div>
    <div class="hero-actions">
        <a href="tambah.php" class="btn btn-primary">+ Tambah Transaksi</a>
        <a href="rekap.php" class="btn btn-soft">Lihat Rekap &amp; Alokasi</a>
    </div>
</section>

<!-- 3 Kartu Ringkasan Saldo -->
<section class="summary-grid" aria-label="Ringkasan Saldo">
    <article class="card summary-card summary-teal summary-saldo-full">
        <div class="summary-top">
            <span class="summary-label">Saldo Saat Ini</span>
            <span class="summary-icon icon-teal" aria-hidden="true">Rp</span>
        </div>
        <p class="summary-value <?= $ringkasan['saldo'] < 0 ? 'text-red' : 'text-teal' ?> tabular-nums">
            <?= e(formatRupiah($ringkasan['saldo'])) ?>
        </p>
        <p class="summary-meta">Sisa dana bersih pada sesi aktif</p>
    </article>

    <article class="card summary-card summary-emerald">
        <div class="summary-top">
            <span class="summary-label">Total Pemasukan</span>
            <span class="summary-icon icon-emerald" aria-hidden="true">↗</span>
        </div>
        <p class="summary-value text-emerald tabular-nums"><?= e(formatRupiah($ringkasan['total_masuk'])) ?></p>
        <p class="summary-meta"><?= e((string) $jumlahMasuk) ?> transaksi masuk</p>
    </article>

    <article class="card summary-card summary-red">
        <div class="summary-top">
            <span class="summary-label">Total Pengeluaran</span>
            <span class="summary-icon icon-red" aria-hidden="true">↘</span>
        </div>
        <p class="summary-value text-red tabular-nums"><?= e(formatRupiah($ringkasan['total_keluar'])) ?></p>
        <p class="summary-meta"><?= e((string) $jumlahKeluar) ?> transaksi keluar</p>
    </article>
</section>

<?php if (count($trenSaldo) > 0): ?>
    <?php
    // Grafik Pergerakan Saldo berbasis SVG murni (tanpa library JavaScript eksternal)
    $svgW = 880;
    $svgH = 220;
    $padL = 82;
    $padR = 26;
    $padT = 24;
    $padB = 34;
    $plotW = $svgW - $padL - $padR;
    $plotH = $svgH - $padT - $padB;

    $saldoValues = array_column($trenSaldo, 'saldo');
    $minVal = min(0, ...$saldoValues);
    $maxVal = max(0, ...$saldoValues);
    if ($maxVal === $minVal) {
        $maxVal = $minVal + 100000;
    }
    $range = $maxVal - $minVal;

    $pointCount = count($trenSaldo);
    $coords     = [];
    foreach ($trenSaldo as $idx => $pt) {
        $x = $pointCount === 1
            ? $padL + ($plotW / 2)
            : $padL + ($idx / ($pointCount - 1)) * $plotW;
        $y = $padT + (1 - (($pt['saldo'] - $minVal) / $range)) * $plotH;
        $coords[] = [
            'x'     => round($x, 1),
            'y'     => round($y, 1),
            'label' => $pt['label'],
            'saldo' => $pt['saldo'],
        ];
    }

    $polylineStr = implode(' ', array_map(static fn(array $c): string => $c['x'] . ',' . $c['y'], $coords));
    $baseY       = round($padT + $plotH, 1);
    $areaPoints  = $coords[0]['x'] . ',' . $baseY . ' ' . $polylineStr . ' ' . $coords[$pointCount - 1]['x'] . ',' . $baseY;
    ?>
    <section class="card chart-card">
        <div class="card-header-inline">
            <div>
                <h2 class="section-title">📈 Pergerakan Saldo</h2>
                <p class="section-subtitle">Tren akumulasi saldo berdasarkan tanggal transaksi yang tercatat di sesi</p>
            </div>
            <span class="pill-tag pill-emerald"><?= e((string) $pointCount) ?> titik tanggal</span>
        </div>
        <div class="chart-wrapper">
            <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" class="trend-svg" role="img" aria-label="Grafik Pergerakan Saldo">
                <defs>
                    <linearGradient id="finuAreaGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stop-color="#059669" stop-opacity="0.25"/>
                        <stop offset="100%" stop-color="#059669" stop-opacity="0.01"/>
                    </linearGradient>
                </defs>

                <?php for ($g = 0; $g <= 3; $g++): ?>
                    <?php
                    $gy = round($padT + ($g / 3) * $plotH, 1);
                    $gv = $maxVal - ($g / 3) * $range;
                    if (abs($gv) >= 1000000) {
                        $tick = 'Rp ' . number_format($gv / 1000000, 1, ',', '.') . 'jt';
                    } elseif (abs($gv) >= 1000) {
                        $tick = 'Rp ' . number_format($gv / 1000, 0, ',', '.') . 'rb';
                    } else {
                        $tick = 'Rp ' . number_format($gv, 0, ',', '.');
                    }
                    ?>
                    <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $svgW - $padR ?>" y2="<?= $gy ?>" stroke="#E2E8F0" stroke-width="1" stroke-dasharray="4 4"/>
                    <text x="<?= $padL - 10 ?>" y="<?= $gy + 4 ?>" text-anchor="end" fill="#64748B" font-size="11" font-family="Plus Jakarta Sans, sans-serif"><?= e($tick) ?></text>
                <?php endfor; ?>

                <?php if ($pointCount >= 2): ?>
                    <polygon points="<?= e($areaPoints) ?>" fill="url(#finuAreaGrad)"/>
                    <polyline points="<?= e($polylineStr) ?>" fill="none" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                <?php endif; ?>

                <?php foreach ($coords as $c): ?>
                    <circle cx="<?= $c['x'] ?>" cy="<?= $c['y'] ?>" r="5.5" fill="#FFFFFF" stroke="#059669" stroke-width="2.8">
                        <title><?= e($c['label'] . ': ' . formatRupiah($c['saldo'])) ?></title>
                    </circle>
                    <text x="<?= $c['x'] ?>" y="<?= $svgH - 10 ?>" text-anchor="middle" fill="#64748B" font-size="11" font-weight="600" font-family="Plus Jakarta Sans, sans-serif">
                        <?= e($c['label']) ?>
                    </text>
                <?php endforeach; ?>
            </svg>
        </div>
    </section>
<?php endif; ?>

<!-- Filter & Tabel Daftar Transaksi -->
<section class="table-section">
    <div class="toolbar-row">
        <div>
            <h2 class="section-title">Daftar Transaksi</h2>
            <p class="section-subtitle">Filter dan kelola seluruh riwayat pemasukan serta pengeluaran pada sesi ini.</p>
        </div>

        <div class="filter-group" role="group" aria-label="Filter Jenis Transaksi">
            <a href="index.php?filter=semua" class="filter-btn <?= $filter === 'semua' ? 'is-active' : '' ?>">
                Semua (<?= e((string) $jumlahSemua) ?>)
            </a>
            <a href="index.php?filter=masuk" class="filter-btn <?= $filter === 'masuk' ? 'is-active' : '' ?>">
                Pemasukan (<?= e((string) $jumlahMasuk) ?>)
            </a>
            <a href="index.php?filter=keluar" class="filter-btn <?= $filter === 'keluar' ? 'is-active' : '' ?>">
                Pengeluaran (<?= e((string) $jumlahKeluar) ?>)
            </a>
        </div>
    </div>

    <div class="card table-card">
        <?php if (count($daftarTransaksi) === 0): ?>
            <!-- FR-02: Kondisi tampilan kosong (Empty State) -->
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true">📝</div>
                <?php if ($jumlahSemua === 0): ?>
                    <h3 class="empty-title">Belum ada transaksi tercatat</h3>
                    <p class="empty-desc">
                        Mulai catat pemasukan atau pengeluaran pertamamu hari ini agar tahu uangmu pergi ke mana.
                    </p>
                    <a href="tambah.php" class="btn btn-primary">+ Tambah Transaksi Pertama</a>
                <?php else: ?>
                    <h3 class="empty-title">Belum ada transaksi di filter ini</h3>
                    <p class="empty-desc">
                        Tidak ditemukan transaksi untuk filter <strong><?= e($filter === 'masuk' ? 'Pemasukan' : 'Pengeluaran') ?></strong>.
                    </p>
                    <div class="empty-actions">
                        <a href="index.php?filter=semua" class="btn btn-soft">Tampilkan Semua</a>
                        <a href="tambah.php" class="btn btn-primary">+ Tambah Transaksi</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table mobile-trx-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Kategori &amp; Keterangan</th>
                            <th class="text-right">Nominal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarTransaksi as $trx): ?>
                            <?php
                            $isMasuk   = ($trx['jenis'] ?? '') === 'masuk';
                            $katStyle  = getKategoriStyle((string) ($trx['kategori'] ?? 'Lainnya'));
                            $prefix    = $isMasuk ? '+' : '-';
                            $amtClass  = $isMasuk ? 'text-emerald' : 'text-red';
                            ?>
                            <tr>
                                <td class="col-date nowrap text-muted tabular-nums">
                                    <?= e(formatTanggalIndo((string) ($trx['tanggal'] ?? ''))) ?>
                                </td>
                                <td class="col-type nowrap">
                                    <?php if ($isMasuk): ?>
                                        <span class="type-pill type-masuk">↗ Masuk</span>
                                    <?php else: ?>
                                        <span class="type-pill type-keluar">↘ Keluar</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-desc">
                                    <div class="trx-desc"><?= e((string) ($trx['keterangan'] ?? '')) ?></div>
                                    <span class="cat-badge <?= e($katStyle['badge']) ?>">
                                        <?= e((string) ($trx['kategori'] ?? 'Lainnya')) ?>
                                    </span>
                                </td>
                                <td class="col-amount text-right nowrap fw-extrabold tabular-nums <?= $amtClass ?>">
                                    <?= e($prefix . formatRupiah((float) ($trx['nominal'] ?? 0))) ?>
                                </td>
                                <td class="col-action text-right nowrap">
                                    <form method="POST" action="hapus.php" class="inline-form" onsubmit="return confirm('Hapus transaksi ini dari sesi?');">
                                        <input type="hidden" name="id" value="<?= e((string) ($trx['id'] ?? '')) ?>">
                                        <input type="hidden" name="filter" value="<?= e($filter) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($jumlahSemua === 0): ?>
    <!-- 3 Prinsip Edukasi Singkat FinU saat sesi masih kosong -->
    <section class="edu-section" aria-label="Tips Dasar Finansial">
        <div class="edu-grid">
            <article class="card edu-card edu-red">
                <div class="edu-icon icon-red" aria-hidden="true">💸</div>
                <h3 class="edu-title">Waspada Pemborosan Kecil</h3>
                <p class="edu-desc">Pengeluaran receh yang tidak dicatat sering bikin uang habis tanpa jejak. Mencatat bikin kamu sadar ke mana uangmu pergi.</p>
                <span class="edu-tag text-red">#SadarPengeluaran</span>
            </article>
            <article class="card edu-card edu-amber">
                <div class="edu-icon icon-amber" aria-hidden="true">🪙</div>
                <h3 class="edu-title">Biasakan Menyimpan Uang</h3>
                <p class="edu-desc">Sisihkan tabungan sejak awal menerima uang, bukan menunggu sisa di akhir bulan. Sedikit demi sedikit lama-lama jadi bukit.</p>
                <span class="edu-tag text-amber">#SavingMoneyFirst</span>
            </article>
            <article class="card edu-card edu-emerald">
                <div class="edu-icon icon-emerald" aria-hidden="true">🛡️</div>
                <h3 class="edu-title">Siapkan Pos Kesehatan &amp; Darurat</h3>
                <p class="edu-desc">Alokasikan minimal 20% untuk kesehatan dan kebutuhan tak terduga agar kamu tidak panik saat mendadak butuh biaya.</p>
                <span class="edu-tag text-emerald">#DanaKesehatanAman</span>
            </article>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
