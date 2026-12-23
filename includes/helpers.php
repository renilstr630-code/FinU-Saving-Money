<?php
/**
 * includes/helpers.php
 * Kumpulan fungsi bantu (helper) untuk FinU — SAVING MONEY:
 * - Sanitasi XSS (htmlspecialchars)
 * - Format mata uang Rupiah & tanggal Indonesia
 * - Validasi input form sisi server (PHP)
 * - Kalkulasi ringkasan saldo, pengelompokan mingguan & bulanan,
 *   rincian pengeluaran per kategori, dan rekomendasi alokasi 50/20/30.
 */

declare(strict_types=1);

/**
 * NFR-02: Sanitasi output string untuk mencegah serangan XSS.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Format angka menjadi format mata uang Rupiah (contoh: Rp 1.250.000 atau -Rp 50.000).
 */
function formatRupiah(float|int $angka): string
{
    $isNegative = $angka < 0;
    $absValue = abs($angka);
    $decimals = (fmod((float) $absValue, 1.0) !== 0.0) ? 2 : 0;
    $formatted = number_format($absValue, $decimals, ',', '.');

    return ($isNegative ? '-Rp ' : 'Rp ') . $formatted;
}

/**
 * Format tanggal ISO (YYYY-MM-DD) menjadi format ringkas Indonesia (contoh: 22 Des 2026).
 */
