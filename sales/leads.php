<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';

$role            = strtolower($_SESSION['role'] ?? 'sales');
$current_user_id = (int) ($_SESSION['user_id'] ?? 0);

// 1. Ambil daftar Contacts untuk dropdown (Admin lihat semua, Sales lihat miliknya)
$contacts_list = [];
if ($role === 'admin') {
    $q_contacts = mysqli_query($conn, "SELECT contact_id, contact_code, company_name, contact_person, assigned_sales_id FROM contacts ORDER BY company_name ASC, contact_person ASC");
} else {
    $q_contacts = mysqli_query($conn, "SELECT contact_id, contact_code, company_name, contact_person, assigned_sales_id FROM contacts WHERE assigned_sales_id = $current_user_id ORDER BY company_name ASC, contact_person ASC");
}
if ($q_contacts) {
    while ($c = mysqli_fetch_assoc($q_contacts)) {
        $contacts_list[] = $c;
    }
}

// 2. Ambil daftar Sales untuk Admin
$sales_list = [];
if ($role === 'admin') {
    $q_sales = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE LOWER(role) = 'sales' AND account_status = 'aktif' ORDER BY full_name ASC");
    if ($q_sales) {
        while ($s = mysqli_fetch_assoc($q_sales)) {
            $sales_list[] = $s;
        }
    }
}

// 3. Parameter Filter & Mode Form
$filter_status   = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';
$filter_sales    = $_GET['sales_id'] ?? '';
$keyword         = trim($_GET['q'] ?? '');
$show_form       = $_GET['form'] ?? '';
$edit_id         = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$edit_data = null;
if ($show_form === 'edit' && $edit_id > 0) {
    $stmt_edit = mysqli_prepare($conn, "SELECT * FROM leads WHERE lead_id = ?");
    mysqli_stmt_bind_param($stmt_edit, "i", $edit_id);
    mysqli_stmt_execute($stmt_edit);
    $edit_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_edit));
}

// 4. Query Utama Leads + JOIN Contacts & Users
$where  = [];
$params = [];
$types  = "";

if ($role === 'sales') {
    $where[]  = "l.assigned_sales_id = ?";
    $params[] = $current_user_id;
    $types   .= "i";
} elseif ($filter_sales !== '') {
    $where[]  = "l.assigned_sales_id = ?";
    $params[] = (int) $filter_sales;
    $types   .= "i";
}

if ($filter_status !== '' && in_array($filter_status, ['New', 'Contacted', 'Qualified', 'Won', 'Lost'])) {
    $where[]  = "l.pipeline_status = ?";
    $params[] = $filter_status;
    $types   .= "s";
}

if ($filter_priority !== '' && in_array($filter_priority, ['Low', 'Medium', 'High'])) {
    $where[]  = "l.priority = ?";
    $params[] = $filter_priority;
    $types   .= "s";
}

if ($keyword !== '') {
    $where[]  = "(l.lead_title LIKE ? OR l.lead_code LIKE ? OR c.company_name LIKE ? OR c.contact_person LIKE ?)";
    $like     = "%" . $keyword . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= "ssss";
}

$sql = "SELECT l.*, c.company_name, c.contact_person, c.lifecycle_status, u.full_name AS sales_name
        FROM leads l
        JOIN contacts c ON l.contact_id = c.contact_id
        LEFT JOIN users u ON l.assigned_sales_id = u.user_id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY l.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$leads_result = mysqli_stmt_get_result($stmt);

$page_title = "Data Leads & Peluang Penjualan";
include '../includes/header.php';
?>

<div class="page-header-flex">
    <div class="page-header" style="margin-bottom: 0;">
        <h1>Leads &amp; Peluang Penjualan</h1>
        <p>Kelola prospek pengadaan buku, estimasi nilai transaksi, dan tahapan sales pipeline.</p>
    </div>

    <?php if ($show_form === ''): ?>
        <a href="leads.php?form=tambah" class="btn-primary">+ Tambah Lead Baru</a>
    <?php else: ?>
        <a href="leads.php" class="btn-secondary">Tutup Form</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert-success">
        <?php
            if ($_GET['msg'] === 'saved') echo "Peluang penjualan (Lead) baru berhasil ditambahkan.";
            elseif ($_GET['msg'] === 'updated') echo "Data Lead berhasil diperbarui.";
            elseif ($_GET['msg'] === 'status_updated') echo "Status pipeline berhasil diperbarui.";
        ?>
    </div>
<?php endif; ?>

