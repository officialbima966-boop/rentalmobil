<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_penyewa();

$id_user = $_SESSION['id_user'];
$total_sewa = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE id_user=$id_user")->fetch_assoc()['c'];
$aktif_sewa = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE id_user=$id_user AND status='disewa'")->fetch_assoc()['c'];
$total_denda = $conn->query("SELECT COALESCE(SUM(denda),0) AS c FROM penyewaan WHERE id_user=$id_user")->fetch_assoc()['c'];

$recent = $conn->query("
    SELECT p.*, m.nama_mobil
    FROM penyewaan p JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.id_user = $id_user
    ORDER BY p.id_sewa DESC LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard Penyewa — Rental Mobil</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">🏠 Beranda</div>
                <div class="topbar-subtitle">Halo, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋</div>
            </div>
            <a href="mobil.php" class="btn btn-primary btn-sm">🚗 Sewa Mobil</a>
        </div>

        <div class="page-content">
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue">📋</div>
                    <div>
                        <div class="stat-value"><?= $total_sewa ?></div>
                        <div class="stat-label">Total Penyewaan</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">⏳</div>
                    <div>
                        <div class="stat-value"><?= $aktif_sewa ?></div>
                        <div class="stat-label">Sedang Disewa</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red">💸</div>
                    <div>
                        <div class="stat-value" style="font-size:16px"><?= rupiah($total_denda) ?></div>
                        <div class="stat-label">Total Denda</div>
                    </div>
                </div>
            </div>

            <!-- Quick actions -->
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px">
                <a href="mobil.php" style="text-decoration:none">
                    <div class="card" style="padding:24px;text-align:center;cursor:pointer;transition:.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                        <div style="font-size:40px;margin-bottom:8px">🚗</div>
                        <div style="font-weight:700;font-size:15px">Lihat Katalog Mobil</div>
                        <div class="text-muted" style="font-size:12px;margin-top:4px">Pilih dan sewa mobil sekarang</div>
                    </div>
                </a>
                <a href="riwayat.php" style="text-decoration:none">
                    <div class="card" style="padding:24px;text-align:center;cursor:pointer;transition:.2s" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform=''">
                        <div style="font-size:40px;margin-bottom:8px">📋</div>
                        <div style="font-weight:700;font-size:15px">Riwayat Penyewaan</div>
                        <div class="text-muted" style="font-size:12px;margin-top:4px">Lihat semua transaksi kamu</div>
                    </div>
                </a>
            </div>

            <!-- Recent -->
            <?php if ($recent->num_rows > 0): ?>
            <div class="card">
                <div class="card-header">
                    <span class="card-title">📋 Penyewaan Terakhir</span>
                    <a href="riwayat.php" class="btn btn-outline btn-sm">Lihat Semua</a>
                </div>
                <div class="card-body" style="padding:0">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Mobil</th><th>Tgl Sewa</th><th>Tgl Kembali</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                            <?php while ($r = $recent->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['nama_mobil']) ?></strong></td>
                                    <td><?= tgl_indo($r['tanggal_sewa']) ?></td>
                                    <td><?= tgl_indo($r['tanggal_kembali']) ?></td>
                                    <td>
                                        <?= $r['status']==='disewa'
                                            ? '<span class="badge badge-warning">⏳ Disewa</span>'
                                            : '<span class="badge badge-success">✅ Kembali</span>' ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
