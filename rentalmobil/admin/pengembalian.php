<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_admin();

$success = $error = '';
$info    = null;

// ── Konfirmasi Pengembalian dari Admin ──────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['konfirmasi_kembali'])) {
    $id_sewa = (int)$_POST['id_sewa'];
    $result  = $conn->query("CALL kembalikan_mobil($id_sewa)");
    if ($result) {
        $row = $result->fetch_assoc();
        if ($row['result'] === 'success') {
            $success = $row['message'];
            $info    = $row;
            // Update status_pengembalian
            $conn->query("UPDATE penyewaan SET status_pengembalian='dikonfirmasi' WHERE id_sewa=$id_sewa");
        } else {
            $error = $row['message'];
        }
    } else {
        $error = "Gagal memproses: " . $conn->error;
    }
    while ($conn->more_results()) $conn->next_result();
}

// ── Tolak / batalkan pengajuan ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tolak_pengajuan'])) {
    $id_sewa = (int)$_POST['id_sewa'];
    $conn->query("UPDATE penyewaan SET status_pengembalian=NULL, tgl_pengajuan_kembali=NULL, catatan_kembali=NULL WHERE id_sewa=$id_sewa AND status='disewa'");
    $success = "Pengajuan pengembalian telah dibatalkan.";
}

// ── Data: Pengajuan Pengembalian dari Penyewa ────────────────
$pengajuan = $conn->query("
    SELECT p.*, u.nama AS nama_user,
           m.nama_mobil, m.harga_sewa,
           DATEDIFF(CURDATE(), p.tanggal_kembali) AS hari_telat
    FROM penyewaan p
    JOIN user u ON p.id_user = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.status = 'disewa' AND p.status_pengembalian = 'diajukan'
    ORDER BY p.tgl_pengajuan_kembali ASC
");

// ── Data: Penyewaan Aktif (belum ajukan) ──────────────────────
$aktif = $conn->query("
    SELECT p.*, u.nama AS nama_user,
           m.nama_mobil, m.harga_sewa,
           DATEDIFF(CURDATE(), p.tanggal_kembali) AS hari_telat
    FROM penyewaan p
    JOIN user u ON p.id_user = u.id_user
    JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.status = 'disewa' AND (p.status_pengembalian IS NULL OR p.status_pengembalian != 'diajukan')
    ORDER BY p.tanggal_kembali ASC
");

$jml_pengajuan = $pengajuan->num_rows;
$jml_aktif     = $aktif->num_rows;
$total_overdue = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='disewa' AND tanggal_kembali < CURDATE()")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pengembalian — RentalMobil Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
/* ── Notifikasi box ── */
.notif-banner {
    background:linear-gradient(135deg,#fff7ed,#fef3c7);
    border:2px solid #f59e0b;
    border-radius:14px; padding:18px 22px;
    display:flex; align-items:center; gap:16px;
    margin-bottom:22px; box-shadow:0 4px 14px rgba(245,158,11,.15);
    animation: pulse-border 2s infinite;
}
@keyframes pulse-border {
    0%,100% { border-color:#f59e0b; box-shadow:0 4px 14px rgba(245,158,11,.15); }
    50%      { border-color:#d97706; box-shadow:0 4px 20px rgba(245,158,11,.3); }
}
.notif-icon { font-size:36px; flex-shrink:0; }
.notif-title { font-size:16px; font-weight:800; color:#92400e; margin-bottom:4px; }
.notif-sub   { font-size:13px; color:#b45309; }
.notif-count {
    margin-left:auto; background:#f59e0b; color:#fff;
    font-size:26px; font-weight:900; width:52px; height:52px;
    border-radius:50%; display:flex; align-items:center; justify-content:center;
    flex-shrink:0; box-shadow:0 4px 12px rgba(245,158,11,.4);
}

/* ── Request cards ── */
.req-list { display:flex; flex-direction:column; gap:14px; margin-bottom:28px; }

.req-card {
    background:#fff; border:1px solid #e2e8f0;
    border-radius:14px; overflow:hidden;
    box-shadow:0 2px 8px rgba(0,0,0,.06);
    transition:.2s;
}
.req-card:hover { box-shadow:0 6px 20px rgba(0,0,0,.1); }
.req-card.overdue { border-color:#fecaca; background:#fff8f8; }

.req-card-top {
    display:flex; align-items:center; gap:14px;
    padding:16px 20px;
}

.req-avatar {
    width:44px; height:44px; border-radius:50%;
    background:linear-gradient(135deg,#1e3a5f,#3b82f6);
    color:#fff; font-size:16px; font-weight:800;
    display:flex; align-items:center; justify-content:center;
    flex-shrink:0;
}
.req-avatar.late { background:linear-gradient(135deg,#881337,#f43f5e); }

.req-info { flex:1; }
.req-user { font-size:15px; font-weight:700; color:#1e293b; }
.req-car  { font-size:13px; color:#64748b; margin-top:2px; }
.req-time { font-size:11.5px; color:#94a3b8; margin-top:4px; }

.req-meta { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }

.meta-pill {
    padding:4px 11px; border-radius:20px;
    font-size:12px; font-weight:700; white-space:nowrap;
}
.mp-warn  { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }
.mp-ok    { background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; }
.mp-blue  { background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; }
.mp-red   { background:#fff1f2; color:#be123c; border:1px solid #fecdd3; }

.req-catatan {
    background:#f8fafc; border-top:1px solid #e2e8f0;
    padding:10px 20px; font-size:13px; color:#64748b;
    display:flex; gap:6px;
}

.req-actions {
    padding:12px 20px; background:#f8fafc;
    border-top:1px solid #e2e8f0;
    display:flex; gap:10px; align-items:center;
}

.btn-konfirmasi {
    display:inline-flex; align-items:center; gap:6px;
    padding:9px 18px; border-radius:9px;
    background:linear-gradient(135deg,#16a34a,#22c55e);
    color:#fff; border:none; font-size:13.5px; font-weight:700;
    cursor:pointer; transition:.2s; box-shadow:0 3px 10px rgba(22,163,74,.3);
}
.btn-konfirmasi:hover { opacity:.88; transform:translateY(-1px); }
.btn-konfirmasi.danger {
    background:linear-gradient(135deg,#dc2626,#ef4444);
    box-shadow:0 3px 10px rgba(220,38,38,.3);
}

.btn-tolak {
    display:inline-flex; align-items:center; gap:5px;
    padding:8px 16px; border-radius:9px;
    background:#fff; border:1px solid #d1d5db;
    color:#64748b; font-size:13px; font-weight:600;
    cursor:pointer; transition:.2s;
}
.btn-tolak:hover { border-color:#9ca3af; color:#374151; }

.denda-info {
    margin-left:auto;
    font-size:13px; color:#dc2626; font-weight:700;
    display:flex; align-items:center; gap:5px;
}

/* ── Stats row ── */
.stat-return { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:22px; }
.sr-item { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:16px 18px; box-shadow:0 2px 6px rgba(0,0,0,.04); }
.sr-val { font-size:26px; font-weight:800; line-height:1; }
.sr-label { font-size:12px; color:#64748b; margin-top:4px; }

/* ── Tabs ── */
.tab-bar { display:flex; gap:4px; margin-bottom:20px; background:#f1f5f9; border-radius:10px; padding:4px; }
.tab-btn {
    flex:1; padding:9px 16px; border-radius:8px;
    border:none; font-size:13.5px; font-weight:600;
    cursor:pointer; transition:.2s; background:transparent; color:#64748b;
}
.tab-btn.active { background:#fff; color:#1e293b; box-shadow:0 2px 6px rgba(0,0,0,.08); }
.tab-content { display:none; }
.tab-content.active { display:block; }

/* ── Confirm modal ── */
.confirm-overlay {
    display:none; position:fixed; inset:0; z-index:999;
    background:rgba(0,0,0,.5); backdrop-filter:blur(4px);
    align-items:center; justify-content:center; padding:20px;
}
.confirm-overlay.open { display:flex; }
.confirm-box {
    background:#fff; border-radius:16px;
    width:100%; max-width:420px;
    box-shadow:0 20px 60px rgba(0,0,0,.25);
    overflow:hidden; animation:cbIn .25s both;
}
@keyframes cbIn { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:none} }

.cb-header {
    padding:20px 24px; border-bottom:1px solid #e2e8f0;
    display:flex; align-items:center; gap:12px;
}
.cb-icon { font-size:28px; }
.cb-title { font-size:16px; font-weight:700; color:#1e293b; }
.cb-sub   { font-size:13px; color:#64748b; margin-top:2px; }

.cb-body { padding:20px 24px; }
.cb-row  {
    display:flex; justify-content:space-between; align-items:center;
    padding:9px 0; border-bottom:1px solid #f1f5f9; font-size:13.5px;
}
.cb-row:last-child { border-bottom:none; }
.cb-key  { color:#64748b; }
.cb-val  { font-weight:700; color:#1e293b; }
.cb-denda-row { background:#fff1f2; border-radius:8px; padding:12px 14px; margin-top:14px; text-align:center; }
.cb-denda-label { font-size:12px; color:#be123c; margin-bottom:4px; }
.cb-denda-val   { font-size:22px; font-weight:900; color:#dc2626; }

.cb-footer {
    padding:16px 24px; background:#f8fafc; border-top:1px solid #e2e8f0;
    display:flex; gap:10px; justify-content:flex-end;
}

/* ── overdue row ── */
.row-overdue td { background:#fff8f8; }
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">🔄 Pengembalian Mobil</div>
                <div class="topbar-subtitle">Notifikasi & konfirmasi pengembalian dari penyewa</div>
            </div>
            <?php if ($total_overdue > 0): ?>
            <div class="topbar-right">
                <span class="badge badge-danger" style="font-size:13px;padding:7px 14px">
                    ⚠️ <?= $total_overdue ?> unit terlambat!
                </span>
            </div>
            <?php endif; ?>
        </div>

        <div class="page-content">

            <!-- Alerts -->
            <?php if ($success): ?>
            <div class="alert alert-success" style="display:flex;gap:10px;align-items:flex-start">
                <span style="font-size:20px">✅</span>
                <div>
                    <strong><?= htmlspecialchars($success) ?></strong>
                    <?php if ($info && isset($info['hari_telat']) && $info['hari_telat'] > 0): ?>
                    <div style="margin-top:4px;font-size:13px">
                        Terlambat <strong><?= $info['hari_telat'] ?> hari</strong> — Denda dikenakan: <strong><?= isset($info['denda']) ? rupiah($info['denda']) : '—' ?></strong>
                    </div>
                    <?php else: ?>
                    <div style="margin-top:4px;font-size:13px">Dikembalikan tepat waktu ✓</div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- NOTIFIKASI PENGAJUAN -->
            <?php if ($jml_pengajuan > 0): ?>
            <div class="notif-banner">
                <div class="notif-icon">🔔</div>
                <div>
                    <div class="notif-title">Ada Pengajuan Pengembalian Baru!</div>
                    <div class="notif-sub">Penyewa mengajukan pengembalian dan menunggu konfirmasi Anda.</div>
                </div>
                <div class="notif-count"><?= $jml_pengajuan ?></div>
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stat-return">
                <div class="sr-item">
                    <div class="sr-val" style="color:#f59e0b"><?= $jml_pengajuan ?></div>
                    <div class="sr-label">🔔 Menunggu Konfirmasi</div>
                </div>
                <div class="sr-item">
                    <div class="sr-val" style="color:#3b82f6"><?= $jml_aktif ?></div>
                    <div class="sr-label">🚗 Masih Disewa</div>
                </div>
                <div class="sr-item" style="<?= $total_overdue > 0 ? 'border-color:#fecaca;background:#fff8f8' : '' ?>">
                    <div class="sr-val" style="color:<?= $total_overdue > 0 ? '#dc2626' : '#22c55e' ?>"><?= $total_overdue ?></div>
                    <div class="sr-label">⚠️ Terlambat</div>
                </div>
                <div class="sr-item">
                    <div class="sr-val" style="color:#22c55e"><?= ($jml_aktif + $jml_pengajuan) - $total_overdue ?></div>
                    <div class="sr-label">✅ Tepat Waktu</div>
                </div>
            </div>

            <!-- Info Denda -->
            <div class="alert alert-info" style="margin-bottom:20px">
                <span style="font-size:18px">ℹ️</span>
                <div>
                    <strong>Aturan Denda</strong>
                    <div style="margin-top:3px;font-size:13px">
                        Denda keterlambatan = <strong>50% × harga sewa harian × jumlah hari telat</strong>. Dihitung otomatis saat konfirmasi.
                    </div>
                </div>
            </div>

            <!-- TABS -->
            <div class="tab-bar">
                <button class="tab-btn active" onclick="switchTab('tab-pengajuan', this)">
                    🔔 Pengajuan Penyewa
                    <?php if ($jml_pengajuan > 0): ?><span class="badge badge-danger" style="margin-left:6px"><?= $jml_pengajuan ?></span><?php endif; ?>
                </button>
                <button class="tab-btn" onclick="switchTab('tab-aktif', this)">
                    📋 Semua Aktif
                    <?php if ($jml_aktif > 0): ?><span class="badge badge-primary" style="margin-left:6px"><?= $jml_aktif ?></span><?php endif; ?>
                </button>
            </div>

            <!-- TAB: Pengajuan dari Penyewa -->
            <div id="tab-pengajuan" class="tab-content active">
                <?php if ($jml_pengajuan === 0): ?>
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state">
                            <div class="empty-icon">🎉</div>
                            <div class="empty-title">Tidak ada pengajuan pengembalian</div>
                            <div class="empty-desc">Belum ada penyewa yang mengajukan pengembalian saat ini.</div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <div class="req-list">
                    <?php
                    $pengajuan->data_seek(0);
                    while ($r = $pengajuan->fetch_assoc()):
                        $telat     = max(0, (int)$r['hari_telat']);
                        $est_denda = $telat > 0 ? $telat * $r['harga_sewa'] * 0.5 * ($r['jumlah_sewa'] ?? 1) : 0;
                        $is_over   = $telat > 0;
                    ?>
                    <div class="req-card <?= $is_over ? 'overdue' : '' ?>">
                        <div class="req-card-top">
                            <div class="req-avatar <?= $is_over ? 'late' : '' ?>">
                                <?= strtoupper(substr($r['nama_user'],0,1)) ?>
                            </div>
                            <div class="req-info">
                                <div class="req-user"><?= htmlspecialchars($r['nama_user']) ?></div>
                                <div class="req-car">🚗 <?= htmlspecialchars($r['nama_mobil']) ?> · <?= $r['jumlah_sewa'] ?> unit · <?= rupiah($r['harga_sewa']) ?>/hari</div>
                                <div class="req-time">
                                    📅 Diajukan: <?= isset($r['tgl_pengajuan_kembali']) ? date('d M Y H:i', strtotime($r['tgl_pengajuan_kembali'])) : '—' ?>
                                </div>
                            </div>
                            <div class="req-meta">
                                <?php if ($is_over): ?>
                                    <span class="meta-pill mp-red">⚠️ Telat <?= $telat ?> hari</span>
                                <?php else: ?>
                                    <span class="meta-pill mp-ok">✅ Tepat Waktu</span>
                                <?php endif; ?>
                                <span class="meta-pill mp-blue">Batas: <?= tgl_indo($r['tanggal_kembali']) ?></span>
                            </div>
                        </div>

                        <?php if (!empty($r['catatan_kembali'])): ?>
                        <div class="req-catatan">
                            💬 <strong>Catatan penyewa:</strong> <?= htmlspecialchars($r['catatan_kembali']) ?>
                        </div>
                        <?php endif; ?>

                        <div class="req-actions">
                            <!-- Tombol Konfirmasi -->
                            <button class="btn-konfirmasi <?= $is_over ? 'danger' : '' ?>"
                                onclick="bukaKonfirmasi(
                                    <?= $r['id_sewa'] ?>,
                                    '<?= addslashes($r['nama_user']) ?>',
                                    '<?= addslashes($r['nama_mobil']) ?>',
                                    <?= $r['jumlah_sewa'] ?>,
                                    '<?= tgl_indo($r['tanggal_sewa']) ?>',
                                    '<?= tgl_indo($r['tanggal_kembali']) ?>',
                                    <?= $telat ?>,
                                    <?= $est_denda ?>
                                )">
                                <?= $is_over ? '⚠️ Konfirmasi + Denda' : '✅ Konfirmasi Kembali' ?>
                            </button>

                            <!-- Tolak/Batalkan Pengajuan -->
                            <form method="POST" style="margin:0" onsubmit="return confirm('Batalkan pengajuan ini? Status penyewa akan kembali ke aktif.')">
                                <input type="hidden" name="tolak_pengajuan" value="1">
                                <input type="hidden" name="id_sewa" value="<?= $r['id_sewa'] ?>">
                                <button type="submit" class="btn-tolak">✕ Tolak</button>
                            </form>

                            <?php if ($est_denda > 0): ?>
                            <div class="denda-info">
                                💸 Est. Denda: <?= rupiah($est_denda) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php endif; ?>
            </div><!-- /tab-pengajuan -->

            <!-- TAB: Semua Aktif -->
            <div id="tab-aktif" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Penyewaan Aktif (Belum Diajukan)
                            <span class="badge badge-primary" style="margin-left:6px"><?= $jml_aktif ?></span>
                        </span>
                    </div>
                    <div class="card-body" style="padding:0">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th><th>Penyewa</th><th>Mobil</th>
                                        <th>Jml</th><th>Tgl Sewa</th>
                                        <th>Batas Kembali</th><th>Keterlambatan</th>
                                        <th>Est. Denda</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if ($jml_aktif === 0): ?>
                                    <tr><td colspan="8">
                                        <div class="empty-state">
                                            <div class="empty-icon">🎉</div>
                                            <div class="empty-title">Semua sudah mengajukan pengembalian!</div>
                                        </div>
                                    </td></tr>
                                <?php else: $no=1; while ($r = $aktif->fetch_assoc()):
                                    $telat     = max(0,(int)$r['hari_telat']);
                                    $est_denda = $telat > 0 ? $telat * $r['harga_sewa'] * 0.5 * ($r['jumlah_sewa']??1) : 0;
                                    $is_over   = $telat > 0;
                                ?>
                                <tr class="<?= $is_over ? 'row-overdue' : '' ?>">
                                    <td><?= $no++ ?></td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:8px">
                                            <div style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,<?= $is_over ? '#881337,#f43f5e' : '#1e3a5f,#3b82f6' ?>);color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0">
                                                <?= strtoupper(substr($r['nama_user'],0,1)) ?>
                                            </div>
                                            <strong><?= htmlspecialchars($r['nama_user']) ?></strong>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($r['nama_mobil']) ?></td>
                                    <td><span class="badge badge-muted"><?= $r['jumlah_sewa'] ?> unit</span></td>
                                    <td style="font-size:13px"><?= tgl_indo($r['tanggal_sewa']) ?></td>
                                    <td style="font-size:13px;<?= $is_over ? 'color:#dc2626;font-weight:700' : '' ?>">
                                        <?= tgl_indo($r['tanggal_kembali']) ?>
                                    </td>
                                    <td>
                                        <?php if ($is_over): ?>
                                        <span class="badge badge-danger">⚠️ <?= $telat ?> hari</span>
                                        <?php else: ?>
                                        <span class="badge badge-success">✅ Tepat waktu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= $est_denda > 0
                                            ? '<strong class="text-danger">'.rupiah($est_denda).'</strong>'
                                            : '<span class="text-muted">—</span>' ?>
                                    </td>
                                </tr>
                                <?php endwhile; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div><!-- /tab-aktif -->

        </div>
    </div>
</div>

<!-- ── Modal Konfirmasi Pengembalian ── -->
<div class="confirm-overlay" id="modalKonfirmasi">
    <div class="confirm-box">
        <div class="cb-header">
            <div class="cb-icon" id="cb_icon">✅</div>
            <div>
                <div class="cb-title">Konfirmasi Pengembalian</div>
                <div class="cb-sub">Pastikan data sudah benar sebelum dikonfirmasi</div>
            </div>
        </div>
        <form method="POST" id="formKonfirmasi">
            <input type="hidden" name="konfirmasi_kembali" value="1">
            <input type="hidden" name="id_sewa" id="cb_id_sewa">
            <div class="cb-body">
                <div class="cb-row"><span class="cb-key">Penyewa</span>     <span class="cb-val" id="cb_user">—</span></div>
                <div class="cb-row"><span class="cb-key">Kendaraan</span>   <span class="cb-val" id="cb_mobil">—</span></div>
                <div class="cb-row"><span class="cb-key">Jumlah Unit</span> <span class="cb-val" id="cb_jml">—</span></div>
                <div class="cb-row"><span class="cb-key">Tgl Sewa</span>    <span class="cb-val" id="cb_tgl_sewa">—</span></div>
                <div class="cb-row"><span class="cb-key">Batas Kembali</span><span class="cb-val" id="cb_tgl_kembali">—</span></div>
                <div class="cb-row"><span class="cb-key">Keterlambatan</span><span class="cb-val" id="cb_telat">—</span></div>

                <div class="cb-denda-row" id="cb_denda_box">
                    <div class="cb-denda-label">💸 Denda yang Dikenakan</div>
                    <div class="cb-denda-val" id="cb_denda_val">—</div>
                </div>
            </div>
            <div class="cb-footer">
                <button type="button" class="btn btn-secondary btn-sm" onclick="tutupKonfirmasi()">Batal</button>
                <button type="submit" class="btn btn-success btn-sm" id="cb_submit_btn">✅ Ya, Konfirmasi</button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Tabs ──
function switchTab(id, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(id).classList.add('active');
    btn.classList.add('active');
}

// ── Modal Konfirmasi ──
const fmt = v => 'Rp ' + parseInt(v).toLocaleString('id-ID');

function bukaKonfirmasi(idSewa, user, mobil, jml, tglSewa, tglKembali, telat, denda) {
    document.getElementById('cb_id_sewa').value     = idSewa;
    document.getElementById('cb_user').textContent  = user;
    document.getElementById('cb_mobil').textContent = mobil;
    document.getElementById('cb_jml').textContent   = jml + ' unit';
    document.getElementById('cb_tgl_sewa').textContent    = tglSewa;
    document.getElementById('cb_tgl_kembali').textContent = tglKembali;

    const icon = document.getElementById('cb_icon');
    const btn  = document.getElementById('cb_submit_btn');
    const dendaBox = document.getElementById('cb_denda_box');

    if (telat > 0) {
        document.getElementById('cb_telat').innerHTML = `<span style="color:#dc2626;font-weight:700">⚠️ ${telat} hari terlambat</span>`;
        document.getElementById('cb_denda_val').textContent = fmt(denda);
        dendaBox.style.display = 'block';
        icon.textContent = '⚠️';
        btn.textContent = '⚠️ Konfirmasi + Denda';
        btn.className = 'btn btn-danger btn-sm';
    } else {
        document.getElementById('cb_telat').innerHTML = `<span style="color:#16a34a">✅ Tepat waktu</span>`;
        dendaBox.style.display = 'none';
        icon.textContent = '✅';
        btn.textContent = '✅ Ya, Konfirmasi';
        btn.className = 'btn btn-success btn-sm';
    }

    document.getElementById('modalKonfirmasi').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function tutupKonfirmasi() {
    document.getElementById('modalKonfirmasi').classList.remove('open');
    document.body.style.overflow = '';
}

document.getElementById('modalKonfirmasi').addEventListener('click', e => {
    if (e.target === document.getElementById('modalKonfirmasi')) tutupKonfirmasi();
});
</script>
</body>
</html>