<?php
/**
 * includes/footer.php
 * Komponen penutup dokumen HTML & navigasi bawah khusus perangkat mobile (HP)
 * untuk aplikasi FinU — SAVING MONEY.
 */
$activePage = $activePage ?? 'index';
?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>FinU — SAVING MONEY &bull; Aplikasi Catatan Keuangan Pribadi (PHP Native &amp; PHP Session)</p>
        </div>
    </footer>

    <!-- Navigasi Bawah Khusus Mobile (tampil otomatis di layar HP <= 640px) -->
    <nav class="mobile-bottom-nav" aria-label="Navigasi Mobile">
        <a href="index.php" class="mobile-nav-item <?= $activePage === 'index' ? 'is-active' : '' ?>">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="16" rx="3"/>
                <path d="M7 9h10M7 13h6M7 17h4"/>
            </svg>
            <span>Transaksi</span>
        </a>
        <a href="tambah.php" class="mobile-nav-item mobile-nav-cta <?= $activePage === 'tambah' ? 'is-active' : '' ?>">
            <span class="mobile-nav-fab" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
            </span>
            <span>Tambah</span>
        </a>
        <a href="rekap.php" class="mobile-nav-item <?= $activePage === 'rekap' ? 'is-active' : '' ?>">
            <svg class="mobile-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3v18h18"/>
                <path d="M7 15l4-4 3 3 5-6"/>
            </svg>
            <span>Rekap</span>
        </a>
    </nav>
</body>
</html>
