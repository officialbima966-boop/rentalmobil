<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_admin();

$tgl_dari   = $_GET['dari']   ?? date('Y-m-01');
$tgl_sampai = $_GET['sampai'] ?? date('Y-m-d');
$export     = $_GET['export'] ?? '';

$data = $conn->query("
    SELECT p.*, u.nama AS nama_user, m.nama_mobil, m.harga_sewa,
           (p.jumlah_sewa * m.harga_sewa) AS subtotal
    FROM penyewaan p
    JOIN user u ON p.id_user = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.tanggal_sewa BETWEEN '$tgl_dari' AND '$tgl_sampai'
    ORDER BY p.tanggal_sewa DESC
");

$stats = $conn->query("
    SELECT COUNT(*) AS total_transaksi,
           SUM(p.jumlah_sewa) AS total_unit,
           SUM(p.jumlah_sewa * m.harga_sewa) AS total_pendapatan,
           SUM(p.denda) AS total_denda,
           SUM(CASE WHEN p.status='disewa' THEN 1 ELSE 0 END) AS masih_disewa,
           SUM(CASE WHEN p.status='dikembalikan' THEN 1 ELSE 0 END) AS sudah_kembali
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.tanggal_sewa BETWEEN '$tgl_dari' AND '$tgl_sampai'
")->fetch_assoc();

$per_mobil = $conn->query("
    SELECT m.nama_mobil, COUNT(*) AS jml_transaksi,
           SUM(p.jumlah_sewa) AS jml_unit,
           SUM(p.jumlah_sewa * m.harga_sewa) AS total_pendapatan
    FROM penyewaan p JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.tanggal_sewa BETWEEN '$tgl_dari' AND '$tgl_sampai'
    GROUP BY m.id_mobil ORDER BY jml_unit DESC
");

// Daily trend for chart
$daily = $conn->query("
    SELECT DATE_FORMAT(p.tanggal_sewa,'%d/%m') AS hari, COUNT(*) AS jml
    FROM penyewaan p
    WHERE p.tanggal_sewa BETWEEN '$tgl_dari' AND '$tgl_sampai'
    GROUP BY p.tanggal_sewa ORDER BY p.tanggal_sewa ASC
    LIMIT 30
");
$daily_labels = []; $daily_data = [];
while ($row = $daily->fetch_assoc()) {
    $daily_labels[] = $row['hari'];
    $daily_data[]   = (int)$row['jml'];
}

// Handle CSV export
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_'.date('Ymd').'_'.$tgl_dari.'_to_'.$tgl_sampai.'.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM for Excel
    fputcsv($out, ['#','Penyewa','Mobil','Jml Unit','Tgl Sewa','Status','Subtotal','Denda']);
    $no = 1;
    // Re-fetch for export
    $exp_data = $conn->query("
        SELECT p.*, u.nama AS nama_user, m.nama_mobil, m.harga_sewa,
               (p.jumlah_sewa * m.harga_sewa) AS subtotal
        FROM penyewaan p
        JOIN user u ON p.id_user = u.id_user
        JOIN mobil m ON p.id_mobil = m.id_mobil
        WHERE p.tanggal_sewa BETWEEN '$tgl_dari' AND '$tgl_sampai'
        ORDER BY p.tanggal_sewa DESC
    ");
    while ($r = $exp_data->fetch_assoc()) {
        fputcsv($out, [
            $no++,
            $r['nama_user'],
            $r['nama_mobil'],
            $r['jumlah_sewa'],
            $r['tanggal_sewa'],
            $r['status'],
            $r['subtotal'],
            $r['denda']
        ]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Penyewaan — RentalMobil Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
@media print {
    .sidebar, .topbar, .filter-bar, .btn, .topbar-right, .no-print { display:none !important; }
    .main-content { margin:0 !important; }
    .page-content { padding:0 !important; }
    body { background:#fff; }
}
.report-grid { display:grid; grid-template-columns:1fr 280px; gap:20px; align-items:start; }
.per-mobil-bar { height:6px;border-radius:20px;background:var(--border-light);margin-top:6px; }
.per-mobil-fill { height:100%;border-radius:20px;background:var(--brand); }
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">📈 Laporan Penyewaan</div>
                <div class="topbar-subtitle">Rekap transaksi <?= tgl_indo($tgl_dari) ?> — <?= tgl_indo($tgl_sampai) ?></div>
            </div>
            <div class="topbar-right no-print">
                <a href="?dari=<?= $tgl_dari ?>&sampai=<?= $tgl_sampai ?>&export=csv" class="btn btn-secondary btn-sm">
                    ⬇️ Export CSV
                </a>
                <button class="btn btn-primary btn-sm" onclick="window.print()">🖨️ Cetak</button>
            </div>
        </div>

        <div class="page-content">
            <!-- Filter -->
            <form method="GET" class="filter-bar no-print" style="margin-bottom:20px">
                <div class="form-group" style="margin:0">
                    <label class="form-label" style="margin-bottom:6px">Dari Tanggal</label>
                    <input type="date" name="dari" class="form-control" value="<?= $tgl_dari ?>">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label" style="margin-bottom:6px">Sampai Tanggal</label>
                    <input type="date" name="sampai" class="form-control" value="<?= $tgl_sampai ?>">
                </div>
                <div style="align-self:flex-end">
                    <button type="submit" class="btn btn-primary">📊 Tampilkan</button>
                </div>
                <!-- Quick presets -->
                <div style="display:flex;gap:6px;align-self:flex-end;flex-wrap:wrap">
                    <?php
                    $presets = [
                        'Hari ini' => [date('Y-m-d'), date('Y-m-d')],
                        '7 Hari'   => [date('Y-m-d', strtotime('-6 days')), date('Y-m-d')],
                        'Bulan ini'=> [date('Y-m-01'), date('Y-m-d')],
                        'Bulan lalu'=> [date('Y-m-01', strtotime('last month')), date('Y-m-t', strtotime('last month'))],
                    ];
                    foreach ($presets as $label => $range): ?>
                    <a href="?dari=<?= $range[0] ?>&sampai=<?= $range[1] ?>" class="btn btn-secondary btn-sm"><?= $label ?></a>
                    <?php endforeach; ?>
                </div>
            </form>

            <!-- Summary Stats -->
            <div class="stats-grid" style="margin-bottom:24px">
                <div class="stat-card-colored sc-blue">
                    <div class="sc-icon">📋</div>
                    <div>
                        <div class="sc-value"><?= $stats['total_transaksi'] ?? 0 ?></div>
                        <div class="sc-label">Total Transaksi</div>
                    </div>
                </div>
                <div class="stat-card-colored sc-teal">
                    <div class="sc-icon">🚗</div>
                    <div>
                        <div class="sc-value"><?= $stats['total_unit'] ?? 0 ?></div>
                        <div class="sc-label">Unit Disewa</div>
                    </div>
                </div>
                <div class="stat-card-colored sc-green">
                    <div class="sc-icon">💰</div>
                    <div>
                        <div class="sc-value" style="font-size:15px"><?= rupiah($stats['total_pendapatan'] ?? 0) ?></div>
                        <div class="sc-label">Est. Pendapatan</div>
                    </div>
                </div>
                <div class="stat-card-colored sc-rose">
                    <div class="sc-icon">⚠️</div>
                    <div>
                        <div class="sc-value" style="font-size:15px"><?= rupiah($stats['total_denda'] ?? 0) ?></div>
                        <div class="sc-label">Total Denda</div>
                    </div>
                </div>
            </div>

            <!-- Status breakdown -->
            <?php if (($stats['total_transaksi'] ?? 0) > 0): ?>
            <div class="card mb-24" style="margin-bottom:20px">
                <div class="card-header"><span class="card-title">📊 Tren Harian</span></div>
                <div style="padding:16px 20px 20px;height:180px;position:relative">
                    <canvas id="dailyChart"></canvas>
                </div>
            </div>
            <?php endif; ?>

            <div class="report-grid">
                <!-- Detail Transaksi -->
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Detail Transaksi
                            <span class="badge badge-primary" style="margin-left:6px"><?= $data->num_rows ?></span>
                        </span>
                        <span class="text-muted" style="font-size:12px">
                            <?= tgl_indo($tgl_dari) ?> — <?= tgl_indo($tgl_sampai) ?>
                        </span>
                    </div>
                    <div class="card-body" style="padding:0">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th><th>Penyewa</th><th>Mobil</th>
                                        <th>Jml</th><th>Tgl Sewa</th><th>Status</th>
                                        <th>Subtotal</th><th>Denda</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($data->num_rows === 0): ?>
                                    <tr><td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-icon">📭</div>
                                            <div class="empty-title">Tidak ada data pada periode ini</div>
                                            <div class="empty-desc">Coba ubah rentang tanggal</div>
                                        </div>
                                    </td></tr>
                                <?php else: $no=1; while ($r = $data->fetch_assoc()): ?>
                                    <tr>
                                        <td class="text-muted" style="font-size:12px"><?= $no++ ?></td>
                                        <td><strong><?= htmlspecialchars($r['nama_user']) ?></strong></td>
                                        <td><?= htmlspecialchars($r['nama_mobil']) ?></td>
                                        <td><span class="badge badge-muted"><?= $r['jumlah_sewa'] ?></span></td>
                                        <td style="font-size:13px"><?= tgl_indo($r['tanggal_sewa']) ?></td>
                                        <td>
                                            <?= $r['status']==='disewa'
                                                ? '<span class="badge badge-warning">⏳ Disewa</span>'
                                                : '<span class="badge badge-success">✅ Kembali</span>' ?>
                                        </td>
                                        <td style="font-weight:600;color:var(--brand)"><?= rupiah($r['subtotal']) ?></td>
                                        <td>
                                            <?= $r['denda']>0
                                                ? '<strong class="text-danger">'.rupiah($r['denda']).'</strong>'
                                                : '<span class="text-muted">—</span>' ?>
                                        </td>
                                    </tr>
                                <?php endwhile; endif; ?>
                                </tbody>
                                <?php if ($data->num_rows > 0): ?>
                                <tfoot style="background:#f8fafc">
                                    <tr>
                                        <td colspan="6" style="padding:12px 16px;font-weight:700;font-size:13px;color:var(--text-2)">TOTAL</td>
                                        <td style="padding:12px 16px;font-weight:800;color:var(--brand)"><?= rupiah($stats['total_pendapatan']??0) ?></td>
                                        <td style="padding:12px 16px;font-weight:800;color:var(--danger)"><?= rupiah($stats['total_denda']??0) ?></td>
                                    </tr>
                                </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Per Mobil -->
                <div style="display:flex;flex-direction:column;gap:16px">
                    <div class="card">
                        <div class="card-header"><span class="card-title">🏆 Per Mobil</span></div>
                        <div class="card-body" style="padding:14px 18px">
                        <?php
                        $pm_rows = [];
                        while ($pm = $per_mobil->fetch_assoc()) $pm_rows[] = $pm;
                        $max_unit = count($pm_rows) ? max(array_column($pm_rows,'jml_unit')) : 1;
                        if (count($pm_rows) === 0): ?>
                            <div class="empty-state" style="padding:20px">
                                <div class="empty-icon">🚗</div>
                                <div class="empty-title">Belum ada data</div>
                            </div>
                        <?php else: foreach ($pm_rows as $i => $pm): ?>
                            <div style="margin-bottom:14px">
                                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px">
                                    <span style="font-size:13px;font-weight:600">
                                        <?= $i===0?'🥇':($i===1?'🥈':($i===2?'🥉':'')) ?>
                                        <?= htmlspecialchars($pm['nama_mobil']) ?>
                                    </span>
                                    <div style="text-align:right">
                                        <span style="font-size:12px;color:var(--text-3)"><?= $pm['jml_unit'] ?> unit</span>
                                    </div>
                                </div>
                                <div class="per-mobil-bar">
                                    <div class="per-mobil-fill" style="width:<?= round($pm['jml_unit']/$max_unit*100) ?>%;background:<?= $i===0?'#f59e0b':($i===1?'#94a3b8':($i===2?'#b45309':'var(--brand)')) ?>"></div>
                                </div>
                                <div style="font-size:11px;color:var(--text-3);margin-top:3px"><?= $pm['jml_transaksi'] ?> transaksi · <?= rupiah($pm['total_pendapatan']) ?></div>
                            </div>
                        <?php endforeach; endif; ?>
                        </div>
                    </div>

                    <!-- Summary card -->
                    <div class="card">
                        <div class="card-header"><span class="card-title">📊 Ringkasan Status</span></div>
                        <div class="card-body" style="padding:14px 18px">
                            <div style="display:flex;justify-content:space-between;margin-bottom:12px">
                                <span style="font-size:13px">⏳ Masih Disewa</span>
                                <span style="font-weight:700;color:var(--warning)"><?= $stats['masih_disewa'] ?? 0 ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between;margin-bottom:12px">
                                <span style="font-size:13px">✅ Sudah Kembali</span>
                                <span style="font-weight:700;color:var(--success)"><?= $stats['sudah_kembali'] ?? 0 ?></span>
                            </div>
                            <div style="display:flex;justify-content:space-between;padding-top:12px;border-top:1px solid var(--border-light)">
                                <span style="font-size:13px;font-weight:700">Total Grand</span>
                                <span style="font-weight:800;color:var(--brand);font-size:14px">
                                    <?= rupiah(($stats['total_pendapatan']??0) + ($stats['total_denda']??0)) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
<?php if (count($daily_labels) > 0): ?>
const ctx = document.getElementById('dailyChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($daily_labels) ?>,
        datasets: [{
            label: 'Transaksi',
            data: <?= json_encode($daily_data) ?>,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59,130,246,.1)',
            borderWidth: 2,
            tension: .4,
            fill: true,
            pointBackgroundColor: '#3b82f6',
            pointRadius: 4,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display:false } },
        scales: {
            y: { grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{size:11},stepSize:1}, beginAtZero:true },
            x: { grid:{display:false}, ticks:{font:{size:10}} }
        }
    }
});
<?php endif; ?>
</script>
</body>
</html>