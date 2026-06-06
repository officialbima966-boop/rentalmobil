<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_admin();

// Stats
$total_mobil   = $conn->query("SELECT COUNT(*) AS c FROM mobil")->fetch_assoc()['c'];
$total_user    = $conn->query("SELECT COUNT(*) AS c FROM user WHERE role='penyewa'")->fetch_assoc()['c'];
$total_sewa    = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='disewa'")->fetch_assoc()['c'];
$total_kembali = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='dikembalikan'")->fetch_assoc()['c'];
$total_denda   = $conn->query("SELECT COALESCE(SUM(denda),0) AS c FROM penyewaan")->fetch_assoc()['c'];
$total_overdue = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='disewa' AND tanggal_kembali < CURDATE()")->fetch_assoc()['c'];

// Monthly revenue (last 6 months)
$monthly = $conn->query("
    SELECT DATE_FORMAT(p.tanggal_sewa,'%b') AS bulan,
           MONTH(p.tanggal_sewa) AS bln_num,
           SUM(p.jumlah_sewa * m.harga_sewa) AS total
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.tanggal_sewa >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    GROUP BY bln_num, bulan
    ORDER BY bln_num ASC
");
$chart_labels = []; $chart_data = [];
while ($row = $monthly->fetch_assoc()) {
    $chart_labels[] = $row['bulan'];
    $chart_data[]   = (int)$row['total'];
}

// Top mobil
$top_mobil = $conn->query("
    SELECT m.nama_mobil, COUNT(p.id_sewa) AS total_sewa,
           SUM(p.jumlah_sewa) AS total_unit
    FROM penyewaan p JOIN mobil m ON p.id_mobil = m.id_mobil
    GROUP BY m.id_mobil ORDER BY total_sewa DESC LIMIT 5
");

// Recent rentals
$recent = $conn->query("
    SELECT p.*, u.nama AS nama_user, m.nama_mobil, m.harga_sewa
    FROM penyewaan p
    JOIN user u ON p.id_user = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    ORDER BY p.id_sewa DESC LIMIT 6
");

// Overdue list
$overdue_list = $conn->query("
    SELECT p.*, u.nama AS nama_user, m.nama_mobil,
           DATEDIFF(CURDATE(), p.tanggal_kembali) AS hari_telat
    FROM penyewaan p
    JOIN user u ON p.id_user = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.status='disewa' AND p.tanggal_kembali < CURDATE()
    ORDER BY hari_telat DESC LIMIT 4
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — RentalMobil Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
/* Dashboard-specific */
.welcome-banner {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #2563eb 100%);
    border-radius: var(--radius-lg);
    padding: 28px 32px;
    display: flex; align-items: center; justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
    overflow: hidden;
    position: relative;
}
.welcome-banner::before {
    content: '🚗';
    position: absolute; right: 140px; top: 50%;
    transform: translateY(-50%);
    font-size: 80px; opacity: .07;
    pointer-events: none;
}
.welcome-banner::after {
    content: '';
    position: absolute; right: -30px; top: -30px;
    width: 160px; height: 160px;
    border-radius: 50%;
    background: rgba(255,255,255,.05);
    pointer-events: none;
}
.wb-text h2 {
    font-family: var(--font-display);
    font-size: 22px; font-weight: 800; color: #fff;
    letter-spacing: -0.5px;
}
.wb-text p { font-size: 14px; color: #93c5fd; margin-top: 6px; }
.wb-actions { display: flex; gap: 10px; flex-shrink: 0; }
.btn-white {
    background: rgba(255,255,255,.15);
    color: #fff; border: 1.5px solid rgba(255,255,255,.2);
    border-radius: var(--radius-sm);
    padding: 9px 18px; font-size: 13px; font-weight: 600;
    cursor: pointer; transition: background .15s;
    display: inline-flex; align-items: center; gap: 6px;
    text-decoration: none;
}
.btn-white:hover { background: rgba(255,255,255,.25); }
.btn-white-solid {
    background: #fff; color: #1e3a5f;
    border-radius: var(--radius-sm);
    padding: 9px 18px; font-size: 13px; font-weight: 700;
    cursor: pointer; transition: opacity .15s;
    display: inline-flex; align-items: center; gap: 6px;
    text-decoration: none;
}
.btn-white-solid:hover { opacity: .9; }

.dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 320px;
    gap: 20px;
    align-items: start;
}
.chart-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm); }
.chart-wrap { padding: 16px 20px 20px; height: 240px; position: relative; }

.activity-item {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 14px 20px;
    border-bottom: 1px solid var(--border-light);
    transition: background .12s;
}
.activity-item:last-child { border-bottom: none; }
.activity-item:hover { background: #f8fafc; }
.activity-dot {
    width: 36px; height: 36px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 15px; flex-shrink: 0;
}
.activity-dot-warn { background: #fef3c7; }
.activity-dot-success { background: #dcfce7; }
.activity-dot-danger { background: #fee2e2; }
.activity-name { font-size: 13.5px; font-weight: 600; color: var(--text); }
.activity-meta { font-size: 12px; color: var(--text-3); margin-top: 2px; }

.overdue-item {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 20px;
    border-bottom: 1px solid var(--border-light);
    transition: background .12s;
}
.overdue-item:hover { background: #fef2f2; }
.overdue-item:last-child { border-bottom: none; }
.overdue-avatar {
    width: 36px; height: 36px; border-radius: 50%;
    background: linear-gradient(135deg, #881337, #f43f5e);
    color: #fff; display: flex; align-items: center; justify-content: center;
    font-size: 13px; font-weight: 700; flex-shrink: 0;
}
.overdue-name { font-size: 13px; font-weight: 600; color: var(--text); }
.overdue-detail { font-size: 11.5px; color: var(--text-3); margin-top: 1px; }
.overdue-badge { margin-left: auto; }

.quick-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.qa-item {
    display: flex; flex-direction: column; align-items: center; gap: 8px;
    padding: 16px 12px;
    background: var(--bg);
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    cursor: pointer; transition: all .15s;
    text-decoration: none; color: var(--text);
    text-align: center;
}
.qa-item:hover { border-color: var(--brand); background: var(--brand-light); color: var(--brand); }
.qa-icon { font-size: 24px; }
.qa-label { font-size: 12px; font-weight: 600; }

.top-mobil-bar {
    height: 6px; border-radius: 20px;
    background: var(--border-light); margin-top: 6px; overflow: hidden;
}
.top-mobil-fill { height: 100%; border-radius: 20px; background: var(--brand); }
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">📊 Dashboard</div>
                <div class="topbar-subtitle"><?= date('l, d F Y') ?></div>
            </div>
            <div class="topbar-right">
                <?php if ($total_overdue > 0): ?>
                <a href="pengembalian.php" class="badge badge-danger" style="font-size:12px;padding:6px 12px">
                    ⚠️ <?= $total_overdue ?> terlambat
                </a>
                <?php endif; ?>
                <span class="badge badge-primary" style="font-size:12px;padding:6px 12px">
                    👋 <?= htmlspecialchars($_SESSION['nama']) ?>
                </span>
            </div>
        </div>

        <div class="page-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <div class="wb-text">
                    <h2>Selamat datang kembali!</h2>
                    <p>Anda memiliki <strong style="color:#fff"><?= $total_sewa ?> penyewaan aktif</strong>
                       <?= $total_overdue > 0 ? 'dan <strong style="color:#fca5a5">'.$total_overdue.' terlambat</strong>' : '' ?> hari ini.</p>
                </div>
                <div class="wb-actions">
                    <a href="penyewaan.php" class="btn-white">📋 Data Sewa</a>
                    <a href="pengembalian.php" class="btn-white-solid">🔄 Proses Kembali</a>
                </div>
            </div>

            <!-- Stat Cards -->
            <div class="stats-grid" style="margin-bottom:24px">
                <div class="stat-card-colored sc-blue">
                    <div class="sc-icon">🚗</div>
                    <div>
                        <div class="sc-value"><?= $total_mobil ?></div>
                        <div class="sc-label">Jenis Mobil</div>
                    </div>
                </div>
                <div class="stat-card-colored sc-teal">
                    <div class="sc-icon">👥</div>
                    <div>
                        <div class="sc-value"><?= $total_user ?></div>
                        <div class="sc-label">Penyewa Terdaftar</div>
                    </div>
                </div>
                <div class="stat-card-colored sc-amber">
                    <div class="sc-icon">⏳</div>
                    <div>
                        <div class="sc-value"><?= $total_sewa ?></div>
                        <div class="sc-label">Sedang Disewa</div>
                        <?php if ($total_overdue > 0): ?>
                        <div class="sc-trend">⚠️ <?= $total_overdue ?> terlambat</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="stat-card-colored sc-violet">
                    <div class="sc-icon">✅</div>
                    <div>
                        <div class="sc-value"><?= $total_kembali ?></div>
                        <div class="sc-label">Sudah Kembali</div>
                    </div>
                </div>
                <div class="stat-card-colored sc-rose">
                    <div class="sc-icon">💸</div>
                    <div>
                        <div class="sc-value" style="font-size:16px"><?= rupiah($total_denda) ?></div>
                        <div class="sc-label">Total Denda</div>
                    </div>
                </div>
            </div>

            <!-- Main Grid -->
            <div class="dashboard-grid">
                <!-- Left column -->
                <div style="display:flex;flex-direction:column;gap:20px">

                    <!-- Revenue Chart -->
                    <div class="chart-card">
                        <div class="card-header">
                            <span class="card-title">📈 Estimasi Pendapatan 6 Bulan Terakhir</span>
                        </div>
                        <div class="chart-wrap">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>

                    <!-- Recent Rentals -->
                    <div class="card">
                        <div class="card-header">
                            <span class="card-title">🕐 Penyewaan Terbaru</span>
                            <a href="penyewaan.php" class="btn btn-outline btn-sm">Lihat Semua</a>
                        </div>
                        <div class="card-body" style="padding:0">
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Penyewa</th><th>Mobil</th>
                                            <th>Tgl Sewa</th><th>Tgl Kembali</th><th>Status</th><th>Denda</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php if ($recent->num_rows === 0): ?>
                                        <tr><td colspan="6"><div class="empty-state">
                                            <div class="empty-icon">📋</div>
                                            <div class="empty-title">Belum ada penyewaan</div>
                                        </div></td></tr>
                                    <?php else: while ($r = $recent->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <div style="display:flex;align-items:center;gap:8px">
                                                    <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#1e3a5f,#3b82f6);display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;font-weight:700;flex-shrink:0">
                                                        <?= strtoupper(substr($r['nama_user'],0,1)) ?>
                                                    </div>
                                                    <strong><?= htmlspecialchars($r['nama_user']) ?></strong>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($r['nama_mobil']) ?><br>
                                                <small class="text-muted"><?= $r['jumlah_sewa'] ?> unit</small>
                                            </td>
                                            <td><?= tgl_indo($r['tanggal_sewa']) ?></td>
                                            <td><?= tgl_indo($r['tanggal_kembali']) ?></td>
                                            <td>
                                                <?php
                                                $overdue = $r['status']==='disewa' && strtotime($r['tanggal_kembali']) < time();
                                                if ($r['status']==='disewa'): ?>
                                                <span class="badge <?= $overdue ? 'badge-danger' : 'badge-warning' ?>">
                                                    <?= $overdue ? '⚠️ Telat' : '⏳ Disewa' ?>
                                                </span>
                                                <?php else: ?>
                                                <span class="badge badge-success">✅ Kembali</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?= $r['denda'] > 0
                                                    ? '<span class="text-danger fw-bold">'.rupiah($r['denda']).'</span>'
                                                    : '<span class="text-muted">—</span>' ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right column -->
                <div style="display:flex;flex-direction:column;gap:20px">
                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header"><span class="card-title">⚡ Aksi Cepat</span></div>
                        <div class="card-body">
                            <div class="quick-actions">
                                <a href="mobil.php" class="qa-item">
                                    <span class="qa-icon">🚗</span>
                                    <span class="qa-label">Tambah Mobil</span>
                                </a>
                                <a href="user.php" class="qa-item">
                                    <span class="qa-icon">👤</span>
                                    <span class="qa-label">Tambah User</span>
                                </a>
                                <a href="pengembalian.php" class="qa-item">
                                    <span class="qa-icon">🔄</span>
                                    <span class="qa-label">Pengembalian</span>
                                </a>
                                <a href="laporan.php" class="qa-item">
                                    <span class="qa-icon">📊</span>
                                    <span class="qa-label">Lihat Laporan</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Top Mobil -->
                    <div class="card">
                        <div class="card-header"><span class="card-title">🏆 Mobil Terpopuler</span></div>
                        <div class="card-body" style="padding:16px 20px">
                            <?php
                            $top_rows = [];
                            while ($tm = $top_mobil->fetch_assoc()) $top_rows[] = $tm;
                            $max_unit = count($top_rows) ? max(array_column($top_rows,'total_unit')) : 1;
                            foreach ($top_rows as $i => $tm): ?>
                            <div style="margin-bottom:14px">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                                    <span style="font-size:13px;font-weight:600">
                                        <?= $i===0 ? '🥇' : ($i===1 ? '🥈' : ($i===2 ? '🥉' : '')) ?>
                                        <?= htmlspecialchars($tm['nama_mobil']) ?>
                                    </span>
                                    <span style="font-size:12px;color:var(--text-3)"><?= $tm['total_unit'] ?> unit</span>
                                </div>
                                <div class="top-mobil-bar">
                                    <div class="top-mobil-fill" style="width:<?= round($tm['total_unit']/$max_unit*100) ?>%;background:<?= $i===0 ? '#f59e0b' : ($i===1 ? '#94a3b8' : ($i===2 ? '#b45309' : 'var(--brand)')) ?>"></div>
                                </div>
                            </div>
                            <?php endforeach; if (!count($top_rows)): ?>
                            <div class="empty-state" style="padding:20px">
                                <div class="empty-icon">🚗</div>
                                <div class="empty-title">Belum ada data</div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Overdue Alert -->
                    <?php if ($overdue_list && $overdue_list->num_rows > 0): ?>
                    <div class="card" style="border:1.5px solid #fecaca">
                        <div class="card-header" style="background:#fef2f2">
                            <span class="card-title" style="color:#b91c1c">⚠️ Terlambat Kembali</span>
                            <a href="pengembalian.php" class="btn btn-danger btn-sm">Proses</a>
                        </div>
                        <?php while ($od = $overdue_list->fetch_assoc()): ?>
                        <div class="overdue-item">
                            <div class="overdue-avatar"><?= strtoupper(substr($od['nama_user'],0,1)) ?></div>
                            <div>
                                <div class="overdue-name"><?= htmlspecialchars($od['nama_user']) ?></div>
                                <div class="overdue-detail"><?= htmlspecialchars($od['nama_mobil']) ?></div>
                            </div>
                            <div class="overdue-badge">
                                <span class="badge badge-danger"><?= $od['hari_telat'] ?> hr</span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div><!-- /page-content -->
    </div>
</div>

<script>
// Revenue Chart
const ctx = document.getElementById('revenueChart').getContext('2d');
const labels = <?= json_encode($chart_labels) ?>;
const dataVals = <?= json_encode($chart_data) ?>;

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels.length ? labels : ['Belum ada data'],
        datasets: [{
            label: 'Estimasi Pendapatan (Rp)',
            data: dataVals.length ? dataVals : [0],
            backgroundColor: (ctx2) => {
                const grad = ctx2.chart.ctx.createLinearGradient(0, 0, 0, 200);
                grad.addColorStop(0, 'rgba(59,130,246,.85)');
                grad.addColorStop(1, 'rgba(59,130,246,.2)');
                return grad;
            },
            borderColor: '#3b82f6',
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: v => 'Rp ' + v.raw.toLocaleString('id-ID')
                }
            }
        },
        scales: {
            y: {
                grid: { color: 'rgba(0,0,0,.05)' },
                ticks: {
                    font: { size: 11 },
                    callback: v => 'Rp ' + (v/1000).toFixed(0) + 'rb'
                }
            },
            x: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
</script>
</body>
</html>