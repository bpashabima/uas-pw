<?php
session_start();
require_once '../confing/database.php';

// 1. Proses Registrasi Mandiri dari Halaman register.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $full_name        = trim($_POST['nama'] ?? '');
    $input_akun       = trim($_POST['username'] ?? '');
    $role             = strtolower(trim($_POST['role'] ?? 'sales'));
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Password dan Konfirmasi Password tidak sama!";
        header("Location: ../register.php");
        exit;
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    if (filter_var($input_akun, FILTER_VALIDATE_EMAIL)) {
        $email    = $input_akun;
        $username = explode('@', $input_akun)[0];
    } else {
        $username = $input_akun;
        $email    = null;
    }

    try {
        $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, username, email, password_hash, role) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $full_name, $username, $email, $password_hash, $role);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = "Registrasi berhasil! Silakan masuk.";
            header("Location: ../login.php");
            exit;
        } else {
            $_SESSION['error'] = "Username atau email sudah terdaftar!";
            header("Location: ../register.php");
            exit;
        }
    } catch (mysqli_sql_exception $e) {
        $_SESSION['error'] = "Username atau email sudah terdaftar!";
        header("Location: ../register.php");
        exit;
    }
}

// Proteksi khusus Admin untuk aksi dari halaman admins/users.php
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 2. Proses Tambah / Edit Pengguna oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_save_user'])) {
    $user_id        = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
    $full_name      = trim($_POST['full_name'] ?? '');
    $username       = trim($_POST['username'] ?? '');
    $email          = trim($_POST['email'] ?? '') ?: null;
    $phone          = trim($_POST['phone'] ?? '') ?: null;
    $role           = strtolower($_POST['role'] ?? 'sales');
    $account_status = $_POST['account_status'] ?? 'aktif';
    $password       = $_POST['password'] ?? '';

    try {
        if ($user_id > 0) {
            if ($password !== '') {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "
                    UPDATE users 
                    SET full_name = ?, username = ?, email = ?, phone = ?, role = ?, account_status = ?, password_hash = ?
                    WHERE user_id = ?
                ");
                mysqli_stmt_bind_param($stmt, "sssssssi", $full_name, $username, $email, $phone, $role, $account_status, $password_hash, $user_id);
            } else {
                $stmt = mysqli_prepare($conn, "
                    UPDATE users 
                    SET full_name = ?, username = ?, email = ?, phone = ?, role = ?, account_status = ?
                    WHERE user_id = ?
                ");
                mysqli_stmt_bind_param($stmt, "ssssssi", $full_name, $username, $email, $phone, $role, $account_status, $user_id);
            }
            mysqli_stmt_execute($stmt);
            header("Location: ../admins/users.php?msg=updated");
            exit;
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "
                INSERT INTO users (full_name, username, email, phone, password_hash, role, account_status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            mysqli_stmt_bind_param($stmt, "sssssss", $full_name, $username, $email, $phone, $password_hash, $role, $account_status);
            mysqli_stmt_execute($stmt);
            header("Location: ../admins/users.php?msg=saved");
            exit;
        }
    } catch (mysqli_sql_exception $e) {
        header("Location: ../admins/users.php?err=duplicate");
        exit;
    }
}

// 3. Proses Toggle Aktif / Nonaktif Akun oleh Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_status'])) {
    $user_id    = (int) ($_POST['user_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? 'aktif';

    if ($user_id === (int) $_SESSION['user_id']) {
        header("Location: ../admins/users.php?err=self_deactivate");
        exit;
    }

    if ($user_id > 0 && in_array($new_status, ['aktif', 'nonaktif'])) {
        $stmt = mysqli_prepare($conn, "UPDATE users SET account_status = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $user_id);
        mysqli_stmt_execute($stmt);
    }

    header("Location: ../admins/users.php?msg=status_changed");
    exit;
}
?>