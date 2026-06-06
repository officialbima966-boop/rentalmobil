<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_admin();

$success = $error = '';

// Create uploads dir if not exists
$upload_dir = '../assets/uploads/mobil/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

function handleImageUpload($file, $old_image = null) {
    global $upload_dir, $error;
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return $old_image;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = "Gagal upload gambar!"; return $old_image; }
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    if (!in_array($file['type'], $allowed)) { $error = "Format gambar tidak didukung! Gunakan JPG/PNG/WEBP."; return $old_image; }
    if ($file['size'] > 3 * 1024 * 1024) { $error = "Ukuran gambar maksimal 3MB!"; return $old_image; }
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fname = 'car_' . time() . '_' . uniqid() . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $upload_dir . $fname)) {
        if ($old_image && file_exists($upload_dir . $old_image)) unlink($upload_dir . $old_image);
        return $fname;
    }
    $error = "Gagal menyimpan gambar!"; return $old_image;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama    = trim($_POST['nama_mobil']);
        $jumlah  = (int)$_POST['jumlah'];
        $kondisi = trim($_POST['kondisi']);
        $harga   = (int)str_replace(['.','Rp',' '], '', $_POST['harga_sewa']);
        $gambar  = handleImageUpload($_FILES['gambar'] ?? null);
        if (!$error) {
            $stmt = $conn->prepare("INSERT INTO mobil (nama_mobil, jumlah, kondisi, harga_sewa, gambar) VALUES (?,?,?,?,?)");
            $stmt->bind_param("sisss", $nama, $jumlah, $kondisi, $harga, $gambar);
            if ($stmt->execute()) $success = "Mobil <strong>$nama</strong> berhasil ditambahkan!";
            else $error = "Gagal menambah mobil: " . $stmt->error;
        }
    }

    if ($action === 'edit') {
        $id      = (int)$_POST['id_mobil'];
        $nama    = trim($_POST['nama_mobil']);
        $jumlah  = (int)$_POST['jumlah'];
        $kondisi = trim($_POST['kondisi']);
        $harga   = (int)str_replace(['.','Rp',' '], '', $_POST['harga_sewa']);
        $old_img = $_POST['old_gambar'] ?? null;
        $gambar  = handleImageUpload($_FILES['gambar'] ?? null, $old_img);
        if (!$error) {
            $stmt = $conn->prepare("UPDATE mobil SET nama_mobil=?, jumlah=?, kondisi=?, harga_sewa=?, gambar=? WHERE id_mobil=?");
            $stmt->bind_param("sisssi", $nama, $jumlah, $kondisi, $harga, $gambar, $id);
            if ($stmt->execute()) $success = "Data mobil berhasil diperbarui!";
            else $error = "Gagal memperbarui mobil!";
        }
    }

    if ($action === 'hapus') {
        $id  = (int)$_POST['id_mobil'];
        $cek = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE id_mobil=$id AND status='disewa'")->fetch_assoc()['c'];
        if ($cek > 0) {
            $error = "Mobil sedang disewa, tidak bisa dihapus!";
        } else {
            $row = $conn->query("SELECT gambar FROM mobil WHERE id_mobil=$id")->fetch_assoc();
            if ($row && $row['gambar'] && file_exists($upload_dir . $row['gambar'])) unlink($upload_dir . $row['gambar']);
            $conn->query("DELETE FROM mobil WHERE id_mobil=$id");
            $success = "Mobil berhasil dihapus!";
        }
    }
}

$search = trim($_GET['q'] ?? '');
$kondisi_filter = $_GET['kondisi'] ?? '';
$view = $_GET['view'] ?? 'grid';
$where = "WHERE 1=1";
if ($search) $where .= " AND (nama_mobil LIKE '%".addslashes($search)."%' OR kondisi LIKE '%".addslashes($search)."%')";
if ($kondisi_filter) $where .= " AND kondisi = '".addslashes($kondisi_filter)."'";
$mobil_list = $conn->query("SELECT *, status_mobil(jumlah) AS status FROM mobil $where ORDER BY id_mobil DESC");