function formatTanggalIndo(string $dateStr): string
{
    $bulan = [
        1  => 'Jan', 2  => 'Feb', 3  => 'Mar', 4  => 'Apr',
        5  => 'Mei', 6  => 'Jun', 7  => 'Jul', 8  => 'Agu',
        9  => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    if (!$dt || $dt->format('Y-m-d') !== $dateStr) {
        return $dateStr;
    }

    $hari = (int) $dt->format('j');
    $bln  = (int) $dt->format('n');
    $thn  = $dt->format('Y');

    return sprintf('%d %s %s', $hari, $bulan[$bln] ?? $dt->format('M'), $thn);
}

/**
 * Menghasilkan sapaan dinamis berdasarkan jam lokal.
 */
function getGreetingByTime(): string
{
    $hour = (int) date('G');
    if ($hour >= 4 && $hour < 11) {
        return '🌅 Selamat Pagi';
    }
    if ($hour >= 11 && $hour < 15) {
        return '☀️ Selamat Siang';
    }
    if ($hour >= 15 && $hour < 18) {
        return '🌤️ Selamat Sore';
    }

    return '🌙 Selamat Malam';
}

/**
 * Daftar kategori resmi sesuai rancangan skema data & kebutuhan fungsional.
 *
 * @return string[]
 */
function getDaftarKategori(): array
{
    return [
        'Gaji/Uang Saku',
        'Kesehatan',
        'Makan & Minum',
        'Transportasi',
        'Kebutuhan Kuliah',
        'Dana Darurat',
        'Dana Cadangan',
        'Lainnya',
    ];
}

/**
 * Mapping kelas CSS badge & progress bar untuk setiap kategori.
 *
 * @return array{badge: string, bar: string}
 */
function getKategoriStyle(string $kategori): array
{
    $map = [
        'Gaji/Uang Saku'   => ['badge' => 'badge-emerald', 'bar' => 'bar-emerald'],
        'Kesehatan'        => ['badge' => 'badge-teal',    'bar' => 'bar-teal'],
        'Makan & Minum'    => ['badge' => 'badge-amber',   'bar' => 'bar-amber'],
        'Transportasi'     => ['badge' => 'badge-sky',     'bar' => 'bar-sky'],
        'Kebutuhan Kuliah' => ['badge' => 'badge-indigo',  'bar' => 'bar-indigo'],
        'Dana Darurat'     => ['badge' => 'badge-emerald', 'bar' => 'bar-emerald-dark'],
        'Dana Cadangan'    => ['badge' => 'badge-emerald', 'bar' => 'bar-emerald-dark'],
        'Lainnya'          => ['badge' => 'badge-slate',   'bar' => 'bar-slate'],
    ];

    return $map[$kategori] ?? $map['Lainnya'];
}

/**
 * FR-04: Validasi sisi server (PHP) untuk form tambah transaksi.
 * Mengembalikan daftar pesan error (kosong jika valid) serta data bersih siap simpan.
 *
 * @param array<string, mixed> $input
 * @return array{errors: string[], data: array<string, mixed>}
 */
function validasiTransaksi(array $input): array
{
    $tanggal    = trim((string) ($input['tanggal'] ?? ''));
    $jenis      = trim((string) ($input['jenis'] ?? ''));
    $kategori   = trim((string) ($input['kategori'] ?? ''));
    $keterangan = trim((string) ($input['keterangan'] ?? ''));
    $nominalRaw = trim((string) ($input['nominal'] ?? ''));

    $errors = [];

    // 1. Validasi Tanggal
    if ($tanggal === '') {
        $errors[] = 'Tanggal transaksi wajib diisi.';
    } else {
        $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$dt || $dt->format('Y-m-d') !== $tanggal) {
            $errors[] = 'Format tanggal transaksi tidak valid (gunakan YYYY-MM-DD).';
        }
    }

    // 2. Validasi Jenis Transaksi
    if ($jenis === '') {
        $errors[] = 'Jenis transaksi wajib dipilih (Pemasukan atau Pengeluaran).';
    } elseif (!in_array($jenis, ['masuk', 'keluar'], true)) {
        $errors[] = 'Jenis transaksi tidak valid.';
    }

    // 3. Validasi Kategori
    if ($kategori === '') {
        $errors[] = 'Kategori transaksi wajib dipilih.';
    } elseif (!in_array($kategori, getDaftarKategori(), true)) {
        $errors[] = 'Kategori yang dipilih tidak terdaftar.';
    }

    // 4. Validasi Keterangan
    if ($keterangan === '') {
        $errors[] = 'Keterangan transaksi tidak boleh kosong.';
    } elseif (mb_strlen($keterangan, 'UTF-8') > 150) {
        $errors[] = 'Keterangan transaksi maksimal 150 karakter.';
    }

    // 5. Validasi Nominal
    $nominalVal = 0.0;
    if ($nominalRaw === '') {
        $errors[] = 'Nominal transaksi wajib diisi.';
    } elseif (!is_numeric($nominalRaw)) {
        $errors[] = 'Nominal harus berupa angka yang valid.';
    } else {
        $nominalVal = (float) $nominalRaw;
        if ($nominalVal <= 0) {
            $errors[] = 'Nominal harus bernilai lebih dari 0.';
        }
    }

    // Simpan sebagai int jika bilangan bulat agar rapi
    $nominalClean = (fmod($nominalVal, 1.0) === 0.0) ? (int) $nominalVal : $nominalVal;

    return [
        'errors' => $errors,
        'data'   => [
            'tanggal'    => $tanggal,
            'jenis'      => $jenis,
            'kategori'   => $kategori,
            'keterangan' => $keterangan,
            'nominal'    => $nominalClean,
        ],
    ];
}

/**
 * Menghitung ringkasan total pemasukan, total pengeluaran, dan saldo akhir.
 *
 * @param array<int, array<string, mixed>> $transaksi
 * @return array{total_masuk: float|int, total_keluar: float|int, saldo: float|int, jumlah: int}
 */
function hitungRingkasanSaldo(array $transaksi): array
{
    $totalMasuk  = 0;
    $totalKeluar = 0;

    foreach ($transaksi as $item) {
        $nominal = (float) ($item['nominal'] ?? 0);
        if (($item['jenis'] ?? '') === 'masuk') {
            $totalMasuk += $nominal;
        } else {
            $totalKeluar += $nominal;
        }
    }

    return [
        'total_masuk'  => $totalMasuk,
        'total_keluar' => $totalKeluar,
        'saldo'        => $totalMasuk - $totalKeluar,
        'jumlah'       => count($transaksi),
    ];
}

