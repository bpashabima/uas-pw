<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';

$role            = strtolower($_SESSION['role'] ?? 'sales');
$current_user_id = (int) ($_SESSION['user_id'] ?? 0);

// 1. Ambil daftar Leads untuk dropdown input follow-up (Admin semua, Sales miliknya)
$leads_list = [];
if ($role === 'admin') {
    $q_leads = mysqli_query($conn, "
        SELECT l.lead_id, l.lead_code, l.lead_title, l.pipeline_status, c.company_name, c.contact_person 
        FROM leads l 
        JOIN contacts c ON l.contact_id = c.contact_id 
        ORDER BY l.created_at DESC
    ");
} else {
    $q_leads = mysqli_query($conn, "
        SELECT l.lead_id, l.lead_code, l.lead_title, l.pipeline_status, c.company_name, c.contact_person 
        FROM leads l 
        JOIN contacts c ON l.contact_id = c.contact_id 
        WHERE l.assigned_sales_id = $current_user_id 
        ORDER BY l.created_at DESC
    ");
}
if ($q_leads) {
    while ($l = mysqli_fetch_assoc($q_leads)) {
        $leads_list[] = $l;
    }
}

// 2. Ambil daftar Sales untuk filter Admin
$sales_list = [];
if ($role === 'admin') {
    $q_sales = mysqli_query($conn, "SELECT user_id, full_name FROM users WHERE LOWER(role) = 'sales' AND account_status = 'aktif' ORDER BY full_name ASC");
    if ($q_sales) {
        while ($s = mysqli_fetch_assoc($q_sales)) {
            $sales_list[] = $s;
        }
    }
}

// 3. Parameter Filter & Form
$filter_channel = $_GET['channel'] ?? '';
$filter_sales   = $_GET['sales_id'] ?? '';
$keyword        = trim($_GET['q'] ?? '');
$show_form      = $_GET['form'] ?? '';
$preselect_lead = isset($_GET['lead_id']) ? (int) $_GET['lead_id'] : 0;

// 4. Query Utama Riwayat Follow-up
$where  = [];
$params = [];
$types  = "";

if ($role === 'sales') {
    $where[]  = "(l.assigned_sales_id = ? OR f.created_by = ?)";
    $params[] = $current_user_id;
    $params[] = $current_user_id;
    $types   .= "ii";
} elseif ($filter_sales !== '') {
    $where[]  = "f.created_by = ?";
    $params[] = (int) $filter_sales;
    $types   .= "i";
}

if ($filter_channel !== '' && in_array($filter_channel, ['Phone', 'WhatsApp', 'Email', 'Meeting'])) {
    $where[]  = "f.channel = ?";
    $params[] = $filter_channel;
    $types   .= "s";
}

if ($keyword !== '') {
    $where[]  = "(l.lead_title LIKE ? OR c.company_name LIKE ? OR c.contact_person LIKE ? OR f.activity_summary LIKE ?)";
    $like     = "%" . $keyword . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= "ssss";
}

$sql = "SELECT f.*, l.lead_code, l.lead_title, l.pipeline_status, 
               c.company_name, c.contact_person, u.full_name AS creator_name
        FROM followups f
        JOIN leads l ON f.lead_id = l.lead_id
        JOIN contacts c ON l.contact_id = c.contact_id
        LEFT JOIN users u ON f.created_by = u.user_id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY f.activity_datetime DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$followups_result = mysqli_stmt_get_result($stmt);

$page_title = "Aktivitas Follow-up";
include '../includes/header.php';
?>

<div class="page-header-flex">
    <div class="page-header" style="margin-bottom: 0;">
        <h1>Aktivitas Follow-up</h1>
        <p>Catat riwayat komunikasi dengan prospek/pelanggan dan jadwal tindak lanjut berikutnya.</p>
    </div>

    <?php if ($show_form === ''): ?>
        <a href="followups.php?form=tambah" class="btn-primary">+ Catat Follow-up</a>
    <?php else: ?>
        <a href="followups.php" class="btn-secondary">Tutup Form</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert-success">
        Aktivitas follow-up berhasil dicatat dan dijadwalkan.
    </div>
<?php endif; ?>

<!-- FORM INPUT FOLLOW-UP -->
<?php if ($show_form === 'tambah'): ?>
    <section class="panel-card" style="margin-bottom: 24px;">
        <div class="panel-header">
            <h2>Catat Aktivitas Follow-up Baru</h2>
        </div>

        <form action="../actions/followup_save.php" method="POST" class="crm-form">
            <div class="form-grid-3">
                <div class="form-group">
                    <label>Pilih Lead / Peluang Penjualan *</label>
                    <select name="lead_id" required>
                        <option value="">-- Pilih Lead --</option>
                        <?php foreach ($leads_list as $l): ?>
                            <?php
                                $klien = !empty($l['company_name']) ? $l['company_name'] : $l['contact_person'];
                                $label_lead = ($l['lead_code'] ?: 'LD-' . $l['lead_id']) . ' - ' . $l['lead_title'] . ' (' . $klien . ')';
                            ?>
                            <option value="<?php echo $l['lead_id']; ?>" <?php echo ($preselect_lead === (int)$l['lead_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label_lead); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Waktu Aktivitas *</label>
                    <input type="datetime-local" name="activity_datetime" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Channel Komunikasi *</label>
                    <select name="channel" required>
                        <option value="WhatsApp">WhatsApp</option>
                        <option value="Phone">Phone (Telepon)</option>
                        <option value="Meeting">Meeting (Kunjungan / Tatap Muka)</option>
                        <option value="Email">Email</option>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Ringkasan Aktivitas / Pembahasan *</label>
                    <input type="text" name="activity_summary" placeholder="Contoh: Mengirimkan katalog buku paket & penawaran harga..." required>
                </div>

                <div class="form-group">
                    <label>Hasil Follow-up</label>
                    <input type="text" name="followup_result" placeholder="Contoh: Kepala sekolah tertarik, minta sampel buku fisik">
                </div>

                <div class="form-group">
                    <label>Rencana Tindakan Selanjutnya (Next Action)</label>
                    <input type="text" name="next_action" placeholder="Contoh: Kirim sampel buku & follow-up keputusan PO">
                </div>

                <div class="form-group">
                    <label>Jadwal Follow-up Berikutnya (Opsional)</label>
                    <input type="datetime-local" name="next_followup_at">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" name="save_followup" class="btn-primary">Simpan Follow-up</button>
                <a href="followups.php" class="btn-secondary">Batal</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<!-- FILTER & TABEL RIWAYAT FOLLOW-UP -->
<section class="panel-card">
    <form method="GET" action="followups.php" class="filter-bar">
        <input type="text" name="q" placeholder="Cari judul lead, perusahaan, ringkasan..." value="<?php echo htmlspecialchars($keyword); ?>" class="filter-input">

        <select name="channel" class="filter-select">
            <option value="">Semua Channel</option>
            <?php foreach (['WhatsApp', 'Phone', 'Meeting', 'Email'] as $ch): ?>
                <option value="<?php echo $ch; ?>" <?php echo $filter_channel === $ch ? 'selected' : ''; ?>>
                    <?php echo $ch; ?>
                </option>
            <?php endforeach; ?>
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
        <?php if ($keyword !== '' || $filter_channel !== '' || $filter_sales !== ''): ?>
            <a href="followups.php" class="btn-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>Waktu Aktivitas</th>
                    <th>Lead &amp; Klien</th>
                    <th>Channel</th>
                    <th>Ringkasan &amp; Hasil</th>
                    <th>Jadwal Berikutnya</th>
                    <th>Dicatat Oleh</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($followups_result && mysqli_num_rows($followups_result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($followups_result)): ?>
                        <?php
                            $klien = !empty($row['company_name']) ? $row['company_name'] : $row['contact_person'];
                            $ch_class = 'ch-' . strtolower($row['channel']);
                        ?>
                        <tr>
                            <td>
                                <div class="cell-main"><?php echo date('d M Y', strtotime($row['activity_datetime'])); ?></div>
                                <div class="cell-sub"><?php echo date('H:i', strtotime($row['activity_datetime'])); ?> WIB</div>
                            </td>
                            <td>
                                <div class="cell-main"><?php echo htmlspecialchars($row['lead_title']); ?></div>
                                <div class="cell-sub">
                                    <?php echo htmlspecialchars($klien); ?> &bull;
                                    <span class="badge pipe-<?php echo strtolower($row['pipeline_status']); ?>" style="padding: 2px 8px; font-size: 11px;">
                                        <?php echo htmlspecialchars($row['pipeline_status']); ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?php echo $ch_class; ?>"><?php echo htmlspecialchars($row['channel']); ?></span>
                            </td>
                            <td>
                                <div class="cell-main" style="font-weight: 500;"><?php echo htmlspecialchars($row['activity_summary']); ?></div>
                                <?php if (!empty($row['followup_result'])): ?>
                                    <div class="cell-sub">Hasil: <?php echo htmlspecialchars($row['followup_result']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row['next_followup_at'])): ?>
                                    <div class="cell-main" style="color: #06686C;">
                                        <?php echo date('d M Y, H:i', strtotime($row['next_followup_at'])); ?>
                                    </div>
                                    <div class="cell-sub"><?php echo htmlspecialchars($row['next_action'] ?: '-'); ?></div>
                                <?php else: ?>
                                    <span class="cell-sub">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="sales-chip">
                                    <span class="sales-dot"></span>
                                    <span><?php echo htmlspecialchars($row['creator_name'] ?: '-'); ?></span>
                                </div>
                            </td>
                            <td>
                                <a href="lead_details.php?id=<?php echo $row['lead_id']; ?>" class="btn-table-edit">Detail Lead</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-table">Belum ada aktivitas follow-up. Klik "+ Catat Follow-up" untuk menambahkan riwayat komunikasi.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include '../includes/footer.php'; ?>