$stats_mobil = $conn->query("
    SELECT COUNT(*) AS total,
        SUM(CASE WHEN kondisi='Baik' THEN 1 ELSE 0 END) AS baik,
        SUM(CASE WHEN kondisi='Rusak Ringan' THEN 1 ELSE 0 END) AS rusak,
        SUM(CASE WHEN kondisi='Dalam Perbaikan' THEN 1 ELSE 0 END) AS perbaikan,
        SUM(jumlah) AS total_unit
    FROM mobil
")->fetch_assoc();

// Re-fetch for display
$mobil_rows = [];
while ($m = $mobil_list->fetch_assoc()) $mobil_rows[] = $m;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Mobil — RentalMobil Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Syne:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
:root {
    --brand: #2563eb;
    --brand-dark: #1d4ed8;
    --brand-light: #eff6ff;
    --success: #16a34a;
    --success-light: #f0fdf4;
    --warning: #d97706;
    --warning-light: #fffbeb;
    --danger: #dc2626;
    --danger-light: #fef2f2;
    --text: #0f172a;
    --text-2: #334155;
    --text-3: #64748b;
    --surface: #ffffff;
    --bg: #f1f5f9;
    --border: #e2e8f0;
    --border-light: #f1f5f9;
    --radius: 12px;
    --radius-lg: 16px;
    --radius-sm: 8px;
    --shadow-sm: 0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
    --shadow: 0 4px 16px rgba(0,0,0,.08), 0 2px 6px rgba(0,0,0,.04);
    --shadow-lg: 0 20px 40px rgba(0,0,0,.12);
    --font-display: 'Syne', sans-serif;
    --font-body: 'Plus Jakarta Sans', sans-serif;
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); font-size: 14px; line-height: 1.5; }

/* ── Layout ── */
.app-layout { display: flex; min-height: 100vh; }
.main-content { flex: 1; min-width: 0; display: flex; flex-direction: column; }

/* ── Topbar ── */
.topbar {
    display: flex; align-items: center; justify-content: space-between;
    padding: 16px 28px; background: var(--surface);
    border-bottom: 1px solid var(--border); gap: 16px; flex-wrap: wrap;
    position: sticky; top: 0; z-index: 40;
}
.topbar-title { font-family: var(--font-display); font-size: 20px; font-weight: 800; color: var(--text); }
.topbar-subtitle { font-size: 13px; color: var(--text-3); margin-top: 2px; }
.topbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.page-content { padding: 24px 28px; flex: 1; }

