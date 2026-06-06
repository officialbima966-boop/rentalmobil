<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_penyewa();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_mobil    = (int)$_POST['id_mobil'];
    $jumlah      = (int)$_POST['jumlah'];
    $tgl_kembali = $_POST['tanggal_kembali'];
    $id_user     = $_SESSION['id_user'];

    if (!$tgl_kembali || strtotime($tgl_kembali) <= strtotime('today')) {
        $error = "Tanggal kembali harus lebih dari hari ini!";
    } elseif ($jumlah < 1) {
        $error = "Jumlah sewa minimal 1!";
    } else {
        $stmt = $conn->prepare("CALL sewa_mobil(?, ?, ?, ?)");
        $stmt->bind_param("iiis", $id_user, $id_mobil, $jumlah, $tgl_kembali);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            $row    = $result->fetch_assoc();
            if ($row && $row['result'] === 'success') $success = $row['message'];
            else $error = $row['message'] ?? "Gagal menyewa!";
        } else {
            $error = "Gagal menyewa: " . $conn->error;
        }
        $stmt->close();
        while ($conn->more_results()) $conn->next_result();
    }
}

$search     = trim($_GET['q'] ?? '');
$where      = $search ? "WHERE nama_mobil LIKE '%" . $conn->real_escape_string($search) . "%'" : '';
$mobil_list = $conn->query("SELECT *, status_mobil(jumlah) AS status FROM mobil $where ORDER BY id_mobil");

