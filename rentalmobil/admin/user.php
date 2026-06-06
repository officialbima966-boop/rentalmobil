<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_admin();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'tambah') {
        $nama     = trim($_POST['nama']);
        $username = trim($_POST['username']);
        $password = md5(trim($_POST['password']));
        $role     = $_POST['role'];
        // Validate
        if (strlen(trim($_POST['password'])) < 6) {
            $error = "Password minimal 6 karakter!";
        } else {
            $cek = $conn->query("SELECT id_user FROM user WHERE username='".addslashes($username)."'")->num_rows;
            if ($cek > 0) {
                $error = "Username <strong>$username</strong> sudah digunakan!";
            } else {
                $stmt = $conn->prepare("INSERT INTO user (nama, username, password, role) VALUES (?,?,?,?)");
                $stmt->bind_param("ssss", $nama, $username, $password, $role);
                if ($stmt->execute()) $success = "User <strong>".htmlspecialchars($nama)."</strong> berhasil ditambahkan!";
                else $error = "Gagal menambah user!";
            }
        }
    }

    if ($action === 'hapus') {
        $id = (int)$_POST['id_user'];
        if ($id == $_SESSION['id_user']) {
            $error = "Tidak bisa menghapus akun sendiri!";
        } else {
            // Check if has active rentals
            $cek_sewa = $conn->query("SELECT COUNT(*) AS c FROM penyewaan WHERE id_user=$id AND status='disewa'")->fetch_assoc()['c'];
            if ($cek_sewa > 0) {
                $error = "User masih memiliki penyewaan aktif, tidak bisa dihapus!";
            } else {
                $conn->query("DELETE FROM user WHERE id_user=$id");
                $success = "User berhasil dihapus!";
            }
        }
    }

    if ($action === 'reset_password') {
        $id  = (int)$_POST['id_user'];
        $pwd = md5('123456');
        $conn->query("UPDATE user SET password='$pwd' WHERE id_user=$id");
        $success = "Password berhasil direset ke <strong>123456</strong>. Segera ubah setelah login!";
    }
}

$search = trim($_GET['q'] ?? '');
$role_filter = $_GET['role'] ?? '';
$where = "WHERE 1=1";
if ($search) $where .= " AND (nama LIKE '%".addslashes($search)."%' OR username LIKE '%".addslashes($search)."%')";
if ($role_filter) $where .= " AND role='".addslashes($role_filter)."'";

$users = $conn->query("SELECT * FROM user $where ORDER BY role, nama");

$cnt_admin   = $conn->query("SELECT COUNT(*) AS c FROM user WHERE role='admin'")->fetch_assoc()['c'];
$cnt_penyewa = $conn->query("SELECT COUNT(*) AS c FROM user WHERE role='penyewa'")->fetch_assoc()['c'];

// Color palette for avatars
$avatar_colors = ['#3b82f6','#8b5cf6','#f59e0b','#22c55e','#f43f5e','#06b6d4','#84cc16','#ec4899'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data User — RentalMobil Admin</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.user-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:14px; }

.user-card {
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius-lg);
    padding:20px;
    display:flex; flex-direction:column; gap:14px;
    box-shadow:var(--shadow-sm);
    transition:box-shadow .18s, transform .18s;
}
.user-card:hover { box-shadow:var(--shadow); transform:translateY(-2px); }
.user-card-top { display:flex; align-items:center; gap:12px; }
.uc-avatar {
    width:48px;height:48px;border-radius:50%;
    display:flex;align-items:center;justify-content:center;
    font-family:var(--font-display);font-size:18px;font-weight:800;
    color:#fff;flex-shrink:0;
}
.uc-name { font-size:15px;font-weight:700;color:var(--text); }
.uc-username { font-size:12px;color:var(--text-3);margin-top:2px; }
.uc-actions { display:flex;gap:8px;align-items:center; }
.uc-self-badge { font-size:11px;color:var(--text-3);padding:4px 8px;background:var(--bg);border-radius:20px; }

