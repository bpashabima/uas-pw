<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = strtolower($_SESSION['role'] ?? 'sales');
$dashboard_url = ($role === 'admin') ? '../admins/index.php' : '../sales/index.php';
?>
<aside class="sidebar collapsed" id="appSidebar">
    <div class="sidebar-brand" id="sidebarToggle" data-tooltip="Buka / Tutup Menu">
        <img src="../assets/logo-ts.png" alt="Logo Tiga Serangkai" class="sidebar-logo">
        <span class="sidebar-toggle-badge" id="toggleIcon">›</span>
    </div>

    <nav class="sidebar-nav">
        <a href="<?php echo $dashboard_url; ?>" data-tooltip="Dashboard" class="nav-item <?php echo ($current_page === 'index.php') ? 'active' : ''; ?>">
            <span class="nav-icon-wrap">
                <img src="../assets/icons/dashboard.png" alt="Dashboard" class="nav-icon-img">
            </span>
            <span class="nav-text">Dashboard</span>
        </a>
        <a href="../sales/contacts.php" data-tooltip="Contacts" class="nav-item <?php echo ($current_page === 'contacts.php') ? 'active' : ''; ?>">
            <span class="nav-icon-wrap">
                <img src="../assets/icons/contacts.png" alt="Contacts" class="nav-icon-img">
            </span>
            <span class="nav-text">Contacts</span>
        </a>
        <a href="../sales/leads.php" data-tooltip="Leads" class="nav-item <?php echo ($current_page === 'leads.php') ? 'active' : ''; ?>">
            <span class="nav-icon-wrap">
                <img src="../assets/icons/leads.png" alt="Leads" class="nav-icon-img">
            </span>
            <span class="nav-text">Leads</span>
        </a>
        <a href="../sales/followups.php" data-tooltip="Follow-up" class="nav-item <?php echo ($current_page === 'followups.php') ? 'active' : ''; ?>">
            <span class="nav-icon-wrap">
                <img src="../assets/icons/followup.png" alt="Follow-up" class="nav-icon-img">
            </span>
            <span class="nav-text">Follow-up</span>
        </a>

        <?php if ($role === 'admin'): ?>
            <a href="../admins/reports.php" data-tooltip="Laporan" class="nav-item <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
                <span class="nav-icon-wrap">
                    <img src="../assets/icons/reports.png" alt="Laporan" class="nav-icon-img">
                </span>
                <span class="nav-text">Laporan</span>
            </a>
            <a href="../admins/users.php" data-tooltip="Pengguna" class="nav-item <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                <span class="nav-icon-wrap">
                    <img src="../assets/icons/users.png" alt="Pengguna" class="nav-icon-img">
                </span>
                <span class="nav-text">Pengguna</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <button type="button" id="themeToggle" data-tooltip="Ganti Tema" class="nav-item theme-toggle-btn">
            <span class="nav-icon-wrap">
                <svg id="iconMoon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <svg id="iconSun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
            </span>
            <span class="nav-text" id="themeLabel">Mode Gelap</span>
        </button>

        <a href="../actions/auth_logout.php" data-tooltip="Keluar" class="nav-item logout-link">
            <span class="nav-icon-wrap">
                <img src="../assets/icons/logout.png" alt="Keluar" class="nav-icon-img">
            </span>
            <span class="nav-text">Keluar</span>
        </a>
    </div>
</aside>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("appSidebar");
    const toggleBtn = document.getElementById("sidebarToggle");
    const toggleIcon = document.getElementById("toggleIcon");

    if (localStorage.getItem("sidebar_expanded") === "true") {
        sidebar.classList.remove("collapsed");
        toggleIcon.textContent = "‹";
    }

    toggleBtn.addEventListener("click", function () {
        sidebar.classList.toggle("collapsed");
        const expandedNow = !sidebar.classList.contains("collapsed");
        toggleIcon.textContent = expandedNow ? "‹" : "›";
        localStorage.setItem("sidebar_expanded", expandedNow);
    });

    const themeToggle = document.getElementById("themeToggle");
    const iconMoon = document.getElementById("iconMoon");
    const iconSun = document.getElementById("iconSun");
    const themeLabel = document.getElementById("themeLabel");

    function applyTheme(isDark) {
        document.body.classList.toggle("dark-mode", isDark);
        iconMoon.style.display = isDark ? "none" : "block";
        iconSun.style.display = isDark ? "block" : "none";
        themeLabel.textContent = isDark ? "Mode Terang" : "Mode Gelap";
    }

    applyTheme(localStorage.getItem("crm_dark_mode") === "true");

    themeToggle.addEventListener("click", function () {
        const nextDark = !document.body.classList.contains("dark-mode");
        localStorage.setItem("crm_dark_mode", nextDark);
        applyTheme(nextDark);
    });
});
</script>