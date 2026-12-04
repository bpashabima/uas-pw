<?php
$page_title = $page_title ?? 'Dashboard - Mini CRM';
$nama_user  = $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin';
$role_user  = ucfirst($_SESSION['role'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | Tiga Serangkai CRM</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="dashboard-body">
    <div class="app-wrapper">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <span class="company-badge">PT Tiga Serangkai Pustaka Mandiri</span>
                </div>
                <div class="topbar-right">
                    <div class="user-profile">
                        <div class="user-info">
                            <span class="user-name"><?= htmlspecialchars($nama_user) ?></span>
                            <span class="user-role"><?= htmlspecialchars($role_user) ?></span>
                        </div>
                        <div class="user-avatar">
                            <?= strtoupper(substr($nama_user, 0, 1)) ?>
                        </div>
                    </div>
                </div>
            </header>
            <main class="content-area">