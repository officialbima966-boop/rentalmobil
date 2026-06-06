<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function is_logged_in() {
    return isset($_SESSION['id_user']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function is_penyewa() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'penyewa';
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: ../index.php');
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        header('Location: ../penyewa/dashboard.php');
        exit;
    }
}

function require_penyewa() {
    require_login();
    if (!is_penyewa()) {
        header('Location: ../admin/dashboard.php');
        exit;
    }
}
?>