<!-- FORM TAMBAH / EDIT LEAD -->
<?php if ($show_form === 'tambah' || ($show_form === 'edit' && $edit_data)): ?>
    <section class="panel-card" style="margin-bottom: 24px;">
        <div class="panel-header">
            <h2><?php echo $edit_data ? 'Edit Peluang Penjualan (Lead)' : 'Input Lead Baru'; ?></h2>
        </div>

        <form action="../actions/lead_save.php" method="POST" class="crm-form">
            <input type="hidden" name="lead_id" value="<?php echo $edit_data['lead_id'] ?? ''; ?>">

            <div class="form-grid-3">
                <div class="form-group">
                    <label>Pilih Contact (Pelanggan / Instansi) *</label>
                    <select name="contact_id" required>
                        <option value="">-- Pilih Contact --</option>
                        <?php foreach ($contacts_list as $c): ?>
                            <?php
                                $label_contact = !empty($c['company_name'])
                                    ? $c['company_name'] . ' (' . $c['contact_person'] . ')'
                                    : $c['contact_person'];
                            ?>
                            <option value="<?php echo $c['contact_id']; ?>" <?php echo ((int)($edit_data['contact_id'] ?? 0) === (int)$c['contact_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label_contact); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Judul Peluang / Kebutuhan *</label>
                    <input type="text" name="lead_title" placeholder="Contoh: Pengadaan Buku Paket Kurikulum Merdeka" required value="<?php echo htmlspecialchars($edit_data['lead_title'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Produk / Layanan Buku</label>
                    <input type="text" name="product_or_service" placeholder="Contoh: Buku Teks SD/SMP, Cetak LKS" value="<?php echo htmlspecialchars($edit_data['product_or_service'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Estimasi Nilai Proyek (Rp)</label>
                    <input type="number" name="estimated_value" min="0" step="1000" placeholder="Contoh: 25000000" value="<?php echo htmlspecialchars($edit_data['estimated_value'] ?? '0'); ?>">
                </div>

                <div class="form-group">
                    <label>Prioritas</label>
                    <select name="priority">
                        <option value="Low" <?php echo ($edit_data['priority'] ?? '') === 'Low' ? 'selected' : ''; ?>>Low</option>
                        <option value="Medium" <?php echo ($edit_data['priority'] ?? 'Medium') === 'Medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="High" <?php echo ($edit_data['priority'] ?? '') === 'High' ? 'selected' : ''; ?>>High</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tahapan Pipeline *</label>
                    <select name="pipeline_status" required>
                        <?php foreach (['New', 'Contacted', 'Qualified', 'Won', 'Lost'] as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo ($edit_data['pipeline_status'] ?? 'New') === $st ? 'selected' : ''; ?>>
                                <?php echo $st; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Sumber Prospek (Lead Source)</label>
                    <input type="text" name="lead_source" placeholder="Contoh: Kunjungan Sekolah, WhatsApp, Pameran" value="<?php echo htmlspecialchars($edit_data['lead_source'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Target Tanggal Closing</label>
                    <input type="date" name="expected_close_date" value="<?php echo htmlspecialchars($edit_data['expected_close_date'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Sales Penanggung Jawab *</label>
                    <?php if ($role === 'admin'): ?>
                        <select name="assigned_sales_id" required>
                            <option value="">-- Pilih Sales --</option>
                            <?php foreach ($sales_list as $s): ?>
                                <option value="<?php echo $s['user_id']; ?>" <?php echo ((int)($edit_data['assigned_sales_id'] ?? 0) === (int)$s['user_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="hidden" name="assigned_sales_id" value="<?php echo $current_user_id; ?>">
                        <input type="text" value="<?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Saya'); ?>" disabled>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Detail Spesifikasi / Kebutuhan Pelanggan</label>
                    <input type="text" name="requirement" placeholder="Jumlah eksemplar, jenjang kelas, spesifikasi cetak..." value="<?php echo htmlspecialchars($edit_data['requirement'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label>Alasan Jika Status Lost (Opsional)</label>
                    <input type="text" name="lost_reason" placeholder="Diisi jika status pipeline Lost..." value="<?php echo htmlspecialchars($edit_data['lost_reason'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="save_lead" class="btn-primary">Simpan Lead</button>
                <a href="leads.php" class="btn-secondary">Batal</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<!-- FILTER & TABEL LEADS -->
<section class="panel-card">
    <form method="GET" action="leads.php" class="filter-bar">
        <input type="text" name="q" placeholder="Cari judul lead, kode, perusahaan..." value="<?php echo htmlspecialchars($keyword); ?>" class="filter-input">

        <select name="status" class="filter-select">
            <option value="">Semua Tahapan</option>
            <?php foreach (['New', 'Contacted', 'Qualified', 'Won', 'Lost'] as $st): ?>
                <option value="<?php echo $st; ?>" <?php echo $filter_status === $st ? 'selected' : ''; ?>>
                    <?php echo $st; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="priority" class="filter-select">
            <option value="">Semua Prioritas</option>
            <option value="High" <?php echo $filter_priority === 'High' ? 'selected' : ''; ?>>High</option>
            <option value="Medium" <?php echo $filter_priority === 'Medium' ? 'selected' : ''; ?>>Medium</option>
            <option value="Low" <?php echo $filter_priority === 'Low' ? 'selected' : ''; ?>>Low</option>
        </select>

        <?php if ($role === 'admin'): ?>
            <select name="sales_id" class="filter-select">
                <option value="">Semua Sales</option>
                <?php foreach ($sales_list as $s): ?>
                    <option value="<?php echo $s['user_id']; ?>" <?php echo ($filter_sales !== '' && (int)$filter_sales === (int)$s['user_id']) ? 'selected' : ''; ?>>
                        Sales: <?php echo htmlspecialchars($s['full_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>

        <button type="submit" class="btn-primary">Filter</button>
        <?php if ($keyword !== '' || $filter_status !== '' || $filter_priority !== '' || $filter_sales !== ''): ?>
            <a href="leads.php" class="btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Kode &amp; Judul Lead</th>
                    <th>Contact / Instansi</th>
                    <th>Estimasi Nilai</th>
                    <th>Prioritas</th>
                    <th>Pipeline Status</th>
                    <th>Sales PIC</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($leads_result && mysqli_num_rows($leads_result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($leads_result)): ?>
                        <?php
                            $prio_class = 'prio-' . strtolower($row['priority']);
                            $pipe_class = 'pipe-' . strtolower($row['pipeline_status']);
                        ?>
                        <tr>
                            <td>
                                <div class="cell-sub"><?php echo htmlspecialchars($row['lead_code'] ?: 'LD-' . $row['lead_id']); ?></div>
                                <div class="cell-main"><?php echo htmlspecialchars($row['lead_title']); ?></div>
                                <?php if (!empty($row['product_or_service'])): ?>
                                    <div class="cell-sub">Produk: <?php echo htmlspecialchars($row['product_or_service']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="cell-main"><?php echo htmlspecialchars($row['company_name'] ?: $row['contact_person']); ?></div>
                                <div class="cell-sub">
                                    PIC: <?php echo htmlspecialchars($row['contact_person']); ?> &bull;
                                    <strong><?php echo htmlspecialchars($row['lifecycle_status']); ?></strong>
                                </div>
                            </td>
                            <td>
                                <strong>Rp <?php echo number_format((float)$row['estimated_value'], 0, ',', '.'); ?></strong>
                                <?php if (!empty($row['expected_close_date'])): ?>
                                    <div class="cell-sub">Target: <?php echo date('d M Y', strtotime($row['expected_close_date'])); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $prio_class; ?>"><?php echo htmlspecialchars($row['priority']); ?></span>
                            </td>
                            <td>
                                <!-- Form cepat ubah status pipeline langsung di tabel -->
                                <form action="../actions/lead_update_status.php" method="POST" class="inline-status-form">
                                    <input type="hidden" name="lead_id" value="<?php echo $row['lead_id']; ?>">
                                    <input type="hidden" name="contact_id" value="<?php echo $row['contact_id']; ?>">
                                    <select name="pipeline_status" class="status-select <?php echo $pipe_class; ?>">
                                        <?php foreach (['New', 'Contacted', 'Qualified', 'Won', 'Lost'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo $row['pipeline_status'] === $st ? 'selected' : ''; ?>>
                                                <?php echo $st; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn-mini-save" title="Simpan Status">&#10003;</button>
                                </form>
                            </td>
                            <td>
                                <div class="sales-chip">
                                    <span class="sales-dot"></span>
                                    <span><?php echo htmlspecialchars($row['sales_name'] ?: '-'); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="lead_details.php?id=<?php echo $row['lead_id']; ?>" class="btn-table-edit">Detail</a>
                                    <a href="leads.php?form=edit&id=<?php echo $row['lead_id']; ?>" class="btn-table-edit">Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-table">Belum ada data lead. Pastikan sudah membuat Contact terlebih dahulu, lalu klik "+ Tambah Lead Baru".</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include '../includes/footer.php'; ?>