/**
 * Menyaring dan mengurutkan transaksi (terbaru di atas).
 *
 * @param array<int, array<string, mixed>> $transaksi
 * @return array<int, array<string, mixed>>
 */
function filterDanUrutkanTransaksi(array $transaksi, string $filter = 'semua'): array
{
    $filtered = array_filter($transaksi, static function (array $item) use ($filter): bool {
        if ($filter === 'masuk' || $filter === 'keluar') {
            return ($item['jenis'] ?? '') === $filter;
        }
        return true;
    });

    usort($filtered, static function (array $a, array $b): int {
        $cmp = strcmp((string) ($b['tanggal'] ?? ''), (string) ($a['tanggal'] ?? ''));
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcmp((string) ($b['id'] ?? ''), (string) ($a['id'] ?? ''));
    });

    return array_values($filtered);
}

/**
 * FR-06: Mengelompokkan dan menjumlahkan transaksi per minggu kalender (ISO year + week number).
 *
 * @param array<int, array<string, mixed>> $transaksi
 * @return array<int, array{key: string, label: string, masuk: float|int, keluar: float|int, bersih: float|int}>
 */
function hitungRekapMingguan(array $transaksi): array
{
    $groups = [];

    foreach ($transaksi as $item) {
        $dt = DateTime::createFromFormat('Y-m-d', (string) ($item['tanggal'] ?? ''));
        if (!$dt) {
            continue;
        }

        $isoYear = $dt->format('o');
        $isoWeek = $dt->format('W');
        $key     = $isoYear . '-W' . $isoWeek;
        $label   = 'Minggu ' . (int) $isoWeek . ', ' . $isoYear;

        if (!isset($groups[$key])) {
            $groups[$key] = [
                'key'    => $key,
                'label'  => $label,
                'masuk'  => 0,
                'keluar' => 0,
                'bersih' => 0,
            ];
        }

        $nominal = (float) ($item['nominal'] ?? 0);
        if (($item['jenis'] ?? '') === 'masuk') {
            $groups[$key]['masuk'] += $nominal;
        } else {
            $groups[$key]['keluar'] += $nominal;
        }
        $groups[$key]['bersih'] = $groups[$key]['masuk'] - $groups[$key]['keluar'];
    }

    ksort($groups);
    return array_values($groups);
}

/**
 * FR-07: Mengelompokkan dan menjumlahkan transaksi per bulan & tahun.
 *
 * @param array<int, array<string, mixed>> $transaksi
 * @return array<int, array{key: string, label: string, masuk: float|int, keluar: float|int, bersih: float|int}>
 */
function hitungRekapBulanan(array $transaksi): array
{
    $bulanFull = [
        1  => 'Januari',  2  => 'Februari', 3  => 'Maret',     4  => 'April',
        5  => 'Mei',      6  => 'Juni',     7  => 'Juli',      8  => 'Agustus',
        9  => 'September', 10 => 'Oktober', 11 => 'November',  12 => 'Desember',
    ];

    $groups = [];

    foreach ($transaksi as $item) {
        $dt = DateTime::createFromFormat('Y-m-d', (string) ($item['tanggal'] ?? ''));
        if (!$dt) {
            continue;
        }

        $key   = $dt->format('Y-m');
        $bln   = (int) $dt->format('n');
        $label = ($bulanFull[$bln] ?? $dt->format('F')) . ' ' . $dt->format('Y');

        if (!isset($groups[$key])) {
            $groups[$key] = [
                'key'    => $key,
                'label'  => $label,
                'masuk'  => 0,
                'keluar' => 0,
                'bersih' => 0,
            ];
        }

        $nominal = (float) ($item['nominal'] ?? 0);
        if (($item['jenis'] ?? '') === 'masuk') {
            $groups[$key]['masuk'] += $nominal;
        } else {
            $groups[$key]['keluar'] += $nominal;
        }
        $groups[$key]['bersih'] = $groups[$key]['masuk'] - $groups[$key]['keluar'];
    }

    ksort($groups);
    return array_values($groups);
}

