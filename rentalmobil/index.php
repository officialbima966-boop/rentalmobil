<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    if (is_admin()) header('Location: admin/dashboard.php');
    else header('Location: penyewa/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $pass_md5 = md5($password);
        $stmt = $conn->prepare("SELECT * FROM user WHERE username = ? AND password = ?");
        $stmt->bind_param("ss", $username, $pass_md5);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user) {
            session_start();
            $_SESSION['id_user'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: penyewa/dashboard.php');
            }
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        $error = 'Mohon isi semua kolom!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Rental Mobil</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.login-role-tabs {
    display: flex; gap: 0; margin-bottom: 24px;
    border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm);
    overflow: hidden;
}
.role-tab {
    flex: 1; padding: 9px; text-align: center;
    font-size: 13px; font-weight: 600; cursor: pointer;
    color: var(--gray-500); background: var(--gray-50);
    border: none; font-family: inherit;
    transition: all .2s;
}
.role-tab.active { background: var(--primary); color: var(--white); }
.demo-hint {
    margin-top: 20px; padding: 14px;
    background: var(--gray-50); border-radius: var(--radius-sm);
    border: 1px solid var(--gray-200);
}
.demo-hint p { font-size: 12px; color: var(--gray-600); margin-bottom: 4px; font-weight: 600; }
.demo-hint .accounts { display: flex; gap: 16px; flex-wrap: wrap; }
.demo-account {
    font-size: 11px; color: var(--gray-500);
    background: var(--white); border: 1px solid var(--gray-200);
    padding: 5px 10px; border-radius: 6px; cursor: pointer;
    transition: border-color .2s;
}
.demo-account:hover { border-color: var(--primary); color: var(--primary); }
</style>
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">
            <div class="icon">🚗</div>
            <div>
                <h1>Rental Mobil Suryat<br><span>XI RPL 1 — 2025/2026</span></h1>
            </div>
        </div>

        <h2 class="login-title">Selamat Datang</h2>
        <p class="login-subtitle">Masuk untuk mengakses sistem rental mobil</p>

        <?php if ($error): ?>
        <div class="alert alert-danger">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control"
                       placeholder="Masukkan username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:4px">
                🔐 Masuk
            </button>
        </form>

    
            </div>
        </div>
    </div>
</div>

<script>
function fillLogin(user, pass) {
    document.querySelector('[name=username]').value = user;
    document.querySelector('[name=password]').value = pass;
}
</script>
</body>
</html>
