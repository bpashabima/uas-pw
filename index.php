<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (strtolower($_SESSION['role'] ?? '') === 'admin') {
    header("Location: admins/index.php");
} else {
    header("Location: sales/index.php");
}
exit;
?>