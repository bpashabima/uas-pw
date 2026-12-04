<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = strtolower($_SESSION['role'] ?? 'sales');
$dashboard_url = ($role === 'admin') ? '../admins/index.php' : '../sales/index.php';
?>
<aside class="sidebar">
    <div class="sidebar-brand">
        <img src="../assets/logo-ts.png" alt="Logo TS" class="sidebar-logo">
        <div class="sidebar-title">
            <h2>Mini CRM</h2>
            <span><?php echo ucfirst($role); ?> Panel</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="<?php echo $dashboard_url; ?>" class="nav-item <?php echo ($current_page === 'index.php') ? 'active' : ''; ?>">
            <img src="../assets/icons/dashboard.png" alt="Dashboard" class="nav-icon-img">
            <span>Dashboard</span>
        </a>
        <a href="../sales/contacts.php" class="nav-item <?php echo ($current_page === 'contacts.php') ? 'active' : ''; ?>">
            <img src="../assets/icons/contacts.png" alt="Contacts" class="nav-icon-img">
            <span>Contacts</span>
        </a>
        <a href="../sales/leads.php" class="nav-item <?php echo ($current_page === 'leads.php') ? 'active' : ''; ?>">
            <img src="../assets/icons/leads.png" alt="Leads" class="nav-icon-img">
            <span>Leads</span>
        </a>
        <a href="../sales/followups.php" class="nav-item <?php echo ($current_page === 'followups.php') ? 'active' : ''; ?>">
            <img src="../assets/icons/followup.png" alt="Follow-up" class="nav-icon-img">
            <span>Follow-up</span>
        </a>

        <?php if ($role === 'admin'): ?>
            <a href="../admins/reports.php" class="nav-item <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
                <img src="../assets/icons/reports.png" alt="Laporan" class="nav-icon-img">
                <span>Laporan</span>
            </a>
            <a href="../admins/users.php" class="nav-item <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                <img src="../assets/icons/users.png" alt="Pengguna" class="nav-icon-img">
                <span>Pengguna</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="../actions/auth_logout.php" class="nav-item logout-link">
            <img src="../assets/icons/logout.png" alt="Keluar" class="nav-icon-img">
            <span>Keluar</span>
        </a>
    </div>
</aside>