<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_admin();

$success = $error = '';

// ── Konfirmasi / Tolak Pengajuan Sewa ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $id_sewa = (int)($_POST['id_sewa'] ?? 0);
    $catatan = $conn->real_escape_string(trim($_POST['catatan_admin'] ?? ''));

    if ($action === 'konfirmasi' && $id_sewa) {
        // Ambil data pengajuan
        $row = $conn->query("SELECT * FROM penyewaan WHERE id_sewa=$id_sewa AND status='menunggu'")->fetch_assoc();
        if ($row) {
            // Cek stok
            $stok = (int)$conn->query("SELECT jumlah FROM mobil WHERE id_mobil={$row['id_mobil']}")->fetch_assoc()['jumlah'];
            if ($stok >= $row['jumlah_sewa']) {
                $conn->query("UPDATE penyewaan SET status='disewa', catatan_admin='$catatan' WHERE id_sewa=$id_sewa");
                $conn->query("UPDATE mobil SET jumlah=jumlah-{$row['jumlah_sewa']} WHERE id_mobil={$row['id_mobil']}");
                $success = "Pengajuan sewa #$id_sewa berhasil dikonfirmasi!";
            } else {
                $error = "Stok tidak mencukupi untuk dikonfirmasi!";
            }
        } else {
            $error = "Pengajuan tidak ditemukan atau sudah diproses.";
        }
    }

    if ($action === 'tolak' && $id_sewa) {
        $conn->query("UPDATE penyewaan SET status='ditolak', catatan_admin='$catatan' WHERE id_sewa=$id_sewa AND status='menunggu'");
        $success = "Pengajuan sewa #$id_sewa ditolak.";
    }

    if ($action === 'kembalikan' && $id_sewa) {
        $result = $conn->query("CALL kembalikan_mobil($id_sewa)");
        if ($result) {
            $row = $result->fetch_assoc();
            $success = $row['message'];
        } else {
            $error = "Gagal proses pengembalian: " . $conn->error;
        }
        while ($conn->more_results()) $conn->next_result();
    }

    if ($action === 'konfirmasi_kembali' && $id_sewa) {
        $result = $conn->query("CALL kembalikan_mobil($id_sewa)");
        if ($result) {
            $row = $result->fetch_assoc();
            $success = "Pengembalian dikonfirmasi. " . $row['message'];
        } else {
            $error = "Gagal: " . $conn->error;
        }
        while ($conn->more_results()) $conn->next_result();
    }
}

// ── Filter & data ──
$tab    = $_GET['tab'] ?? 'menunggu';
$search = trim($_GET['q'] ?? '');
$allowed_tabs = ['menunggu','disewa','kembali','ditolak','semua'];
if (!in_array($tab, $allowed_tabs)) $tab = 'menunggu';

$where = "WHERE 1=1";
if ($tab !== 'semua') $where .= " AND p.status='$tab'";
if ($search) $where .= " AND (m.nama_mobil LIKE '%".addslashes($search)."%' OR u.nama LIKE '%".addslashes($search)."%')";

