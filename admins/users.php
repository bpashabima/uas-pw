<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';

wajib_role('admin');

$current_admin_id = (int) ($_SESSION['user_id'] ?? 0);

// Parameter Filter & Mode Form
$filter_role   = $_GET['role'] ?? '';
$filter_status = $_GET['status'] ?? '';
$keyword       = trim($_GET['q'] ?? '');
$show_form     = $_GET['form'] ?? '';
$edit_id       = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$edit_data = null;
if ($show_form === 'edit' && $edit_id > 0) {
    $stmt_edit = mysqli_prepare($conn, "SELECT user_id, full_name, username, email, role, phone, account_status FROM users WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt_edit, "i", $edit_id);
    mysqli_stmt_execute($stmt_edit);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
}

// Ringkasan Jumlah Pengguna
$q_stat = mysqli_query($conn, "
    SELECT 
        COUNT(*) AS total_user,
        SUM(CASE WHEN LOWER(role) = 'sales' THEN 1 ELSE 0 END) AS total_sales,
        SUM(CASE WHEN LOWER(role) = 'admin' THEN 1 ELSE 0 END) AS total_admin,
        SUM(CASE WHEN account_status = 'aktif' THEN 1 ELSE 0 END) AS total_aktif
    FROM users
");
$stat = ($q_stat) ? mysqli_fetch_assoc($q_stat) : [];

// Query Daftar Pengguna + Jumlah Contact & Lead yang dipegang
$where  = [];
$params = [];
$types  = "";

if ($filter_role !== '' && in_array($filter_role, ['admin', 'sales'])) {
    $where[]  = "LOWER(u.role) = ?";
    $params[] = $filter_role;
    $types   .= "s";
}

if ($filter_status !== '' && in_array($filter_status, ['aktif', 'nonaktif'])) {
    $where[]  = "u.account_status = ?";
    $params[] = $filter_status;
    $types   .= "s";
}

if ($keyword !== '') {
    $where[]  = "(u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like     = "%" . $keyword . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= "ssss";
}

// Hitung 4 KPI Pengguna
$q_kpi_user = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_user,
        SUM(CASE WHEN LOWER(role) = 'sales' THEN 1 ELSE 0 END) AS total_sales,
        SUM(CASE WHEN LOWER(role) = 'admin' THEN 1 ELSE 0 END) AS total_admin
    FROM users
");
$kpi_user = ($q_kpi_user) ? mysqli_fetch_assoc($q_kpi_user) : [];

$total_user  = (int) ($kpi_user['total_user'] ?? 0);
$total_sales = (int) ($kpi_user['total_sales'] ?? 0);
$total_admin = (int) ($kpi_user['total_admin'] ?? 0);

// Cek otomatis kolom status aktif di tabel users
$cek_kolom = mysqli_query($conn, "SHOW COLUMNS FROM users");
$kolom_users = [];
if ($cek_kolom) {
    while ($col = mysqli_fetch_assoc($cek_kolom)) {
        $kolom_users[] = $col['Field'];
    }
}

if (in_array('is_active', $kolom_users)) {
    $q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE is_active = 1");
    $total_aktif = ($q_aktif) ? (int) mysqli_fetch_assoc($q_aktif)['total'] : $total_user;
} elseif (in_array('status', $kolom_users)) {
    $q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE LOWER(status) IN ('active', 'aktif', '1')");
    $total_aktif = ($q_aktif) ? (int) mysqli_fetch_assoc($q_aktif)['total'] : $total_user;
} else {
    $total_aktif = $total_user;
}

$sql = "SELECT u.*,
               (SELECT COUNT(*) FROM contacts c WHERE c.assigned_sales_id = u.user_id) AS jumlah_contact,
               (SELECT COUNT(*) FROM leads l WHERE l.assigned_sales_id = u.user_id) AS jumlah_lead
        FROM users u";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY u.role ASC, u.full_name ASC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$users_result = mysqli_stmt_get_result($stmt);

$page_title = "Manajemen Pengguna";
include '../includes/header.php';
?>

<div class="page-header-flex">
    <div class="page-header" style="margin-bottom: 0;">
        <h1>Manajemen Pengguna</h1>
        <p>Kelola akun Admin dan tim Sales, hak akses role, serta status aktif pengguna.</p>
    </div>

    <?php if ($show_form === ''): ?>
        <a href="users.php?form=tambah" class="btn-primary">+ Tambah Pengguna</a>
    <?php else: ?>
        <a href="users.php" class="btn-secondary">Tutup Form</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert-success">
        <?php
            if ($_GET['msg'] === 'saved') echo "Akun pengguna baru berhasil ditambahkan.";
            elseif ($_GET['msg'] === 'updated') echo "Data pengguna berhasil diperbarui.";
            elseif ($_GET['msg'] === 'status_changed') echo "Status akun pengguna berhasil diubah.";
        ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['err'])): ?>
    <div class="alert-error">
        <?php
            if ($_GET['err'] === 'duplicate') echo "Gagal menyimpan: Username atau email sudah digunakan akun lain.";
            elseif ($_GET['err'] === 'self_deactivate') echo "Anda tidak dapat menonaktifkan akun Admin yang sedang Anda gunakan login.";
        ?>
    </div>