.view-toggle { display:flex;gap:6px; }
.vt-btn { padding:6px 10px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--surface);cursor:pointer;transition:all .15s;font-size:14px; }
.vt-btn:hover,.vt-btn.active { border-color:var(--brand);background:var(--brand-light);color:var(--brand); }
</style>
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="topbar">
            <div>
                <div class="topbar-title">👥 Data User</div>
                <div class="topbar-subtitle">Kelola akun admin dan penyewa</div>
            </div>
            <div class="topbar-right">
                <div class="view-toggle">
                    <button class="vt-btn active" id="btnTable" onclick="setView('table')" title="Tabel">☰</button>
                    <button class="vt-btn" id="btnGrid" onclick="setView('grid')" title="Grid">⊞</button>
                </div>
                <button class="btn btn-primary" onclick="openModal('modalTambah')">➕ Tambah User</button>
            </div>
        </div>

        <div class="page-content">
            <?php if ($success): ?><div class="alert alert-success">✅ <?= $success ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger">❌ <?= $error ?></div><?php endif; ?>

            <!-- Filter tabs -->
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
                <a href="user.php<?= $search ? '?q='.urlencode($search) : '' ?>" class="filter-tab <?= !$role_filter ? 'active' : '' ?>"
                   style="padding:7px 16px;border-radius:20px;font-size:12.5px;font-weight:600;border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);transition:all .15s;text-decoration:none;display:inline-block">
                    Semua (<?= $cnt_admin + $cnt_penyewa ?>)
                </a>
                <a href="?role=admin<?= $search ? '&q='.urlencode($search) : '' ?>" class="filter-tab <?= $role_filter==='admin' ? 'active' : '' ?>"
                   style="padding:7px 16px;border-radius:20px;font-size:12.5px;font-weight:600;border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);transition:all .15s;text-decoration:none;display:inline-block">
                    👔 Admin (<?= $cnt_admin ?>)
                </a>
                <a href="?role=penyewa<?= $search ? '&q='.urlencode($search) : '' ?>" class="filter-tab <?= $role_filter==='penyewa' ? 'active' : '' ?>"
                   style="padding:7px 16px;border-radius:20px;font-size:12.5px;font-weight:600;border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);transition:all .15s;text-decoration:none;display:inline-block">
                    👤 Penyewa (<?= $cnt_penyewa ?>)
                </a>
            </div>

            <!-- Search -->
            <form method="GET" class="filter-bar">
                <?php if ($role_filter): ?>
                <input type="hidden" name="role" value="<?= htmlspecialchars($role_filter) ?>">
                <?php endif; ?>
                <div class="search-box">
                    <div style="position:relative">
                        <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-3)">🔍</span>
                        <input type="text" name="q" class="form-control" style="padding-left:36px"
                               placeholder="Cari nama atau username..."
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
                <?php if ($search): ?>
                <a href="user.php<?= $role_filter ? '?role='.$role_filter : '' ?>" class="btn btn-secondary btn-sm">Reset</a>
                <?php endif; ?>
                <span class="text-muted" style="font-size:12px;margin-left:auto;align-self:center"><?= $users->num_rows ?> user ditemukan</span>
            </form>

            <!-- Table View -->
            <div id="viewTable">
                <div class="card">
                    <div class="card-header">
                        <span class="card-title">Daftar User
                            <span class="badge badge-primary" style="margin-left:6px"><?= $users->num_rows ?></span>
                        </span>
                    </div>
                    <div class="card-body" style="padding:0">
                        <?php
                        // Re-fetch for table (since we consumed it above, need new query)
                        $users2 = $conn->query("SELECT * FROM user $where ORDER BY role, nama");
                        ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Nama</th>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php $no=1; while ($u = $users2->fetch_assoc()):
                                    $acolor = $avatar_colors[($u['id_user']-1) % count($avatar_colors)];
                                ?>
                                    <tr>
                                        <td class="text-muted" style="font-size:12px"><?= $no++ ?></td>
                                        <td>
                                            <div style="display:flex;align-items:center;gap:10px">
                                                <div style="width:36px;height:36px;border-radius:50%;background:<?= $acolor ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:13px;font-weight:800;flex-shrink:0">
                                                    <?= strtoupper(substr($u['nama'],0,1)) ?>
                                                </div>
                                                <div>
                                                    <strong><?= htmlspecialchars($u['nama']) ?></strong>
                                                    <?php if ($u['id_user'] == $_SESSION['id_user']): ?>
                                                    <span class="badge badge-primary" style="margin-left:6px;font-size:10px">Anda</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <code style="background:var(--bg);padding:3px 10px;border-radius:6px;font-size:13px">
                                                @<?= htmlspecialchars($u['username']) ?>
                                            </code>
                                        </td>
                                        <td>
                                            <span class="badge <?= $u['role']==='admin' ? 'badge-primary' : 'badge-success' ?>">
                                                <?= $u['role']==='admin' ? '👔 Admin' : '👤 Penyewa' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display:flex;gap:6px">
                                                <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                                                <form method="POST" style="display:inline" onsubmit="return confirm('Reset password user ini ke 123456?')">
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                                    <button type="submit" class="btn btn-warning btn-xs" title="Reset Password">🔑 Reset</button>
                                                </form>
                                                <form method="POST" style="display:inline" onsubmit="return confirm('Hapus user «<?= addslashes($u['nama']) ?>»?')">
                                                    <input type="hidden" name="action" value="hapus">
                                                    <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                                    <button type="submit" class="btn btn-danger btn-xs">🗑️</button>
                                                </form>
                                                <?php else: ?>
                                                <span class="text-muted" style="font-size:12px;padding:4px">(Akun Anda)</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grid View (hidden by default) -->
            <div id="viewGrid" style="display:none">
                <?php
                $users3 = $conn->query("SELECT * FROM user $where ORDER BY role, nama");
                ?>
                <div class="user-grid">
                <?php while ($u = $users3->fetch_assoc()):
                    $acolor = $avatar_colors[($u['id_user']-1) % count($avatar_colors)];
                ?>
                    <div class="user-card">
                        <div class="user-card-top">
                            <div class="uc-avatar" style="background:<?= $acolor ?>">
                                <?= strtoupper(substr($u['nama'],0,1)) ?>
                            </div>
                            <div style="overflow:hidden">
                                <div class="uc-name">
                                    <?= htmlspecialchars($u['nama']) ?>
                                    <?php if ($u['id_user'] == $_SESSION['id_user']): ?>
                                    <span class="badge badge-primary" style="font-size:10px">Anda</span>
                                    <?php endif; ?>
                                </div>
                                <div class="uc-username">@<?= htmlspecialchars($u['username']) ?></div>
                            </div>
                            <div style="margin-left:auto">
                                <span class="badge <?= $u['role']==='admin' ? 'badge-primary' : 'badge-success' ?>">
                                    <?= $u['role']==='admin' ? 'Admin' : 'Penyewa' ?>
                                </span>
                            </div>
                        </div>
                        <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                        <div class="uc-actions">
                            <form method="POST" onsubmit="return confirm('Reset password ke 123456?')" style="flex:1">
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                <button type="submit" class="btn btn-warning btn-sm btn-block">🔑 Reset Pwd</button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Hapus user ini?')">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id_user" value="<?= $u['id_user'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                            </form>
                        </div>
                        <?php else: ?>
                        <span class="uc-self-badge" style="text-align:center">✨ Akun yang sedang login</span>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal Tambah User -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal" style="max-width:460px">
        <div class="modal-header">
            <div>
                <div class="modal-title">👤 Tambah User Baru</div>
                <div class="modal-sub">Buat akun untuk admin atau penyewa</div>
            </div>
            <button class="modal-close" onclick="closeModal('modalTambah')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <div class="input-icon-wrap">
                        <span class="inp-icon">👤</span>
                        <input type="text" name="nama" class="form-control" placeholder="cth: Bima Santoso" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <div class="input-icon-wrap">
                        <span class="inp-icon" style="font-style:normal;font-weight:600;color:var(--text-3)">@</span>
                        <input type="text" name="username" class="form-control" placeholder="cth: bima123" required autocomplete="off">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div style="position:relative">
                        <div class="input-icon-wrap">
                            <span class="inp-icon">🔒</span>
                            <input type="password" name="password" id="pwdInput" class="form-control" placeholder="min. 6 karakter" required autocomplete="new-password">
                        </div>
                        <button type="button" onclick="togglePwd()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--text-3)" id="pwdEye">👁️</button>
                    </div>
                    <div style="font-size:11px;color:var(--text-3);margin-top:4px">Minimal 6 karakter</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Role Pengguna</label>
                    <div class="role-cards">
                        <label class="role-card selected" id="rc_penyewa">
                            <input type="radio" name="role" value="penyewa" checked onchange="selectRole('penyewa')">
                            <div class="rc-icon">👤</div>
                            <div><div class="rc-title">Penyewa</div><div class="rc-desc">Akses sewa mobil</div></div>
                        </label>
                        <label class="role-card" id="rc_admin">
                            <input type="radio" name="role" value="admin" onchange="selectRole('admin')">
                            <div class="rc-icon">👔</div>
                            <div><div class="rc-title">Admin</div><div class="rc-desc">Akses penuh panel</div></div>
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambah')">Batal</button>
                <button type="submit" class="btn-save">💾 Simpan User</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

function selectRole(role) {
    document.getElementById('rc_penyewa').classList.toggle('selected', role==='penyewa');
    document.getElementById('rc_admin').classList.toggle('selected', role==='admin');
}

let pwdVisible = false;
function togglePwd(){
    pwdVisible = !pwdVisible;
    document.getElementById('pwdInput').type = pwdVisible ? 'text' : 'password';
    document.getElementById('pwdEye').textContent = pwdVisible ? '🙈' : '👁️';
}

function setView(v) {
    document.getElementById('viewTable').style.display = v==='table' ? '' : 'none';
    document.getElementById('viewGrid').style.display  = v==='grid'  ? '' : 'none';
    document.getElementById('btnTable').classList.toggle('active', v==='table');
    document.getElementById('btnGrid').classList.toggle('active',  v==='grid');
    localStorage.setItem('userView', v);
}

// Restore view preference
const savedView = localStorage.getItem('userView') || 'table';
setView(savedView);

document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) o.classList.remove('active'); });
});
</script>
</body>
</html>