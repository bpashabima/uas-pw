<?php
session_start();
require_once '../confing/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$login_input = trim($_POST['username'] ?? '');
$password    = $_POST['password'] ?? '';

if ($login_input === '' || $password === '') {
    $_SESSION['error'] = "Email/username dan password wajib diisi!";
    header("Location: ../login.php");
    exit;
}

// Cari user berdasarkan email ATAU username
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ss", $login_input, $login_input);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);

// Ambil hash password dari kolom password_hash (atau password jika kolom lama masih dipakai)
$stored_hash = $user['password_hash'] ?? ($user['password'] ?? '');

if ($user && (password_verify($password, $stored_hash) || $password === $stored_hash)) {
    // Cek jika akun dinonaktifkan admin
    if (isset($user['account_status']) && strtolower($user['account_status']) === 'nonaktif') {
        $_SESSION['error'] = "Akun Anda dinonaktifkan. Hubungi Administrator.";
        header("Location: ../login.php");
        exit;
    }

    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['full_name'] = $user['full_name'] ?? $user['username'];
    $_SESSION['role']      = $user['role'];

    if (strtolower($user['role']) === 'admin') {
        header("Location: ../admins/index.php");
        exit;
    } else {
        header("Location: ../sales/index.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Email atau password salah!";
    header("Location: ../login.php");
    exit;
}