$data = $conn->query("
    SELECT p.*, m.nama_mobil, m.harga_sewa, u.nama AS nama_user, u.username
    FROM penyewaan p
    JOIN mobil m ON p.id_mobil = m.id_mobil
    JOIN user u ON p.id_user = u.id_user
    $where
    ORDER BY
        CASE p.status WHEN 'menunggu' THEN 0 WHEN 'disewa' THEN 1 ELSE 2 END,
        p.id_sewa DESC
");

// Badge counts
$counts = [];
foreach (['menunggu','disewa','kembali','ditolak'] as $s) {
    $counts[$s] = (int)$conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE status='$s'")->fetch_assoc()['c'];
}
$counts['semua'] = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Penyewaan — Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
/* Tab nav */
.tab-nav { display:flex; gap:4px; flex-wrap:wrap; margin-bottom:20px; }
.tab-btn {
    padding:8px 16px; border-radius:8px; border:1.5px solid #e2e8f0;
    background:#fff; font-size:13px; font-weight:600; cursor:pointer;
    text-decoration:none; color:#64748b; transition:all .15s;
    display:inline-flex; align-items:center; gap:6px;
}
.tab-btn:hover { border-color:#2563eb; color:#2563eb; background:#eff6ff; }
.tab-btn.active { background:#2563eb; color:#fff; border-color:#2563eb; }
.tab-btn.active .tab-count { background:rgba(255,255,255,.3); color:#fff; }
.tab-count {
    background:#f1f5f9; color:#475569; border-radius:20px;
    padding:1px 7px; font-size:11px; font-weight:700;
}
.tab-btn.pulse .tab-count { background:#fee2e2; color:#dc2626; animation:pulse 1.5s infinite; }
@keyframes pulse { 0%,100%{transform:scale(1)} 50%{transform:scale(1.15)} }

/* Row highlight */
tr.row-menunggu td { background:#fffbeb !important; }
tr.row-kembali-ajukan td { background:#f0fdf4 !important; }

/* Action btns */
.btn-konfirmasi {
    display:inline-flex; align-items:center; gap:5px; padding:6px 12px;
    background:#16a34a; color:#fff; border:none; border-radius:7px;
    font-size:12px; font-weight:700; cursor:pointer; transition:.15s;
}
.btn-konfirmasi:hover { background:#15803d; }
.btn-tolak {
    display:inline-flex; align-items:center; gap:5px; padding:6px 12px;
    background:#fee2e2; color:#dc2626; border:1.5px solid #fecaca;
    border-radius:7px; font-size:12px; font-weight:700; cursor:pointer; transition:.15s;
}
.btn-tolak:hover { background:#dc2626; color:#fff; }
.btn-kembali {
    display:inline-flex; align-items:center; gap:5px; padding:6px 12px;
    background:#eff6ff; color:#1d4ed8; border:1.5px solid #bfdbfe;
    border-radius:7px; font-size:12px; font-weight:700; cursor:pointer; transition:.15s;
}
.btn-kembali:hover { background:#1d4ed8; color:#fff; }

/* Modal confirm */
.modal-overlay { display:none; position:fixed; inset:0; background:rgba(15,23,42,.55);
    backdrop-filter:blur(4px); z-index:100; align-items:center; justify-content:center; padding:16px; }
.modal-overlay.active { display:flex; }
.modal { background:#fff; border-radius:16px; box-shadow:0 20px 60px rgba(0,0,0,.2);
    width:100%; max-width:460px; animation:mIn .2s; }
@keyframes mIn { from{opacity:0;transform:translateY(-12px)} }
.modal-header { padding:20px 24px 16px; border-bottom:1px solid #e2e8f0;
    display:flex; align-items:center; justify-content:space-between; }
.modal-title { font-size:16px; font-weight:800; color:#0f172a; }
.modal-body { padding:20px 24px; }
.modal-footer { padding:14px 24px; border-top:1px solid #e2e8f0;
    display:flex; gap:10px; justify-content:flex-end; background:#f8fafc;
    border-radius:0 0 16px 16px; }
.form-label { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.4px; color:#374151; display:block; margin-bottom:6px; }
textarea.form-control { resize:vertical; min-height:70px; }

/* Notif banner */
.notif-banner {
    background:linear-gradient(135deg,#fef3c7,#fde68a);
    border:1px solid #fcd34d; border-radius:12px;
    padding:14px 18px; margin-bottom:20px;
    display:flex; gap:12px; align-items:center;
}
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">📋 Data Penyewaan</div>
                <div class="topbar-subtitle">Kelola pengajuan & transaksi sewa</div>
            </div>
            <form method="GET" style="display:flex;gap:8px">
                <input type="hidden" name="tab" value="<?= $tab ?>">
                <input type="text" name="q" class="form-control" style="width:220px"
                       placeholder="Cari nama/mobil..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-primary btn-sm">Cari</button>
                <?php if ($search): ?><a href="penyewaan.php?tab=<?= $tab ?>" class="btn btn-secondary btn-sm">Reset</a><?php endif; ?>
            </form>
        </div>

        <div class="page-content">
            <?php if ($success): ?>
            <div class="alert alert-success"><span style="font-size:18px">✅</span> <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger"><span style="font-size:18px">❌</span> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($counts['menunggu'] > 0): ?>
            <div class="notif-banner">
                <span style="font-size:24px">🔔</span>
                <div>
                    <strong style="font-size:14px">Ada <?= $counts['menunggu'] ?> pengajuan sewa baru menunggu konfirmasi!</strong>
                    <div style="font-size:12.5px;margin-top:2px;color:#92400e">
                        Segera konfirmasi agar penyewa bisa menggunakan kendaraan.
                    </div>
                </div>
                <a href="penyewaan.php?tab=menunggu" class="btn btn-sm" style="margin-left:auto;background:#d97706;color:#fff;border:none">
                    Lihat Sekarang →
                </a>
            </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="tab-nav">
                <?php
                $tabs = [
                    'menunggu' => ['label'=>'⏳ Menunggu',  'icon'=>'⏳'],
                    'disewa'   => ['label'=>'🚗 Disewa',    'icon'=>'🚗'],
                    'kembali'  => ['label'=>'✅ Kembali',   'icon'=>'✅'],
                    'ditolak'  => ['label'=>'❌ Ditolak',   'icon'=>'❌'],
                    'semua'    => ['label'=>'📋 Semua',     'icon'=>'📋'],
                ];
                foreach ($tabs as $key => $t):
                    $isActive = $tab === $key;
                    $pulse = $key === 'menunggu' && $counts['menunggu'] > 0 ? 'pulse' : '';
                ?>
                <a href="penyewaan.php?tab=<?= $key ?><?= $search ? '&q='.urlencode($search) : '' ?>"
                   class="tab-btn <?= $isActive ? 'active' : '' ?> <?= $pulse ?>">
                    <?= $t['label'] ?>
                    <span class="tab-count"><?= $counts[$key] ?? 0 ?></span>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- Tabel -->
            <div class="card">
                <div class="card-body" style="padding:0">
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Penyewa</th>
                                    <th>Mobil</th>
                                    <th>Jml</th>
                                    <th>Tgl Sewa</th>
                                    <th>Tgl Kembali</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $rows = [];
                            while ($r = $data->fetch_assoc()) $rows[] = $r;
                            if (empty($rows)): ?>
                                <tr><td colspan="9">
                                    <div class="empty-state">
                                        <div class="empty-icon">📋</div>
                                        <div class="empty-title">Tidak ada data</div>
                                    </div>
                                </td></tr>
                            <?php else: $no=1; foreach ($rows as $r):
                                $total    = ($r['jumlah_sewa'] ?? 1) * $r['harga_sewa'];
                                $overdue  = $r['status'] === 'disewa' && strtotime($r['tanggal_kembali']) < time();
                                $diajukan = $r['status_pengembalian'] === 'diajukan';
                                $rowClass = $r['status'] === 'menunggu' ? 'row-menunggu' : ($diajukan ? 'row-kembali-ajukan' : '');
                            ?>
                                <tr class="<?= $rowClass ?>">
                                    <td style="font-size:12px;color:#94a3b8"><?= $no++ ?></td>
                                    <td>
                                        <div style="font-weight:700;font-size:13px"><?= htmlspecialchars($r['nama_user']) ?></div>
                                        <div style="font-size:11px;color:#94a3b8">@<?= htmlspecialchars($r['username']) ?></div>
                                    </td>
                                    <td><strong><?= htmlspecialchars($r['nama_mobil']) ?></strong></td>
                                    <td><?= $r['jumlah_sewa'] ?> unit</td>
                                    <td style="font-size:12.5px"><?= tgl_indo($r['tanggal_sewa']) ?></td>
                                    <td style="font-size:12.5px;<?= $overdue ? 'color:#dc2626;font-weight:700' : '' ?>">
                                        <?= tgl_indo($r['tanggal_kembali']) ?>
                                        <?php if ($overdue): ?><div style="font-size:10px">⚠️ Terlambat</div><?php endif; ?>
                                    </td>
                                    <td style="font-weight:700;font-size:13px"><?= rupiah($total) ?></td>
                                    <td>
                                        <?php if ($r['status'] === 'menunggu'): ?>
                                            <span class="badge" style="background:#fef9c3;color:#92400e;border:1px solid #fde047">⏳ Menunggu</span>
                                        <?php elseif ($r['status'] === 'disewa' && $diajukan): ?>
                                            <span class="badge" style="background:#f0fdf4;color:#166534;border:1px solid #bbf7d0">🔄 Minta Kembali</span>
                                        <?php elseif ($r['status'] === 'disewa'): ?>
                                            <span class="badge badge-warning">🚗 Disewa</span>
                                        <?php elseif ($r['status'] === 'kembali'): ?>
                                            <span class="badge badge-success">✅ Selesai</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">❌ Ditolak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <?php if ($r['status'] === 'menunggu'): ?>
                                            <button class="btn-konfirmasi"
                                                onclick="openKonfirmasi(<?= $r['id_sewa'] ?>, '<?= addslashes($r['nama_user']) ?>', '<?= addslashes($r['nama_mobil']) ?>', <?= $r['jumlah_sewa'] ?>)">
                                                ✅ Konfirmasi
                                            </button>
                                            <button class="btn-tolak"
                                                onclick="openTolak(<?= $r['id_sewa'] ?>, '<?= addslashes($r['nama_user']) ?>')">
                                                ❌ Tolak
                                            </button>
                                        <?php elseif ($r['status'] === 'disewa' && $diajukan): ?>
                                            <button class="btn-konfirmasi"
                                                onclick="openKonfirmasiKembali(<?= $r['id_sewa'] ?>, '<?= addslashes($r['nama_user']) ?>', '<?= addslashes($r['nama_mobil']) ?>')">
                                                ✅ Konfirmasi Kembali
                                            </button>
                                        <?php elseif ($r['status'] === 'disewa'): ?>
                                            <button class="btn-kembali"
                                                onclick="openKembalikan(<?= $r['id_sewa'] ?>, '<?= addslashes($r['nama_user']) ?>', '<?= addslashes($r['nama_mobil']) ?>')">
                                                🔄 Kembalikan
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size:12px;color:#94a3b8">—</span>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Sewa -->
<div class="modal-overlay" id="modalKonfirmasi">
    <div class="modal">
        <div class="modal-header" style="background:linear-gradient(135deg,#14532d,#16a34a);color:#fff;border-radius:16px 16px 0 0">
            <div class="modal-title" style="color:#fff">✅ Konfirmasi Pengajuan Sewa</div>
            <button onclick="closeModal('modalKonfirmasi')" style="background:rgba(255,255,255,.2);border:none;color:#fff;width:28px;height:28px;border-radius:50%;cursor:pointer;font-size:14px">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="konfirmasi">
            <input type="hidden" name="id_sewa" id="k_id_sewa">
            <div class="modal-body">
                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;margin-bottom:16px">
                    <div style="font-size:13px;font-weight:700;color:#166534" id="k_info">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan untuk Penyewa (opsional)</label>
                    <textarea name="catatan_admin" class="form-control" placeholder="cth: Mobil sudah siap, silakan ambil di kantor..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalKonfirmasi')">Batal</button>
                <button type="submit" class="btn btn-primary" style="background:#16a34a;border-color:#16a34a">✅ Ya, Konfirmasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tolak -->
<div class="modal-overlay" id="modalTolak">
    <div class="modal">
        <div class="modal-header" style="background:linear-gradient(135deg,#7f1d1d,#dc2626);color:#fff;border-radius:16px 16px 0 0">
            <div class="modal-title" style="color:#fff">❌ Tolak Pengajuan Sewa</div>
            <button onclick="closeModal('modalTolak')" style="background:rgba(255,255,255,.2);border:none;color:#fff;width:28px;height:28px;border-radius:50%;cursor:pointer;font-size:14px">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tolak">
            <input type="hidden" name="id_sewa" id="t_id_sewa">
            <div class="modal-body">
                <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px;margin-bottom:16px">
                    <div style="font-size:13px;color:#991b1b" id="t_info">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Penolakan</label>
                    <textarea name="catatan_admin" class="form-control" placeholder="cth: Mobil sedang dalam perawatan..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTolak')">Batal</button>
                <button type="submit" class="btn btn-danger">❌ Tolak Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Kembalikan -->
<div class="modal-overlay" id="modalKembalikan">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">🔄 Proses Pengembalian</div>
            <button onclick="closeModal('modalKembalikan')" style="background:#f1f5f9;border:none;width:28px;height:28px;border-radius:50%;cursor:pointer;font-size:14px">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="kembalikan">
            <input type="hidden" name="id_sewa" id="kb_id_sewa">
            <div class="modal-body">
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px;margin-bottom:16px">
                    <div style="font-size:13px;font-weight:700;color:#1e40af" id="kb_info">—</div>
                </div>
                <div style="font-size:13px;color:#64748b">
                    ⚠️ Denda akan dihitung otomatis jika melewati tanggal kembali.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalKembalikan')">Batal</button>
                <button type="submit" class="btn btn-primary">🔄 Proses Sekarang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Kembali (dari pengajuan penyewa) -->
<div class="modal-overlay" id="modalKonfirmasiKembali">
    <div class="modal">
        <div class="modal-header" style="background:linear-gradient(135deg,#14532d,#16a34a);color:#fff;border-radius:16px 16px 0 0">
            <div class="modal-title" style="color:#fff">✅ Konfirmasi Pengembalian</div>
            <button onclick="closeModal('modalKonfirmasiKembali')" style="background:rgba(255,255,255,.2);border:none;color:#fff;width:28px;height:28px;border-radius:50%;cursor:pointer;font-size:14px">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="konfirmasi_kembali">
            <input type="hidden" name="id_sewa" id="kk_id_sewa">
            <div class="modal-body">
                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px">
                    <div style="font-size:13px;font-weight:700;color:#166534" id="kk_info">—</div>
                    <div style="font-size:12px;color:#166534;margin-top:6px">
                        Penyewa telah mengajukan pengembalian. Konfirmasi untuk menyelesaikan transaksi dan menghitung denda.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalKonfirmasiKembali')">Batal</button>
                <button type="submit" class="btn btn-primary" style="background:#16a34a;border-color:#16a34a">✅ Konfirmasi & Selesaikan</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function openKonfirmasi(id, user, mobil, jml) {
    document.getElementById('k_id_sewa').value = id;
    document.getElementById('k_info').textContent = `${user} ingin menyewa ${mobil} sebanyak ${jml} unit. Konfirmasi dan kurangi stok?`;
    openModal('modalKonfirmasi');
}
function openTolak(id, user) {
    document.getElementById('t_id_sewa').value = id;
    document.getElementById('t_info').textContent = `Tolak pengajuan sewa dari ${user}?`;
    openModal('modalTolak');
}
function openKembalikan(id, user, mobil) {
    document.getElementById('kb_id_sewa').value = id;
    document.getElementById('kb_info').textContent = `Proses pengembalian ${mobil} dari ${user}?`;
    openModal('modalKembalikan');
}
function openKonfirmasiKembali(id, user, mobil) {
    document.getElementById('kk_id_sewa').value = id;
    document.getElementById('kk_info').textContent = `${user} mengajukan pengembalian ${mobil}.`;
    openModal('modalKonfirmasiKembali');
}

document.querySelectorAll('.modal-overlay').forEach(o =>
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('active'); })
);
</script>
</body>
</html>