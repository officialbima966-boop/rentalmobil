<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_penyewa();

$id_user = $_SESSION['id_user'];
$success = $error = '';

// ── Proses Ajukan Pengembalian ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_kembali'])) {
    $id_sewa = (int)$_POST['id_sewa'];
    $catatan = $conn->real_escape_string(trim($_POST['catatan'] ?? ''));

    // Pastikan sewa milik user ini dan statusnya 'disewa'
    $cek = $conn->query("SELECT id_sewa FROM penyewaan WHERE id_sewa=$id_sewa AND id_user=$id_user AND status='disewa' AND (status_pengembalian IS NULL OR status_pengembalian != 'diajukan')");
    if ($cek && $cek->num_rows > 0) {
        $conn->query("UPDATE penyewaan SET 
            status_pengembalian = 'diajukan',
            tgl_pengajuan_kembali = NOW(),
            catatan_kembali = '$catatan'
            WHERE id_sewa = $id_sewa");
        $success = "Pengajuan pengembalian berhasil dikirim! Admin akan segera memproses.";
    } else {
        $error = "Pengajuan tidak valid atau sudah pernah diajukan.";
    }
}

$data = $conn->query("
    SELECT p.*, m.nama_mobil, m.harga_sewa
    FROM penyewaan p JOIN mobil m ON p.id_mobil = m.id_mobil
    WHERE p.id_user = $id_user
    ORDER BY p.id_sewa DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Riwayat Sewa — Penyewa</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
/* ── Badge pengajuan ── */
.badge-request {
    display:inline-flex; align-items:center; gap:4px;
    background:#fff7ed; color:#c2410c;
    border:1px solid #fed7aa;
    padding:3px 9px; border-radius:20px;
    font-size:11px; font-weight:700;
}
/* ── Return modal ── */
.return-modal-overlay {
    display:none; position:fixed; inset:0; z-index:999;
    background:rgba(0,0,0,.5); backdrop-filter:blur(4px);
    align-items:center; justify-content:center; padding:20px;
}
.return-modal-overlay.open { display:flex; }
.return-modal {
    background:#fff; border-radius:16px;
    width:100%; max-width:440px;
    box-shadow:0 20px 60px rgba(0,0,0,.2);
    overflow:hidden; animation:rmIn .25s both;
}
@keyframes rmIn { from{opacity:0;transform:scale(.96)} to{opacity:1;transform:none} }

.rm-header {
    background:linear-gradient(135deg,#1e40af,#3b82f6);
    color:#fff; padding:20px 24px;
    display:flex; align-items:center; justify-content:space-between;
}
.rm-title { font-size:16px; font-weight:700; }
.rm-close {
    width:28px; height:28px; border-radius:50%;
    background:rgba(255,255,255,.2); border:none; color:#fff;
    cursor:pointer; font-size:16px; display:flex;
    align-items:center; justify-content:center;
}

.rm-body { padding:24px; }
.rm-car-info {
    background:#f8fafc; border:1px solid #e2e8f0;
    border-radius:10px; padding:14px 16px; margin-bottom:18px;
}
.rm-car-name { font-size:15px; font-weight:700; color:#1e293b; margin-bottom:4px; }
.rm-car-sub  { font-size:12px; color:#64748b; }

.rm-warning {
    background:#fff7ed; border:1px solid #fed7aa;
    border-radius:10px; padding:12px 14px; margin-bottom:18px;
    font-size:13px; color:#92400e; display:flex; gap:8px;
}

.rm-form-group { margin-bottom:16px; }
.rm-label { font-size:12px; font-weight:700; color:#374151;
    text-transform:uppercase; letter-spacing:.5px; margin-bottom:6px; display:block; }
.rm-textarea {
    width:100%; padding:10px 14px; border:1px solid #d1d5db;
    border-radius:8px; font-family:inherit; font-size:13px;
    resize:vertical; min-height:80px; outline:none;
    transition:border .2s;
}
.rm-textarea:focus { border-color:#3b82f6; }

.rm-footer {
    padding:16px 24px; background:#f8fafc;
    border-top:1px solid #e2e8f0;
    display:flex; gap:10px; justify-content:flex-end;
}
.btn-cancel-rm {
    padding:9px 18px; border-radius:8px;
    background:#fff; border:1px solid #d1d5db;
    color:#64748b; font-size:13.5px; font-weight:600;
    cursor:pointer; transition:.2s;
}
.btn-cancel-rm:hover { border-color:#9ca3af; color:#374151; }
.btn-submit-rm {
    padding:9px 20px; border-radius:8px;
    background:linear-gradient(135deg,#1e40af,#3b82f6);
    color:#fff; border:none; font-size:13.5px; font-weight:700;
    cursor:pointer; transition:.2s; display:flex; align-items:center; gap:6px;
}
.btn-submit-rm:hover { opacity:.88; }

/* Overdue row highlight */
tr.row-overdue td { background:#fff8f8; }

/* ── Ajukan btn mini ── */
.btn-ajukan {
    display:inline-flex; align-items:center; gap:5px;
    padding:5px 12px; border-radius:7px; font-size:12px;
    font-weight:700; background:#1e40af; color:#fff;
    border:none; cursor:pointer; transition:.2s; white-space:nowrap;
}
.btn-ajukan:hover { background:#1d3a9e; }

.pending-tag {
    display:inline-flex; align-items:center; gap:4px;
    font-size:11.5px; font-weight:600; color:#c2410c;
    background:#fff7ed; border:1px solid #fed7aa;
    padding:4px 9px; border-radius:6px;
}
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">📋 Riwayat Penyewaan</div>
                <div class="topbar-subtitle">Semua transaksi sewa Anda</div>
            </div>
            <a href="mobil.php" class="btn btn-primary btn-sm">➕ Sewa Lagi</a>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
            <div class="alert alert-success" style="display:flex;gap:10px;align-items:flex-start">
                <span style="font-size:20px">✅</span>
                <div>
                    <strong>Berhasil!</strong>
                    <div style="font-size:13px;margin-top:3px"><?= htmlspecialchars($success) ?></div>
                </div>
            </div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- Info cara pengembalian -->
            <div class="alert alert-info" style="margin-bottom:20px;display:flex;gap:10px;align-items:flex-start">
                <span style="font-size:18px">ℹ️</span>
                <div>
                    <strong>Cara Mengajukan Pengembalian</strong>
                    <div style="margin-top:3px;font-size:13px">
                        Klik tombol <strong>🔄 Ajukan Kembali</strong> pada penyewaan aktif Anda. Admin akan memproses dan menghitung denda jika terlambat.
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <span class="card-title">Total <?= $data->num_rows ?> transaksi</span>
                </div>
                <div class="card-body" style="padding:0">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Mobil</th>
                                    <th>Jml</th>
                                    <th>Tgl Sewa</th>
                                    <th>Tgl Kembali</th>
                                    <th>Tgl Pengembalian</th>
                                    <th>Status</th>
                                    <th>Total Sewa</th>
                                    <th>Denda</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($data->num_rows === 0): ?>
                                <tr><td colspan="10">
                                    <div class="empty-state">
                                        <div class="empty-icon">📋</div>
                                        <div class="empty-title">Belum ada riwayat penyewaan</div>
                                        <div class="empty-desc">Ayo sewa mobil pertamamu!</div>
                                        <br>
                                        <a href="mobil.php" class="btn btn-primary">🚗 Lihat Katalog</a>
                                    </div>
                                </td></tr>
                            <?php else: $no=1; while ($r = $data->fetch_assoc()):
                                $total_sewa  = ($r['jumlah_sewa'] ?? 1) * $r['harga_sewa'];
                                $overdue     = $r['status'] === 'disewa' && $r['tanggal_kembali'] && strtotime($r['tanggal_kembali']) < time();
                                $diajukan    = $r['status_pengembalian'] === 'diajukan';
                                $bisa_ajukan = $r['status'] === 'disewa' && !$diajukan;
                            ?>
                                <tr class="<?= $overdue ? 'row-overdue' : '' ?>">
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($r['nama_mobil']) ?></strong></td>
                                    <td><?= $r['jumlah_sewa'] ?> unit</td>
                                    <td style="font-size:13px"><?= tgl_indo($r['tanggal_sewa']) ?></td>
                                    <td style="font-size:13px;<?= $overdue ? 'color:#dc2626;font-weight:700' : '' ?>">
                                        <?= tgl_indo($r['tanggal_kembali']) ?>
                                        <?php if ($overdue): ?>
                                        <div style="font-size:11px;color:#dc2626">Sudah lewat!</div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:13px">
                                        <?= $r['tanggal_pengembalian'] ? tgl_indo($r['tanggal_pengembalian']) : '<span class="text-muted">—</span>' ?>
                                    </td>
                                    <td>
                                        <?php if ($r['status'] === 'disewa'): ?>
                                            <span class="badge <?= $overdue ? 'badge-danger' : 'badge-warning' ?>">
                                                <?= $overdue ? '⚠️ Terlambat' : '⏳ Aktif' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-success">✅ Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-weight:600"><?= rupiah($total_sewa) ?></td>
                                    <td>
                                        <?php if (($r['denda'] ?? 0) > 0): ?>
                                            <strong class="text-danger"><?= rupiah($r['denda']) ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($bisa_ajukan): ?>
                                            <button class="btn-ajukan"
                                                onclick="bukaModalKembali(<?= $r['id_sewa'] ?>, '<?= addslashes($r['nama_mobil']) ?>', '<?= tgl_indo($r['tanggal_kembali']) ?>', <?= $overdue ? 'true' : 'false' ?>)">
                                                🔄 Ajukan Kembali
                                            </button>
                                        <?php elseif ($diajukan): ?>
                                            <div class="pending-tag">⏳ Menunggu Admin</div>
                                        <?php elseif ($r['status'] === 'kembali'): ?>
                                            <span class="text-muted" style="font-size:12px">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ── Modal Ajukan Pengembalian ── -->
<div class="return-modal-overlay" id="modalKembali">
    <div class="return-modal">
        <div class="rm-header">
            <div class="rm-title">🔄 Ajukan Pengembalian Mobil</div>
            <button class="rm-close" onclick="tutupModal()">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="ajukan_kembali" value="1">
            <input type="hidden" name="id_sewa" id="rm_id_sewa">
            <div class="rm-body">
                <div class="rm-car-info">
                    <div class="rm-car-name" id="rm_nama_mobil">—</div>
                    <div class="rm-car-sub">Batas pengembalian: <span id="rm_tgl_kembali">—</span></div>
                </div>

                <div class="rm-warning" id="rm_warning_late" style="display:none">
                    ⚠️ <strong>Perhatian:</strong> Pengembalian ini <strong>sudah melewati batas waktu</strong>. Admin akan menghitung denda keterlambatan saat konfirmasi.
                </div>

                <div class="rm-form-group">
                    <label class="rm-label">Catatan untuk Admin (opsional)</label>
                    <textarea name="catatan" class="rm-textarea" placeholder="Contoh: kondisi mobil baik, siap dikembalikan..."></textarea>
                </div>

                <div style="font-size:12.5px;color:#64748b;background:#f8fafc;border-radius:8px;padding:10px 14px;line-height:1.6">
                    📌 Setelah mengajukan, admin akan memproses pengembalian dan menghitung denda (jika ada). Status sewa Anda akan berubah setelah admin mengkonfirmasi.
                </div>
            </div>
            <div class="rm-footer">
                <button type="button" class="btn-cancel-rm" onclick="tutupModal()">Batal</button>
                <button type="submit" class="btn-submit-rm">🔄 Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalKembali(idSewa, namaMobil, tglKembali, isOverdue) {
    document.getElementById('rm_id_sewa').value = idSewa;
    document.getElementById('rm_nama_mobil').textContent = namaMobil;
    document.getElementById('rm_tgl_kembali').textContent = tglKembali;
    document.getElementById('rm_warning_late').style.display = isOverdue ? 'flex' : 'none';
    document.getElementById('modalKembali').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function tutupModal() {
    document.getElementById('modalKembali').classList.remove('open');
    document.body.style.overflow = '';
}
document.getElementById('modalKembali').addEventListener('click', e => {
    if (e.target === document.getElementById('modalKembali')) tutupModal();
});
</script>
</body>
</html>