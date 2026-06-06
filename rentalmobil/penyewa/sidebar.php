<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">🚗</div>
        <div class="brand-text">
            <h2>RentalMobil</h2>
            <span>Portal Penyewa</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-title">Menu</div>
        <a href="dashboard.php" class="nav-item <?= $current === 'dashboard.php' ? 'active' : '' ?>">
            <span class="nav-icon">🏠</span> Beranda
        </a>
        <a href="mobil.php" class="nav-item <?= $current === 'mobil.php' ? 'active' : '' ?>">
            <span class="nav-icon">🚗</span> Katalog Mobil
        </a>
        <a href="riwayat.php" class="nav-item <?= $current === 'riwayat.php' ? 'active' : '' ?>">
            <span class="nav-icon">📋</span> Riwayat Sewa
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($_SESSION['nama'], 0, 1)) ?></div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($_SESSION['nama']) ?></div>
                <div class="user-role">Penyewa</div>
            </div>
        </div>
        <a href="../includes/logout.php" class="btn btn-secondary btn-sm btn-block">
            🚪 Keluar
        </a>
    </div>
</aside>