/**
 * FR-08: Rincian total pengeluaran berdasarkan kategori (diurutkan dari terbesar).
 *
 * @param array<int, array<string, mixed>> $transaksi
 * @return array{total_keluar: float|int, items: array<int, array{kategori: string, total: float|int, persen: int, style: array{badge: string, bar: string}}>}
 */
function hitungPengeluaranPerKategori(array $transaksi): array
{
    $catMap      = [];
    $totalKeluar = 0;

    foreach ($transaksi as $item) {
        if (($item['jenis'] ?? '') !== 'keluar') {
            continue;
        }
        $kat     = (string) ($item['kategori'] ?? 'Lainnya');
        $nominal = (float) ($item['nominal'] ?? 0);

        $catMap[$kat] = ($catMap[$kat] ?? 0) + $nominal;
        $totalKeluar += $nominal;
    }

    arsort($catMap);

    $items = [];
    foreach ($catMap as $kat => $amount) {
        $persen = $totalKeluar > 0 ? (int) round(($amount / $totalKeluar) * 100) : 0;
        $items[] = [
            'kategori' => $kat,
            'total'    => $amount,
            'persen'   => $persen,
            'style'    => getKategoriStyle($kat),
        ];
    }

    return [
        'total_keluar' => $totalKeluar,
        'items'        => $items,
    ];
}

/**
 * FR-08: Menghitung rekomendasi alokasi dana (50% Kebutuhan Pokok, 20% Kesehatan & Darurat, 30% Lainnya)
 * berdasarkan total pemasukan pada sesi berjalan.
 *
 * @return array{dasar: float|int, kebutuhan_pokok: int, kesehatan_darurat: int, kebutuhan_lainnya: int}
 */
function hitungRekomendasiAlokasi(float|int $totalMasuk): array
{
    $base = max(0, (float) $totalMasuk);

    return [
        'dasar'             => $base,
        'kebutuhan_pokok'   => (int) round($base * 0.50),
        'kesehatan_darurat' => (int) round($base * 0.20),
        'kebutuhan_lainnya' => (int) round($base * 0.30),
    ];
}

/**
 * Membangun titik data pergerakan saldo kronologis untuk grafik SVG murni sisi server.
 *
 * @param array<int, array<string, mixed>> $transaksi
 * @return array<int, array{tanggal: string, label: string, saldo: float|int}>
 */
function hitungTrenSaldo(array $transaksi): array
{
    $dateMap = [];
    foreach ($transaksi as $item) {
        $tgl = (string) ($item['tanggal'] ?? '');
        if ($tgl === '') {
            continue;
        }
        if (!isset($dateMap[$tgl])) {
            $dateMap[$tgl] = ['masuk' => 0, 'keluar' => 0];
        }
        $nominal = (float) ($item['nominal'] ?? 0);
        if (($item['jenis'] ?? '') === 'masuk') {
            $dateMap[$tgl]['masuk'] += $nominal;
        } else {
            $dateMap[$tgl]['keluar'] += $nominal;
        }
    }

    ksort($dateMap);

    $points       = [];
    $runningSaldo = 0;
    foreach ($dateMap as $tgl => $flow) {
        $runningSaldo += ($flow['masuk'] - $flow['keluar']);
        $shortLabel = preg_replace('/\s+\d{4}$/', '', formatTanggalIndo($tgl)) ?? $tgl;
        $points[] = [
            'tanggal' => $tgl,
            'label'   => $shortLabel,
            'saldo'   => $runningSaldo,
        ];
    }

    return $points;
}
