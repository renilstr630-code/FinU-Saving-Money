<?php
/**
 * includes/init.php
 * Inisialisasi PHP Session, struktur awal $_SESSION['transaksi'],
 * dan manajemen flash message untuk aplikasi FinU — SAVING MONEY.
 *
 * Catatan Serverless (Vercel):
 * Saat berjalan di lokal (Laragon/XAMPP/PHP built-in server), aplikasi menggunakan
 * PHP Session file standar. Saat berjalan di environment serverless Vercel
 * (env VERCEL terdeteksi), SessionHandlerInterface berbasis cookie terenkripsi HMAC
 * diaktifkan otomatis agar $_SESSION tetap persisten antar-invocation.
 */

declare(strict_types=1);

// Set zona waktu default Indonesia (WIB) agar tanggal & sapaan akurat
date_default_timezone_set('Asia/Jakarta');

if (getenv('VERCEL') !== false) {
    /**
     * Handler PHP Session native (SessionHandlerInterface) khusus lingkungan serverless Vercel
     * agar data $_SESSION['transaksi'] dan $_SESSION['flash'] tidak hilang antar-halaman.
     */
    final class FinuServerlessSessionHandler implements SessionHandlerInterface
    {
        private string $cookieName = 'finu_sess_data';
        private string $secret;

        public function __construct()
        {
            $seed = (string) (getenv('FINU_SESSION_SECRET')
                ?: getenv('VERCEL_PROJECT_ID')
                ?: 'finu-saving-money-session-key-v1');
            $this->secret = hash('sha256', $seed . '|finu_php_native', true);
        }

        public function open(string $path, string $name): bool
        {
            return true;
        }

        public function close(): bool
        {
            return true;
        }

        public function read(string $id): string|false
        {
            $raw = $_COOKIE[$this->cookieName] ?? '';
            if (!is_string($raw) || $raw === '' || !str_contains($raw, '.')) {
                return '';
            }

            [$payloadB64, $sigHex] = explode('.', $raw, 2);
            $expectedSig = hash_hmac('sha256', $payloadB64, $this->secret);
            if (!hash_equals($expectedSig, $sigHex)) {
                return '';
            }

            $compressed = base64_decode(strtr($payloadB64, '-_', '+/'), true);
            if ($compressed === false) {
                return '';
            }

            $decoded = @gzinflate($compressed);
            return is_string($decoded) ? $decoded : '';
        }

        public function write(string $id, string $data): bool
        {
            if (headers_sent()) {
                return false;
            }

            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

            if ($data === '') {
                setcookie($this->cookieName, '', [
                    'expires'  => time() - 3600,
                    'path'     => '/',
                    'secure'   => $isHttps,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
                return true;
            }

            $compressed = gzdeflate($data, 6);
            if ($compressed === false) {
                return false;
            }

            $payloadB64 = rtrim(strtr(base64_encode($compressed), '+/', '-_'), '=');
            $sigHex     = hash_hmac('sha256', $payloadB64, $this->secret);
            $cookieVal  = $payloadB64 . '.' . $sigHex;

            setcookie($this->cookieName, $cookieVal, [
                'expires'  => 0, // Session cookie (bertahan selama sesi browser aktif)
                'path'     => '/',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            return true;
        }

        public function destroy(string $id): bool
        {
            return $this->write($id, '');
        }

        public function gc(int $max_lifetime): int|false
        {
            return 0;
        }
    }

    if (session_status() === PHP_SESSION_NONE) {
        // Mulai output buffer tanpa batas chunk agar header Set-Cookie bisa dikirim sebelum output HTML di-flush
        ob_start();
        session_set_save_handler(new FinuServerlessSessionHandler(), false);
        register_shutdown_function(static function (): void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
        });
    }
}

// FR-01: Mulai PHP Session apabila belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// FR-01: Inisialisasi array $_SESSION['transaksi'] jika belum tersedia
if (!isset($_SESSION['transaksi']) || !is_array($_SESSION['transaksi'])) {
    $_SESSION['transaksi'] = [];
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) ke dalam session.
 *
 * @param string $type    Jenis notifikasi: 'success', 'warning', atau 'error'
 * @param string $message Isi pesan yang akan ditampilkan satu kali
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan langsung menghapus flash message dari session (sekali tampil).
 *
 * @return array{type: string, message: string}|null
 */
function getFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return [
        'type'    => (string) ($flash['type'] ?? 'success'),
        'message' => (string) ($flash['message'] ?? ''),
    ];
}
