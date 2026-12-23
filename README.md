# FinU — SAVING MONEY (Aplikasi Catatan Keuangan Pribadi)

Aplikasi web dinamis **FinU** untuk mencatat pemasukan, pengeluaran, rekap mingguan & bulanan, rincian pengeluaran per kategori, serta panduan alokasi pos kesehatan & dana darurat. Dibangun 100% menggunakan **PHP Native**, **HTML5**, **CSS3**, dan **PHP Session (`$_SESSION`)** dengan pola arsitektur **Page Controller** tanpa database dan tanpa framework.

## Identitas Proyek & Mahasiswa

| Atribut | Keterangan |
| --- | --- |
| **Nama Mahasiswa** | Reni Lestari |
| **NIM** | F12.2025.00207 |
| **Topik Proyek** | Catatan Keuangan (Pemasukan, Pengeluaran, & Rekap Mingguan/Bulanan) |
| **Arsitektur & Teknologi** | Page Controller, PHP Native, HTML5, CSS3, PHP Session (`$_SESSION`) |
| **Repositori GitHub** | [renilstr630-code/FinU-Saving-Money](https://github.com/renilstr630-code/FinU-Saving-Money) |
| **Link Prototype Figma** | [FinU — Saving Money UI](https://www.figma.com/design/plQJ5nftDcCrjTgn5dPORX/Untitled?node-id=0-1&t=qw8fuGHmRHuIqK0k-1) |

## Fitur Utama

1. **Daftar Transaksi & Ringkasan Saldo (`index.php`)**
   - Menampilkan kartu ringkasan **Total Pemasukan**, **Total Pengeluaran**, dan **Saldo Saat Ini**.
   - Menampilkan grafik pergerakan saldo berbasis SVG murni yang dirender dari data session.
   - Tabel riwayat transaksi dengan filter (**Semua / Pemasukan / Pengeluaran**), tombol **Hapus**, serta tampilan *empty state* saat belum ada data.
2. **Tambah Transaksi & Validasi Server-Side (`tambah.php`)**
   - Formulir input Tanggal, Jenis (`masuk`/`keluar`), Kategori (`Gaji/Uang Saku`, `Kesehatan`, `Makan & Minum`, `Transportasi`, `Kebutuhan Kuliah`, `Dana Darurat`, `Dana Cadangan`, `Lainnya`), Keterangan, dan Nominal (Rp).
   - Validasi sisi server di PHP (menolak kolom kosong, format tanggal/jenis/kategori tidak valid, atau nominal `<= 0`) sambil mempertahankan nilai yang sudah diisi (*sticky form*).
   - Menerapkan pola **Post-Redirect-Get (PRG)** ke `index.php` disertai *flash message*.
3. **Hapus Transaksi (`hapus.php`)**
   - Page Controller khusus aksi penghapusan item transaksi dari `$_SESSION['transaksi']` berdasarkan `id` unik (`trx_...`), menyimpan pesan status, lalu redirect kembali ke `index.php`.
4. **Rekap Mingguan, Bulanan & Panduan Alokasi (`rekap.php`)**
   - Agregasi otomatis arus kas **per minggu kalender** (ISO year & week) dan **per bulan**.
   - Rincian pengeluaran per kategori (*Uangmu Habis ke Mana?*) lengkap dengan persentase & progress bar.
   - Panel **Panduan Alokasi Dana (50% Kebutuhan Pokok, 20% Kesehatan & Dana Darurat, 30% Kebutuhan Lainnya)** berdasarkan total pemasukan.

## Struktur Direktori

```text
catatan-keuangan/
├── index.php           # Page Controller & View halaman Daftar Transaksi
├── tambah.php          # Page Controller & View halaman Form Tambah + Validasi Input
├── rekap.php           # Page Controller & View halaman Rekap Mingguan, Bulanan & Alokasi
├── hapus.php           # Page Controller aksi penghapusan data dari $_SESSION
├── includes/
│   ├── init.php        # Inisialisasi session_start(), $_SESSION['transaksi'], & flash message
│   ├── helpers.php     # Format Rupiah, sanitasi XSS, validasi, agregasi mingguan/bulanan & alokasi
│   ├── header.php      # Komponen header & navigasi dokumen HTML
│   └── footer.php      # Komponen penutup dokumen HTML
├── assets/
│   └── style.css       # Stylesheet CSS3 responsif (palet warna, tipografi, tabel, form, kartu)
├── api/                # Entrypoint serverless adapter untuk deployment Vercel (vercel-php)
│   ├── index.php
│   ├── tambah.php
│   ├── rekap.php
│   └── hapus.php
├── vercel.json         # Konfigurasi runtime vercel-php & routing Vercel
└── README.md           # Dokumentasi proyek
```

## Skema Data `$_SESSION['transaksi']`

Setiap transaksi disimpan sebagai array asosiatif dengan atribut:

- `id`: string unik (`uniqid('trx_')`)
- `tanggal`: string format ISO `YYYY-MM-DD`
- `jenis`: `'masuk'` atau `'keluar'`
- `kategori`: nama pos kategori transaksi
- `keterangan`: deskripsi transaksi (selalu disanitasi dengan `htmlspecialchars()` saat ditampilkan)
- `nominal`: angka positif dalam Rupiah

## Cara Menjalankan Secara Lokal

### Opsi 1: PHP Built-in Server (CLI)
Pastikan PHP 8.x terpasang (misalnya melalui Laragon atau XAMPP), lalu jalankan di dalam folder `catatan-keuangan/`:

```bash
php -S localhost:8000
```

Buka di browser: `http://localhost:8000/index.php`

### Opsi 2: Laragon / XAMPP
1. Salin folder `catatan-keuangan/` ke direktori `C:\laragon\www\` (Laragon) atau `C:\xampp\htdocs\` (XAMPP).
2. Jalankan layanan Apache pada Laragon/XAMPP.
3. Akses melalui browser: `http://localhost/catatan-keuangan/index.php`.

## Batasan Proyek (Out of Scope)

- Tidak menggunakan sistem autentikasi (Login/Register) — bersifat single-user lokal.
- Tidak menggunakan database (MySQL/PostgreSQL/SQLite); penyimpanan 100% menggunakan PHP Session.
- Tidak menggunakan framework PHP atau CMS.
- Tidak ada integrasi pembayaran, upload file, maupun ekspor PDF/Excel.
