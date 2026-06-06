<?php
// sidebar.php — Admin Panel
$current = basename($_SERVER['PHP_SELF']);

$badge_menunggu   = 0;
$badge_pengajuan  = 0;

if (isset($conn)) {
    $r = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='menunggu'");
    if ($r) $badge_menunggu = (int)$r->fetch_assoc()['c'];

    $r2 = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='disewa' AND status_pengembalian='diajukan'");
    if ($r2) $badge_pengajuan = (int)$r2->fetch_assoc()['c'];
}
$badge_total = $badge_menunggu + $badge_pengajuan;
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🚗</div>
        <div class="brand-text">
            <h2>RentalMobil</h2>
            <span>Admin Panel</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Utama</div>
        <a href="dashboard.php" class="nav-item <?= $current==='dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span> <span>Dashboard</span>
        </a>

        <div class="nav-section-title">Manajemen</div>
        <a href="mobil.php" class="nav-item <?= $current==='mobil.php' ? 'active' : '' ?>">
            <span class="nav-icon">🚗</span> <span>Data Mobil</span>
        </a>
        <a href="user.php" class="nav-item <?= $current==='user.php' ? 'active' : '' ?>">
            <span class="nav-icon">👥</span> <span>Data User</span>
        </a>

        <div class="nav-section-title">Transaksi</div>
        <a href="penyewaan.php" class="nav-item <?= $current==='penyewaan.php' ? 'active' : '' ?>"
           style="position:relative">
            <span class="nav-icon">📋</span>
            <span>Data Penyewaan</span>
            <?php if ($badge_menunggu > 0): ?>
            <span class="nav-badge" style="background:#f59e0b;animation:badgePulse 1.5s infinite">
                <?= $badge_menunggu ?>
            </span>
            <?php endif; ?>
        </a>
        <a href="pengembalian.php" class="nav-item <?= $current==='pengembalian.php' ? 'active' : '' ?>"
           style="position:relative">
            <span class="nav-icon">🔄</span>
            <span>Pengembalian</span>
            <?php if ($badge_pengajuan > 0): ?>
            <span class="nav-badge" style="background:#f59e0b;animation:badgePulse 1.5s infinite">
                <?= $badge_pengajuan ?>
            </span>
            <?php endif; ?>
        </a>
        <a href="laporan.php" class="nav-item <?= $current==='laporan.php' ? 'active' : '' ?>">
            <span class="nav-icon">📈</span> <span>Laporan</span>
        </a>
    </nav>

    <?php if ($badge_menunggu > 0): ?>
    <div style="margin:0 12px 10px;background:#fff7ed;border:1px solid #fed7aa;border-radius:10px;padding:11px 14px;font-size:12.5px;color:#92400e">
        🔔 <strong><?= $badge_menunggu ?> pengajuan sewa</strong> baru menunggu konfirmasi.
        <a href="penyewaan.php?tab=menunggu" style="display:block;margin-top:6px;color:#c2410c;font-weight:700;text-decoration:none">Konfirmasi sekarang →</a>
    </div>
    <?php endif; ?>

    <?php if ($badge_pengajuan > 0): ?>
    <div style="margin:0 12px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:11px 14px;font-size:12.5px;color:#166534">
        🔄 <strong><?= $badge_pengajuan ?> pengajuan</strong> pengembalian menunggu konfirmasi.
        <a href="pengembalian.php" style="display:block;margin-top:6px;color:#15803d;font-weight:700;text-decoration:none">Proses sekarang →</a>
    </div>
    <?php endif; ?>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?></div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
        <a href="../includes/logout.php" class="btn btn-secondary btn-sm btn-block">
            🚪 Keluar
        </a>
    </div>
</aside>

<style>
@keyframes badgePulse {
    0%,100% { transform:scale(1); opacity:1; }
    50%      { transform:scale(1.2); opacity:.8; }
}
</style>