/* ── Buttons ── */
.btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px;
    border-radius: var(--radius-sm); font-size: 13.5px; font-weight: 600;
    cursor: pointer; border: none; transition: all .18s; text-decoration: none;
    font-family: var(--font-body); white-space: nowrap;
}
.btn-primary { background: var(--brand); color: #fff; }
.btn-primary:hover { background: var(--brand-dark); transform: translateY(-1px); box-shadow: 0 4px 12px rgba(37,99,235,.35); }
.btn-secondary { background: var(--surface); color: var(--text-2); border: 1.5px solid var(--border); }
.btn-secondary:hover { border-color: var(--brand); color: var(--brand); background: var(--brand-light); }
.btn-danger { background: var(--danger-light); color: var(--danger); border: 1.5px solid #fecaca; }
.btn-danger:hover { background: var(--danger); color: #fff; }
.btn-warning { background: var(--warning-light); color: var(--warning); border: 1.5px solid #fde68a; }
.btn-warning:hover { background: var(--warning); color: #fff; }
.btn-sm { padding: 7px 14px; font-size: 12.5px; }
.btn-xs { padding: 5px 10px; font-size: 12px; }
.btn-save {
    background: linear-gradient(135deg, #1d4ed8, #2563eb); color: #fff;
    padding: 10px 22px; border-radius: var(--radius-sm); font-size: 14px; font-weight: 700;
    cursor: pointer; border: none; transition: all .18s; font-family: var(--font-body);
    display: inline-flex; align-items: center; gap: 6px;
}
.btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(37,99,235,.4); }

/* ── Alert ── */
.alert {
    display: flex; align-items: flex-start; gap: 12px;
    padding: 14px 18px; border-radius: var(--radius); margin-bottom: 18px;
    font-size: 13.5px; font-weight: 500;
}
.alert-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
.alert-danger   { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
.alert-info     { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }

/* ── Stats ── */
.stat-row { display: grid; grid-template-columns: repeat(4,1fr); gap: 14px; margin-bottom: 24px; }
.stat-card {
    background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg);
    padding: 18px 20px; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 16px;
    transition: box-shadow .18s, transform .18s;
}
.stat-card:hover { box-shadow: var(--shadow); transform: translateY(-2px); }
.stat-icon {
    width: 48px; height: 48px; border-radius: var(--radius); display: flex;
    align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0;
}
.stat-val { font-family: var(--font-display); font-size: 28px; font-weight: 800; line-height: 1; }
.stat-label { font-size: 12px; color: var(--text-3); margin-top: 3px; font-weight: 500; }

/* ── Filter bar ── */
.filter-bar { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
.form-control {
    width: 100%; padding: 9px 14px; border: 1.5px solid var(--border); border-radius: var(--radius-sm);
    font-size: 13.5px; color: var(--text); background: var(--surface); font-family: var(--font-body);
    transition: border-color .15s, box-shadow .15s; outline: none;
}
.form-control:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(37,99,235,.1); }
.form-control::placeholder { color: #94a3b8; }
.search-wrap { position: relative; flex: 1; min-width: 220px; }
.search-wrap input { padding-left: 40px; }
.search-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: var(--text-3); font-size: 15px; pointer-events: none; }

/* ── Toggle ── */
.view-toggle { display: flex; background: var(--bg); border-radius: var(--radius-sm); padding: 3px; gap: 2px; }
.vt-btn {
    padding: 6px 12px; border-radius: 6px; border: none; background: none;
    cursor: pointer; font-size: 14px; color: var(--text-3); transition: all .15s;
}
.vt-btn.active { background: var(--surface); color: var(--brand); box-shadow: var(--shadow-sm); }

/* ── Card ── */
.card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; }
.card-header { padding: 16px 20px; border-bottom: 1px solid var(--border-light); display: flex; align-items: center; justify-content: space-between; }
.card-title { font-family: var(--font-display); font-size: 15px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
.card-body { padding: 20px; }

/* ── Badge ── */
.badge {
    display: inline-flex; align-items: center; gap: 3px;
    padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 600; white-space: nowrap;
}
.badge-primary { background: #eff6ff; color: #1d4ed8; }
.badge-success { background: #f0fdf4; color: #166534; }
.badge-warning { background: #fffbeb; color: #92400e; }
.badge-danger  { background: #fef2f2; color: #991b1b; }
.badge-muted   { background: var(--bg); color: var(--text-3); }

/* ── Table ── */
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
thead tr { background: #f8fafc; }
th { padding: 11px 14px; text-align: left; font-size: 11.5px; font-weight: 700; color: var(--text-3); text-transform: uppercase; letter-spacing: .4px; border-bottom: 1px solid var(--border); white-space: nowrap; }
td { padding: 13px 14px; border-bottom: 1px solid var(--border-light); vertical-align: middle; }
tbody tr:last-child td { border-bottom: none; }
tbody tr:hover { background: #f8fafc; }

/* ── Car Grid ── */
.car-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; }
.car-card {
    background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg);
    overflow: hidden; box-shadow: var(--shadow-sm); transition: box-shadow .2s, transform .2s;
}
.car-card:hover { box-shadow: var(--shadow); transform: translateY(-3px); }
.car-img {
    width: 100%; height: 160px; object-fit: cover;
    background: linear-gradient(135deg, #e2e8f0, #f1f5f9);
}
.car-img-placeholder {
    width: 100%; height: 160px; display: flex; align-items: center; justify-content: center;
    background: linear-gradient(135deg, #dbeafe, #eff6ff); font-size: 52px;
}
.car-card-body { padding: 16px; }
.car-name { font-family: var(--font-display); font-size: 15px; font-weight: 700; color: var(--text); }
.car-price { font-size: 13px; font-weight: 700; color: var(--brand); margin-top: 4px; }
.car-meta { display: flex; align-items: center; justify-content: space-between; margin-top: 12px; }
.car-actions { display: flex; gap: 8px; margin-top: 12px; }
.car-actions .btn { flex: 1; justify-content: center; }

/* ── Modal ── */
.modal-overlay {
    display: none; position: fixed; inset: 0; background: rgba(15,23,42,.55);
    backdrop-filter: blur(4px); z-index: 100; align-items: center; justify-content: center; padding: 16px;
}
.modal-overlay.active { display: flex; }
.modal {
    background: var(--surface); border-radius: var(--radius-lg); box-shadow: var(--shadow-lg);
    width: 100%; max-height: 92vh; overflow-y: auto; animation: modalIn .22s ease;
}
@keyframes modalIn { from { opacity: 0; transform: translateY(-16px) scale(.97); } to { opacity: 1; transform: none; } }
.modal-header {
    padding: 20px 24px 18px; border-bottom: 1px solid var(--border);
    display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
    background: linear-gradient(135deg, #0f172a, #1e3a5f); color: #fff;
    border-radius: var(--radius-lg) var(--radius-lg) 0 0;
}
.modal-title { font-family: var(--font-display); font-size: 17px; font-weight: 800; color: #fff; }
.modal-sub { font-size: 12.5px; color: #94a3b8; margin-top: 3px; }
.modal-close {
    background: rgba(255,255,255,.15); border: none; color: #fff; width: 30px; height: 30px;
    border-radius: 50%; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center;
    transition: background .15s; flex-shrink: 0;
}
.modal-close:hover { background: rgba(255,255,255,.3); }
.modal-body { padding: 22px 24px; display: flex; flex-direction: column; gap: 16px; }
.modal-footer { padding: 16px 24px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 10px; background: #f8fafc; border-radius: 0 0 var(--radius-lg) var(--radius-lg); }

/* ── Form ── */
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-label { font-size: 12.5px; font-weight: 700; color: var(--text-2); text-transform: uppercase; letter-spacing: .4px; }
.form-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.harga-prefix { position: relative; }
.harga-prefix .form-control { padding-left: 40px; }
.rp-label { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); font-size: 13px; font-weight: 700; color: var(--text-3); pointer-events: none; }

/* ── Kondisi opts ── */
.kondisi-opts { display: flex; flex-direction: column; gap: 8px; }
.kondisi-opt {
    display: flex; align-items: center; gap: 10px; padding: 11px 14px;
    border: 1.5px solid var(--border); border-radius: var(--radius-sm); cursor: pointer;
    transition: all .15s; font-size: 13.5px;
}
.kondisi-opt:hover { border-color: var(--brand); background: var(--brand-light); }
.kondisi-opt input[type="radio"] { accent-color: var(--brand); }
.kondisi-opt input[type="radio"]:checked + .kondisi-opt { border-color: var(--brand); }

/* ── Image upload ── */
.img-upload-area {
    border: 2px dashed var(--border); border-radius: var(--radius); padding: 24px;
    text-align: center; cursor: pointer; transition: all .2s; background: var(--bg);
    position: relative;
}
.img-upload-area:hover { border-color: var(--brand); background: var(--brand-light); }
.img-upload-area.has-image { padding: 0; border-style: solid; border-color: var(--brand); }
.img-upload-area input { position: absolute; inset: 0; opacity: 0; cursor: pointer; z-index: 5; }
.img-preview { width: 100%; height: 180px; object-fit: cover; border-radius: calc(var(--radius) - 2px); display: none; }
.img-upload-placeholder { pointer-events: none; }
.img-upload-icon { font-size: 36px; margin-bottom: 8px; }
.img-upload-text { font-size: 13px; color: var(--text-3); }
.img-upload-hint { font-size: 11px; color: var(--text-3); margin-top: 4px; }

/* ── Empty ── */
.empty-state { text-align: center; padding: 52px 20px; }
.empty-icon { font-size: 48px; margin-bottom: 12px; }
.empty-title { font-family: var(--font-display); font-size: 17px; font-weight: 700; color: var(--text-2); }
.empty-desc { font-size: 13px; color: var(--text-3); margin-top: 6px; }

@media (max-width: 768px) {
    .page-content { padding: 16px; }
    .stat-row { grid-template-columns: repeat(2, 1fr); }
    .car-grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
    .form-row-2 { grid-template-columns: 1fr; }
}
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">

        <!-- Topbar -->
        <div class="topbar">
            <div>
                <div class="topbar-title">🚗 Data Mobil</div>
                <div class="topbar-subtitle">Kelola armada kendaraan — <?= $stats_mobil['total_unit'] ?? 0 ?> unit total</div>
            </div>
            <div class="topbar-right">
                <div class="view-toggle">
                    <button class="vt-btn active" id="btnGrid" onclick="setView('grid')" title="Grid">⊞</button>
                    <button class="vt-btn" id="btnTable" onclick="setView('table')" title="Tabel">☰</button>
                </div>
                <button class="btn btn-primary" onclick="openModal('modalTambah')">
                    <span>➕</span> Tambah Mobil
                </button>
            </div>
        </div>

        <div class="page-content">
            <?php if ($success): ?>
            <div class="alert alert-success"><span style="font-size:18px">✅</span> <div><?= $success ?></div></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-danger"><span style="font-size:18px">❌</span> <div><?= $error ?></div></div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stat-row">
                <a href="mobil.php?view=<?= urlencode($view) ?>" class="stat-card" style="text-decoration:none;color:inherit">
                    <div class="stat-icon" style="background:#eff6ff">🚗</div>
                    <div>
                        <div class="stat-val" style="color:var(--brand)"><?= $stats_mobil['total'] ?? 0 ?></div>
                        <div class="stat-label">Total Jenis</div>
                    </div>
                </a>
                <a href="mobil.php?kondisi=Baik&view=<?= urlencode($view) ?>" class="stat-card" style="text-decoration:none;color:inherit">
                    <div class="stat-icon" style="background:#f0fdf4">✅</div>
                    <div>
                        <div class="stat-val" style="color:#16a34a"><?= $stats_mobil['baik'] ?? 0 ?></div>
                        <div class="stat-label">Kondisi Baik</div>
                    </div>
                </a>
                <a href="mobil.php?kondisi=Rusak%20Ringan&view=<?= urlencode($view) ?>" class="stat-card" style="text-decoration:none;color:inherit">
                    <div class="stat-icon" style="background:#fffbeb">⚠️</div>
                    <div>
                        <div class="stat-val" style="color:#d97706"><?= $stats_mobil['rusak'] ?? 0 ?></div>
                        <div class="stat-label">Rusak Ringan</div>
                    </div>
                </a>
                <a href="mobil.php?kondisi=Dalam%20Perbaikan&view=<?= urlencode($view) ?>" class="stat-card" style="text-decoration:none;color:inherit">
                    <div class="stat-icon" style="background:#fef2f2">🔧</div>
                    <div>
                        <div class="stat-val" style="color:#dc2626"><?= $stats_mobil['perbaikan'] ?? 0 ?></div>
                        <div class="stat-label">Dalam Perbaikan</div>
                    </div>
                </a>
            </div>

            <!-- Filter -->
            <form method="GET" class="filter-bar">
                <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
                <div class="search-wrap">
                    <span class="search-icon">🔍</span>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama mobil, kondisi..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <select name="kondisi" class="form-control" style="width:190px" onchange="this.form.submit()">
                    <option value="">Semua Kondisi</option>
                    <option value="Baik" <?= $kondisi_filter==='Baik'?'selected':'' ?>>✅ Baik</option>
                    <option value="Rusak Ringan" <?= $kondisi_filter==='Rusak Ringan'?'selected':'' ?>>⚠️ Rusak Ringan</option>
                    <option value="Dalam Perbaikan" <?= $kondisi_filter==='Dalam Perbaikan'?'selected':'' ?>>🔧 Dalam Perbaikan</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <?php if ($search || $kondisi_filter): ?>
                <a href="mobil.php" class="btn btn-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>

            <!-- GRID VIEW -->
            <div id="viewGrid">
                <?php if (count($mobil_rows) === 0): ?>
                <div class="empty-state">
                    <div class="empty-icon">🚘</div>
                    <div class="empty-title">Tidak ada mobil ditemukan</div>
                    <div class="empty-desc">Coba ubah filter atau <a href="mobil.php" style="color:var(--brand)">reset pencarian</a></div>
                </div>
                <?php else: ?>
                <div class="car-grid">
                    <?php foreach ($mobil_rows as $m):
                        $is_avail = $m['status'] === 'Tersedia';
                        $k = $m['kondisi'];
                        $kondisi_color = $k==='Baik' ? 'badge-success' : ($k==='Rusak Ringan' ? 'badge-warning' : 'badge-danger');
                    ?>
                    <div class="car-card">
                        <?php if (!empty($m['gambar']) && file_exists($upload_dir . $m['gambar'])): ?>
                        <img src="../assets/uploads/mobil/<?= htmlspecialchars($m['gambar']) ?>" alt="<?= htmlspecialchars($m['nama_mobil']) ?>" class="car-img">
                        <?php else: ?>
                        <div class="car-img-placeholder">🚗</div>
                        <?php endif; ?>
                        <div class="car-card-body">
                            <div class="car-name"><?= htmlspecialchars($m['nama_mobil']) ?></div>
                            <div class="car-price">Rp <?= number_format($m['harga_sewa'],0,',','.') ?> / hari</div>
                            <div class="car-meta">
                                <span class="badge <?= $kondisi_color ?>"><?= $k ?></span>
                                <span class="badge <?= $is_avail ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $is_avail ? '✅ Tersedia' : '❌ Habis' ?>
                                </span>
                            </div>
                            <div style="font-size:12px;color:var(--text-3);margin-top:8px">📦 <?= $m['jumlah'] ?> unit tersedia</div>
                            <div class="car-actions">
                                <button class="btn btn-warning btn-sm" onclick="openEdit(<?= htmlspecialchars(json_encode($m)) ?>)">✏️ Edit</button>
                                <form method="POST" style="flex:1" onsubmit="return confirm('Hapus mobil «<?= addslashes($m['nama_mobil']) ?>»?')">
                                    <input type="hidden" name="action" value="hapus">
                                    <input type="hidden" name="id_mobil" value="<?= $m['id_mobil'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" style="width:100%;justify-content:center">🗑️ Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- TABLE VIEW -->
            <div id="viewTable" style="display:none">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Daftar Mobil
                            <span class="badge badge-primary"><?= count($mobil_rows) ?></span>
                        </span>
                    </div>
                    <div style="padding:0">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Foto</th>
                                        <th>Nama Mobil</th>
                                        <th>Jumlah</th>
                                        <th>Harga/Hari</th>
                                        <th>Kondisi</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (count($mobil_rows) === 0): ?>
                                <tr><td colspan="8"><div class="empty-state"><div class="empty-icon">🚗</div><div class="empty-title">Tidak ada data</div></div></td></tr>
                                <?php else: $no=1; foreach ($mobil_rows as $m):
                                    $is_avail = $m['status'] === 'Tersedia';
                                    $k = $m['kondisi'];
                                    $kondisi_color = $k==='Baik' ? 'badge-success' : ($k==='Rusak Ringan' ? 'badge-warning' : 'badge-danger');
                                ?>
                                <tr>
                                    <td class="text-muted" style="font-size:12px"><?= $no++ ?></td>
                                    <td>
                                        <?php if (!empty($m['gambar']) && file_exists($upload_dir . $m['gambar'])): ?>
                                        <img src="../assets/uploads/mobil/<?= htmlspecialchars($m['gambar']) ?>" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border)">
                                        <?php else: ?>
                                        <div style="width:56px;height:40px;border-radius:6px;background:linear-gradient(135deg,#dbeafe,#eff6ff);display:flex;align-items:center;justify-content:center;font-size:20px">🚗</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($m['nama_mobil']) ?></strong></td>
                                    <td><span class="badge badge-muted"><?= $m['jumlah'] ?> unit</span></td>
                                    <td style="font-weight:700;color:var(--brand)">Rp <?= number_format($m['harga_sewa'],0,',','.') ?></td>
                                    <td><span class="badge <?= $kondisi_color ?>"><?= $k ?></span></td>
                                    <td>
                                        <?php if ($is_avail): ?>
                                        <span class="badge badge-success">✅ Tersedia</span>
                                        <?php else: ?>
                                        <span class="badge badge-danger">❌ Habis</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px">
                                            <button class="btn btn-warning btn-xs" onclick="openEdit(<?= htmlspecialchars(json_encode($m)) ?>)">✏️ Edit</button>
                                            <form method="POST" onsubmit="return confirm('Hapus mobil «<?= addslashes($m['nama_mobil']) ?>» ini?')">
                                                <input type="hidden" name="action" value="hapus">
                                                <input type="hidden" name="id_mobil" value="<?= $m['id_mobil'] ?>">
                                                <button type="submit" class="btn btn-danger btn-xs">🗑️</button>
                                            </form>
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
</div>

<!-- ═══════════════ MODAL TAMBAH ═══════════════ -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal" style="max-width:560px">
        <div class="modal-header">
            <div>
                <div class="modal-title">🚗 Tambah Mobil Baru</div>
                <div class="modal-sub">Masukkan informasi lengkap kendaraan</div>
            </div>
            <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">

                <!-- Image Upload -->
                <div class="form-group">
                    <label class="form-label">📸 Foto Mobil</label>
                    <div class="img-upload-area" id="uploadArea" onclick="document.getElementById('imgInput').click()">
                        <input type="file" name="gambar" id="imgInput" accept="image/*" style="display:none" onchange="previewImage(this,'imgPreview','uploadArea','uploadPlaceholder')">
                        <img id="imgPreview" class="img-preview" alt="Preview">
                        <div class="img-upload-placeholder" id="uploadPlaceholder">
                            <div class="img-upload-icon">📷</div>
                            <div class="img-upload-text" style="font-weight:600;color:var(--text-2)">Klik untuk upload foto</div>
                            <div class="img-upload-hint">JPG, PNG, atau WEBP • Maks. 3MB</div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Mobil</label>
                    <input type="text" name="nama_mobil" class="form-control" placeholder="cth: Toyota Avanza" required>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label">Jumlah Unit</label>
                        <input type="number" name="jumlah" class="form-control" min="1" value="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Sewa / Hari</label>
                        <div class="harga-prefix">
                            <span class="rp-label">Rp</span>
                            <input type="number" name="harga_sewa" class="form-control" placeholder="300000" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Kondisi Kendaraan</label>
                    <div class="kondisi-opts">
                        <label class="kondisi-opt"><input type="radio" name="kondisi" value="Baik" checked> ✅ Baik — siap disewa</label>
                        <label class="kondisi-opt"><input type="radio" name="kondisi" value="Rusak Ringan"> ⚠️ Rusak Ringan</label>
                        <label class="kondisi-opt"><input type="radio" name="kondisi" value="Dalam Perbaikan"> 🔧 Dalam Perbaikan</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn-save">💾 Simpan Mobil</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════ MODAL EDIT ═══════════════ -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal" style="max-width:560px">
        <div class="modal-header" style="background:linear-gradient(135deg,#3b0764,#7c3aed)">
            <div>
                <div class="modal-title">✏️ Edit Data Mobil</div>
                <div class="modal-sub">Perbarui informasi kendaraan</div>
            </div>
            <button class="modal-close" onclick="closeModal('modalEdit')">✕</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id_mobil" id="edit_id">
            <input type="hidden" name="old_gambar" id="edit_old_gambar">
            <div class="modal-body">

                <!-- Image Upload Edit -->
                <div class="form-group">
                    <label class="form-label">📸 Foto Mobil</label>
                    <div class="img-upload-area" id="editUploadArea" onclick="document.getElementById('editImgInput').click()">
                        <input type="file" name="gambar" id="editImgInput" accept="image/*" style="display:none" onchange="previewImage(this,'editImgPreview','editUploadArea','editUploadPlaceholder')">
                        <img id="editImgPreview" class="img-preview" alt="Preview">
                        <div class="img-upload-placeholder" id="editUploadPlaceholder">
                            <div class="img-upload-icon">📷</div>
                            <div class="img-upload-text" style="font-weight:600;color:var(--text-2)">Klik untuk ganti foto</div>
                            <div class="img-upload-hint">Biarkan kosong jika tidak ingin mengubah foto</div>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nama Mobil</label>
                    <input type="text" name="nama_mobil" id="edit_nama" class="form-control" required>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label class="form-label">Jumlah Unit</label>
                        <input type="number" name="jumlah" id="edit_jumlah" class="form-control" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Harga Sewa / Hari</label>
                        <div class="harga-prefix">
                            <span class="rp-label">Rp</span>
                            <input type="number" name="harga_sewa" id="edit_harga" class="form-control" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Kondisi Kendaraan</label>
                    <div class="kondisi-opts">
                        <label class="kondisi-opt"><input type="radio" name="kondisi" id="edit_k_baik" value="Baik"> ✅ Baik — siap disewa</label>
                        <label class="kondisi-opt"><input type="radio" name="kondisi" id="edit_k_ringan" value="Rusak Ringan"> ⚠️ Rusak Ringan</label>
                        <label class="kondisi-opt"><input type="radio" name="kondisi" id="edit_k_perbaikan" value="Dalam Perbaikan"> 🔧 Dalam Perbaikan</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEdit')">Batal</button>
                <button type="submit" class="btn-save" style="background:linear-gradient(135deg,#5b21b6,#7c3aed)">💾 Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
const UPLOAD_DIR = '../assets/uploads/mobil/';

function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function previewImage(input, previewId, areaId, placeholderId) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        const img = document.getElementById(previewId);
        const area = document.getElementById(areaId);
        const placeholder = document.getElementById(placeholderId);
        img.src = e.target.result;
        img.style.display = 'block';
        placeholder.style.display = 'none';
        area.classList.add('has-image');
    };
    reader.readAsDataURL(input.files[0]);
}

function openEdit(data) {
    document.getElementById('edit_id').value      = data.id_mobil;
    document.getElementById('edit_nama').value    = data.nama_mobil;
    document.getElementById('edit_jumlah').value  = data.jumlah;
    document.getElementById('edit_harga').value   = data.harga_sewa;
    document.getElementById('edit_old_gambar').value = data.gambar || '';

    // Show existing image
    const preview = document.getElementById('editImgPreview');
    const area    = document.getElementById('editUploadArea');
    const placeholder = document.getElementById('editUploadPlaceholder');
    if (data.gambar) {
        preview.src = UPLOAD_DIR + data.gambar;
        preview.style.display = 'block';
        placeholder.style.display = 'none';
        area.classList.add('has-image');
    } else {
        preview.style.display = 'none';
        placeholder.style.display = 'block';
        area.classList.remove('has-image');
    }

    const map = {'Baik':'edit_k_baik','Rusak Ringan':'edit_k_ringan','Dalam Perbaikan':'edit_k_perbaikan'};
    document.getElementById(map[data.kondisi] || 'edit_k_baik').checked = true;
    openModal('modalEdit');
}

function setView(v) {
    document.getElementById('viewGrid').style.display  = v === 'grid'  ? '' : 'none';
    document.getElementById('viewTable').style.display = v === 'table' ? '' : 'none';
    document.getElementById('btnGrid').classList.toggle('active',  v === 'grid');
    document.getElementById('btnTable').classList.toggle('active', v === 'table');
    localStorage.setItem('mobilView', v);
}

// Restore saved view
const savedView = localStorage.getItem('mobilView') || 'grid';
setView(savedView);

document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('active'); });
});
</script>
</body>
</html>