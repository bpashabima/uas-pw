<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';

$role            = strtolower($_SESSION['role'] ?? 'sales');
$current_user_id = (int) ($_SESSION['user_id'] ?? 0);

// Ambil daftar user dengan role 'sales' untuk dropdown filter & assign PIC
$sales_list = [];
$q_sales = mysqli_query($conn, "SELECT user_id, full_name, username FROM users WHERE LOWER(role) = 'sales' AND account_status = 'aktif' ORDER BY full_name ASC");
if ($q_sales) {
    while ($s = mysqli_fetch_assoc($q_sales)) {
        $sales_list[] = $s;
    }
}

// Parameter Filter & Pencarian
$filter_sales  = $_GET['sales_id'] ?? '';
$filter_status = $_GET['status'] ?? '';
$keyword       = trim($_GET['q'] ?? '');
$show_form     = $_GET['form'] ?? '';
$edit_id       = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Jika mode edit, ambil data contact yang dipilih
$edit_data = null;
if ($show_form === 'edit' && $edit_id > 0) {
    $stmt_edit = mysqli_prepare($conn, "SELECT * FROM contacts WHERE contact_id = ?");
    mysqli_stmt_bind_param($stmt_edit, "i", $edit_id);
    mysqli_stmt_execute($stmt_edit);
    $res_edit = mysqli_stmt_get_result($stmt_edit);
    $edit_data = mysqli_fetch_assoc($res_edit);
}

// Bangun Query Utama Contacts + JOIN ke Users (Sales)
$where = [];
$params = [];
$types = "";

// Jika yang login adalah Sales, batasi hanya menampilkan contact miliknya sendiri
if ($role === 'sales') {
    $where[] = "c.assigned_sales_id = ?";
    $params[] = $current_user_id;
    $types .= "i";
} elseif ($filter_sales !== '') {
    if ($filter_sales === 'unassigned') {
        $where[] = "c.assigned_sales_id IS NULL";
    } else {
        $where[] = "c.assigned_sales_id = ?";
        $params[] = (int) $filter_sales;
        $types .= "i";
    }
}

if ($filter_status !== '' && in_array($filter_status, ['Prospect', 'Customer'])) {
    $where[] = "c.lifecycle_status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($keyword !== '') {
    $where[] = "(c.company_name LIKE ? OR c.contact_person LIKE ? OR c.contact_code LIKE ? OR c.city LIKE ?)";
    $like = "%" . $keyword . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "ssss";
}

$sql = "SELECT c.*, u.full_name AS sales_name, u.username AS sales_username 
        FROM contacts c 
        LEFT JOIN users u ON c.assigned_sales_id = u.user_id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY c.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$contacts_result = mysqli_stmt_get_result($stmt);

$page_title = "Data Contacts & PIC Sales";
include '../includes/header.php';
?>

<div class="page-header-flex">
    <div class="page-header" style="margin-bottom: 0;">
        <h1>Contacts &amp; Pemegang Sales</h1>
        <p>Daftar prospek dan pelanggan aktif beserta Sales PIC yang bertanggung jawab.</p>
    </div>

    <?php if ($show_form === ''): ?>
        <a href="contacts.php?form=tambah" class="btn-primary">+ Tambah Contact</a>
    <?php else: ?>
        <a href="contacts.php" class="btn-secondary">Tutup Form</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert-success">
        <?php
            if ($_GET['msg'] === 'saved') echo "Data contact baru berhasil ditambahkan.";
            elseif ($_GET['msg'] === 'updated') echo "Data contact & PIC Sales berhasil diperbarui.";
        ?>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH / EDIT CONTACT (Muncul saat tombol diklik) -->