<?php endif; ?>

<!-- 4 Kartu Ringkasan Pengguna -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon icon-blue">
            <img src="../assets/icons/contacts.png" alt="Total Pengguna" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Total Pengguna</span>
            <strong class="kpi-value"><?= number_format($total_user) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-green">
            <img src="../assets/icons/sales.jpg" alt="Tim Sales" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Tim Sales</span>
            <strong class="kpi-value"><?= number_format($total_sales) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-pink">
            <img src="../assets/icons/admin.jpg" alt="Administrator" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Administrator</span>
            <strong class="kpi-value"><?= number_format($total_admin) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-green">
            <img src="../assets/icons/won.jpg" alt="Akun Aktif" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Akun Aktif</span>
            <strong class="kpi-value"><?= number_format($total_aktif) ?></strong>
        </div>
    </div>
</div>

<!-- FORM TAMBAH / EDIT PENGGUNA -->
<?php if ($show_form === 'tambah' || ($show_form === 'edit' && $edit_data)): ?>
    <section class="panel-card" style="margin-bottom: 24px;">
        <div class="panel-header">
            <h2><?php echo $edit_data ? 'Edit Data Pengguna' : 'Tambah Akun Pengguna Baru'; ?></h2>
        </div>

        <form action="../actions/user_save.php" method="POST" class="crm-form">
            <input type="hidden" name="user_id" value="<?php echo $edit_data['user_id'] ?? ''; ?>">

            <div class="form-grid-3">
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="full_name" placeholder="Nama lengkap pengguna" required value="<?php echo htmlspecialchars($edit_data['full_name'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" placeholder="Username untuk login" required value="<?php echo htmlspecialchars($edit_data['username'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="email@tigaserangkai.co.id" value="<?php echo htmlspecialchars($edit_data['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>No. Telepon / WhatsApp</label>
                    <input type="text" name="phone" placeholder="0812xxxxxxxx" value="<?php echo htmlspecialchars($edit_data['phone'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Role / Hak Akses *</label>
                    <select name="role" required>
                        <option value="sales" <?php echo strtolower($edit_data['role'] ?? 'sales') === 'sales' ? 'selected' : ''; ?>>Sales</option>
                        <option value="admin" <?php echo strtolower($edit_data['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status Akun *</label>
                    <select name="account_status" required>
                        <option value="aktif" <?php echo ($edit_data['account_status'] ?? 'aktif') === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                        <option value="nonaktif" <?php echo ($edit_data['account_status'] ?? '') === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label><?php echo $edit_data ? 'Password Baru (Kosongkan jika tidak ingin mengganti password)' : 'Password *'; ?></label>
                <input type="password" name="password" placeholder="<?php echo $edit_data ? 'Isi hanya jika ingin reset password...' : 'Masukkan password awal'; ?>" <?php echo $edit_data ? '' : 'required'; ?>>
            </div>

            <div class="form-actions">
                <button type="submit" name="admin_save_user" class="btn-primary">Simpan Pengguna</button>
                <a href="users.php" class="btn-secondary">Batal</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<!-- FILTER & TABEL DAFTAR PENGGUNA -->
<section class="panel-card">
    <form method="GET" action="users.php" class="filter-bar">
        <input type="text" name="q" placeholder="Cari nama, username, email, no. HP..." value="<?php echo htmlspecialchars($keyword); ?>" class="filter-input">

        <select name="role" class="filter-select">
            <option value="">Semua Role</option>
            <option value="sales" <?php echo $filter_role === 'sales' ? 'selected' : ''; ?>>Sales</option>
            <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
        </select>

        <select name="status" class="filter-select">
            <option value="">Semua Status</option>
            <option value="aktif" <?php echo $filter_status === 'aktif' ? 'selected' : ''; ?>>Aktif</option>
            <option value="nonaktif" <?php echo $filter_status === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
        </select>

        <button type="submit" class="btn-primary">Filter</button>
        <?php if ($keyword !== '' || $filter_role !== '' || $filter_status !== ''): ?>
            <a href="users.php" class="btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Nama &amp; Username</th>
                    <th>Kontak</th>
                    <th>Role</th>
                    <th>Beban Kerja</th>
                    <th>Status Akun</th>
                    <th>Login Terakhir</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users_result && mysqli_num_rows($users_result) > 0): ?>
                    <?php while ($u = mysqli_fetch_assoc($users_result)): ?>
                        <?php
                            $is_admin = strtolower($u['role']) === 'admin';
                            $is_aktif = $u['account_status'] === 'aktif';
                        ?>
                        <tr>
                            <td>
                                <div class="cell-main">
                                    <?php echo htmlspecialchars($u['full_name']); ?>
                                    <?php if ((int)$u['user_id'] === $current_admin_id): ?>
                                        <span class="cell-sub">(Anda)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="cell-sub">@<?php echo htmlspecialchars($u['username']); ?></div>
                            </td>
                            <td>
                                <div class="cell-main" style="font-weight: 500;"><?php echo htmlspecialchars($u['email'] ?: '-'); ?></div>
                                <div class="cell-sub"><?php echo htmlspecialchars($u['phone'] ?: '-'); ?></div>
                            </td>
                            <td>
                                <?php if ($is_admin): ?>
                                    <span class="badge role-admin">Admin</span>
                                <?php else: ?>
                                    <span class="badge role-sales">Sales</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$is_admin): ?>
                                    <div class="cell-main" style="font-weight: 500;"><?php echo (int)$u['jumlah_contact']; ?> Contact</div>
                                    <div class="cell-sub"><?php echo (int)$u['jumlah_lead']; ?> Lead</div>
                                <?php else: ?>
                                    <span class="cell-sub">Akses Penuh</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_aktif): ?>
                                    <span class="badge badge-customer">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-unassigned">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cell-sub">
                                    <?php echo !empty($u['last_login']) ? date('d M Y, H:i', strtotime($u['last_login'])) : 'Belum pernah'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="users.php?form=edit&id=<?php echo $u['user_id']; ?>" class="btn-table-edit">Edit</a>

                                    <?php if ((int)$u['user_id'] !== $current_admin_id): ?>
                                        <form action="../actions/user_save.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="user_id" value="<?php echo $u['user_id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $is_aktif ? 'nonaktif' : 'aktif'; ?>">
                                            <button type="submit" name="toggle_status" class="btn-table-edit">
                                                <?php echo $is_aktif ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-table">Tidak ada pengguna yang sesuai filter.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include '../includes/footer.php'; ?>