define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/mobil/');
define('UPLOAD_URL',  '../assets/uploads/mobil/');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Katalog Mobil — Penyewa</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.mobil-card-img {
    width:100%; height:170px; overflow:hidden;
    border-radius:var(--radius-md,10px) var(--radius-md,10px) 0 0;
    position:relative; background:#e5e7eb;
    display:flex; align-items:center; justify-content:center;
}
.mobil-card-img img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .3s; }
.mobil-card:hover .mobil-card-img img { transform:scale(1.05); }
.mobil-card-img::after {
    content:''; position:absolute; inset:0;
    background:linear-gradient(to bottom,transparent 50%,rgba(0,0,0,.3) 100%);
    pointer-events:none;
}
.no-img-placeholder {
    display:flex; align-items:center; justify-content:center;
    width:100%; height:100%; font-size:52px;
    background:linear-gradient(135deg,#1a56db,#1e40af); color:#fff;
}
.no-img-placeholder.unavailable { background:linear-gradient(135deg,#6b7280,#4b5563); }
.img-status-badge {
    position:absolute; top:10px; right:10px; z-index:2;
    font-size:11px; font-weight:700; padding:3px 10px;
    border-radius:20px; letter-spacing:.5px;
}
.img-status-badge.tersedia { background:#d1fae5; color:#065f46; }
.img-status-badge.habis    { background:#fee2e2; color:#991b1b; }
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">🚗 Katalog Mobil</div>
                <div class="topbar-subtitle">Pilih kendaraan yang tersedia</div>
            </div>
        </div>
        <div class="page-content">

            <?php if ($success): ?>
            <div class="alert alert-success" style="display:flex;gap:10px;align-items:flex-start">
                <span style="font-size:20px">✅</span>
                <div>
                    <strong>Sewa Berhasil!</strong>
                    <div style="font-size:13px;margin-top:3px"><?= htmlspecialchars($success) ?></div>
                    <div style="font-size:12px;margin-top:6px">
                        Pantau di <a href="riwayat.php" style="color:#15803d;font-weight:700">Riwayat Sewa →</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="GET" class="filter-bar">
                <div class="search-box" style="max-width:380px">
                    <input type="text" name="q" class="form-control"
                           placeholder="Cari nama mobil..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                <?php if ($search): ?>
                <a href="mobil.php" class="btn btn-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>

            <?php
            $mobil_arr = [];
            while ($m = $mobil_list->fetch_assoc()) $mobil_arr[] = $m;
            ?>

            <?php if (empty($mobil_arr)): ?>
            <div class="empty-state">
                <div class="empty-icon">🚗</div>
                <div class="empty-title">Tidak ada mobil ditemukan</div>
            </div>
            <?php else: ?>
            <div class="mobil-grid">
                <?php foreach ($mobil_arr as $m):
                    $tersedia   = $m['status'] === 'Tersedia';
                    $namaFile   = !empty($m['gambar']) ? $m['gambar'] : '';
                    $gambarPath = UPLOAD_PATH . $namaFile;
                    $gambarUrl  = UPLOAD_URL  . $namaFile;
                    $adaGambar  = $namaFile && file_exists($gambarPath);
                    $icons      = ['🚗','🚙','🏎️','🚕'];
                    $icon       = $icons[$m['id_mobil'] % 4];
                ?>
                <div class="mobil-card">
                    <div class="mobil-card-img">
                        <?php if ($adaGambar): ?>
                            <img src="<?= htmlspecialchars($gambarUrl) ?>"
                                 alt="<?= htmlspecialchars($m['nama_mobil']) ?>"
                                 loading="lazy"
                                 onerror="this.parentElement.innerHTML='<div class=\'no-img-placeholder <?= !$tersedia ? 'unavailable' : '' ?>\'><?= $icon ?></div>'">
                        <?php else: ?>
                            <div class="no-img-placeholder <?= !$tersedia ? 'unavailable' : '' ?>">
                                <?= $icon ?>
                            </div>
                        <?php endif; ?>
                        <span class="img-status-badge <?= $tersedia ? 'tersedia' : 'habis' ?>">
                            <?= $tersedia ? '✅ Tersedia' : '❌ Habis' ?>
                        </span>
                    </div>
                    <div class="mobil-card-body">
                        <div class="mobil-card-name"><?= htmlspecialchars($m['nama_mobil']) ?></div>
                        <div class="mobil-card-info">
                            <div class="mobil-info-row">
                                <span class="label">Tersedia</span>
                                <span class="value"><?= $m['jumlah'] ?> unit</span>
                            </div>
                            <div class="mobil-info-row">
                                <span class="label">Kondisi</span>
                                <span class="value"><?= htmlspecialchars($m['kondisi']) ?></span>
                            </div>
                        </div>
                        <div class="mobil-price" style="margin-bottom:14px">
                            <?= rupiah($m['harga_sewa']) ?>/hari
                        </div>
                        <?php if ($tersedia): ?>
                        <button class="btn btn-primary btn-block"
                            onclick="openSewa(<?= htmlspecialchars(json_encode($m)) ?>, '<?= $adaGambar ? addslashes($gambarUrl) : '' ?>')">
                            🚗 Sewa Sekarang
                        </button>
                        <?php else: ?>
                        <button class="btn btn-secondary btn-block" disabled>Tidak Tersedia</button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Sewa -->
<div class="modal-overlay" id="modalSewa">
    <div class="modal" style="max-width:480px">
        <div class="modal-header">
            <div class="modal-title">🚗 Form Penyewaan</div>
            <button class="modal-close" onclick="closeModal('modalSewa')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="id_mobil" id="sewa_id_mobil">
            <div class="modal-body">
                <div style="background:#f8fafc;border-radius:10px;padding:14px;margin-bottom:18px;border:1px solid #e2e8f0;display:flex;gap:12px;align-items:center">
                    <div id="modal_img_wrap" style="width:76px;height:56px;border-radius:8px;overflow:hidden;flex-shrink:0;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:28px"></div>
                    <div>
                        <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:2px">Mobil Dipilih</div>
                        <div style="font-size:16px;font-weight:700;color:#0f172a" id="sewa_nama_mobil">-</div>
                        <div style="color:#2563eb;font-weight:700;font-size:13px" id="sewa_harga">-</div>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Jumlah Unit</label>
                    <input type="number" name="jumlah" id="sewa_jumlah"
                           class="form-control" min="1" value="1" required>
                    <small class="text-muted" id="sewa_stok_info"></small>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Pengembalian</label>
                    <input type="date" name="tanggal_kembali" id="sewa_tgl_kembali"
                           class="form-control"
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                </div>
                <div style="background:#eff6ff;border-radius:10px;padding:14px">
                    <div style="font-size:11px;color:#64748b;margin-bottom:4px">💰 Estimasi Biaya</div>
                    <div style="font-size:20px;font-weight:800;color:#1d4ed8" id="est_biaya">-</div>
                    <div style="font-size:12px;color:#94a3b8" id="est_hari">Pilih tanggal kembali</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalSewa')">Batal</button>
                <button type="submit" class="btn btn-primary">✅ Konfirmasi Sewa</button>
            </div>
        </form>
    </div>
</div>

<script>
let sewaData = null;
function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function openSewa(data, gambarUrl) {
    sewaData = data;
    document.getElementById('sewa_id_mobil').value = data.id_mobil;
    document.getElementById('sewa_nama_mobil').textContent = data.nama_mobil;
    document.getElementById('sewa_harga').textContent = 'Rp ' + parseInt(data.harga_sewa).toLocaleString('id-ID') + '/hari';
    document.getElementById('sewa_stok_info').textContent = 'Maks. ' + data.jumlah + ' unit';
    document.getElementById('sewa_jumlah').max = data.jumlah;
    document.getElementById('sewa_tgl_kembali').value = '';

    const imgWrap = document.getElementById('modal_img_wrap');
    imgWrap.innerHTML = gambarUrl
        ? `<img src="${gambarUrl}" style="width:100%;height:100%;object-fit:cover" onerror="this.parentElement.textContent='🚗'">`
        : '🚗';

    hitungEstimasi();
    openModal('modalSewa');
}

function hitungEstimasi() {
    if (!sewaData) return;
    const tgl = document.getElementById('sewa_tgl_kembali').value;
    const jml = parseInt(document.getElementById('sewa_jumlah').value) || 1;
    if (tgl) {
        const hari = Math.ceil((new Date(tgl) - new Date()) / 86400000);
        if (hari > 0) {
            const total = hari * jml * parseInt(sewaData.harga_sewa);
            document.getElementById('est_biaya').textContent = 'Rp ' + total.toLocaleString('id-ID');
            document.getElementById('est_hari').textContent  = hari + ' hari × ' + jml + ' unit';
            return;
        }
    }
    document.getElementById('est_biaya').textContent = '-';
    document.getElementById('est_hari').textContent  = 'Pilih tanggal kembali';
}

document.getElementById('sewa_tgl_kembali').addEventListener('change', hitungEstimasi);
document.getElementById('sewa_jumlah').addEventListener('input', hitungEstimasi);
document.querySelectorAll('.modal-overlay').forEach(o =>
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('active'); })
);
</script>
</body>
</html>