<?php if ($show_form === 'tambah' || ($show_form === 'edit' && $edit_data)): ?>
    <section class="panel-card" style="margin-bottom: 24px;">
        <div class="panel-header">
            <h2><?= $edit_data ? 'Edit Contact & Alokasi Sales' : 'Tambah Contact Baru' ?></h2>
        </div>

        <form action="../actions/contact_save.php" method="POST" class="crm-form">
            <input type="hidden" name="contact_id" value="<?= $edit_data['contact_id'] ?? '' ?>">

            <div class="form-grid-3">
                <div class="form-group">
                    <label>Tipe Contact</label>
                    <select name="contact_type" required>
                        <option value="Company" <?= ($edit_data['contact_type'] ?? '') === 'Company' ? 'selected' : '' ?>>Company (Instansi/Perusahaan)</option>
                        <option value="Individual" <?= ($edit_data['contact_type'] ?? '') === 'Individual' ? 'selected' : '' ?>>Individual (Perorangan)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nama Perusahaan / Instansi / Sekolah</label>
                    <input type="text" name="company_name" placeholder="Contoh: SMA Negeri 1 Surakarta" value="<?= htmlspecialchars($edit_data['company_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Nama Kontak (PIC) *</label>
                    <input type="text" name="contact_person" placeholder="Nama lengkap PIC" required value="<?= htmlspecialchars($edit_data['contact_person'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Jabatan</label>
                    <input type="text" name="job_title" placeholder="Contoh: Kepala Perpustakaan" value="<?= htmlspecialchars($edit_data['job_title'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>No. Telepon / WhatsApp</label>
                    <input type="text" name="whatsapp" placeholder="0812xxxxxxxx" value="<?= htmlspecialchars($edit_data['whatsapp'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="email@instansi.com" value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Kota / Kabupaten</label>
                    <input type="text" name="city" placeholder="Contoh: Surakarta" value="<?= htmlspecialchars($edit_data['city'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Status Hubungan</label>
                    <select name="lifecycle_status" required>
                        <option value="Prospect" <?= ($edit_data['lifecycle_status'] ?? 'Prospect') === 'Prospect' ? 'selected' : '' ?>>Prospect (Calon Pelanggan)</option>
                        <option value="Customer" <?= ($edit_data['lifecycle_status'] ?? '') === 'Customer' ? 'selected' : '' ?>>Customer (Pelanggan Aktif)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sales yang Memegang (PIC) *</label>
                    <?php if ($role === 'admin'): ?>
                        <select name="assigned_sales_id" required>
                            <option value="">-- Pilih Sales --</option>
                            <?php foreach ($sales_list as $s): ?>
                                <option value="<?= $s['user_id'] ?>" <?= ((int)($edit_data['assigned_sales_id'] ?? 0) === (int)$s['user_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['full_name']) ?> (<?= htmlspecialchars($s['username']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="hidden" name="assigned_sales_id" value="<?= $current_user_id ?>">
                        <input type="text" value="<?= htmlspecialchars($_SESSION['full_name'] ?? 'Saya') ?>" disabled>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Alamat Lengkap / Catatan</label>
                <input type="text" name="address" placeholder="Alamat pengiriman atau catatan kebutuhan buku..." value="<?= htmlspecialchars($edit_data['address'] ?? '') ?>">
            </div>

            <div class="form-actions">
                <button type="submit" name="save_contact" class="btn-primary">Simpan Data Contact</button>
                <a href="contacts.php" class="btn-secondary">Batal</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<!-- FILTER BAR & TABEL CONTACTS -->
<section class="panel-card">
    <form method="GET" action="contacts.php" class="filter-bar">
        <input type="text" name="q" placeholder="Cari nama perusahaan, PIC, kode, kota..." value="<?= htmlspecialchars($keyword) ?>" class="filter-input">

        <?php if ($role === 'admin'): ?>
            <select name="sales_id" class="filter-select">
                <option value="">Semua Sales</option>
                <?php foreach ($sales_list as $s): ?>
                    <option value="<?= $s['user_id'] ?>" <?= ($filter_sales !== '' && (int)$filter_sales === (int)$s['user_id']) ? 'selected' : '' ?>>
                        Sales: <?= htmlspecialchars($s['full_name']) ?>
                    </option>
                <?php endforeach; ?>
                <option value="unassigned" <?= $filter_sales === 'unassigned' ? 'selected' : '' ?>>Belum Ada Sales</option>
            </select>
        <?php endif; ?>

        <select name="status" class="filter-select">
            <option value="">Semua Status</option>
            <option value="Prospect" <?= $filter_status === 'Prospect' ? 'selected' : '' ?>>Prospect</option>
            <option value="Customer" <?= $filter_status === 'Customer' ? 'selected' : '' ?>>Customer</option>
        </select>

        <button type="submit" class="btn-primary">Filter</button>
        <?php if ($keyword !== '' || $filter_sales !== '' || $filter_status !== ''): ?>
            <a href="contacts.php" class="btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Perusahaan / Instansi</th>
                    <th>Kontak PIC</th>
                    <th>Kota &amp; WhatsApp</th>
                    <th>Status</th>
                    <th>Sales Pemegang</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($contacts_result && mysqli_num_rows($contacts_result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($contacts_result)): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['contact_code'] ?: 'CNT-' . $row['contact_id']) ?></strong></td>
                            <td>
                                <div class="cell-main"><?= htmlspecialchars($row['company_name'] ?: '-') ?></div>
                                <div class="cell-sub"><?= htmlspecialchars($row['contact_type']) ?></div>
                            </td>
                            <td>
                                <div class="cell-main"><?= htmlspecialchars($row['contact_person']) ?></div>
                                <div class="cell-sub"><?= htmlspecialchars($row['job_title'] ?: '-') ?></div>
                            </td>
                            <td>
                                <div class="cell-main"><?= htmlspecialchars($row['city'] ?: '-') ?></div>
                                <div class="cell-sub"><?= htmlspecialchars($row['whatsapp'] ?: $row['phone'] ?: '-') ?></div>
                            </td>
                            <td>
                                <?php if ($row['lifecycle_status'] === 'Customer'): ?>
                                    <span class="badge badge-customer">Customer</span>
                                <?php else: ?>
                                    <span class="badge badge-prospect">Prospect</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['sales_name'])): ?>
                                    <div class="sales-chip">
                                        <span class="sales-dot"></span>
                                        <span><?= htmlspecialchars($row['sales_name']) ?></span>
                                    </div>
                                <?php else: ?>
                                    <span class="badge badge-unassigned">Belum Di-assign</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="contacts.php?form=edit&id=<?= $row['contact_id'] ?>" class="btn-table-edit">
                                    <?= $role === 'admin' ? 'Ubah / Ganti Sales' : 'Edit' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-table">Belum ada data contact yang sesuai filter.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include '../includes/footer.php'; ?>