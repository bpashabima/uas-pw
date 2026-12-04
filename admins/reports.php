<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';

wajib_role('admin');

// Filter tanggal & sales (default: awal bulan ini s/d hari ini)
$tgl_awal     = $_GET['dari'] ?? date('Y-m-01');
$tgl_akhir    = $_GET['sampai'] ?? date('Y-m-d');
$filter_sales = isset($_GET['sales_id']) && $_GET['sales_id'] !== '' ? (int) $_GET['sales_id'] : 0;

$tgl_awal_esc  = mysqli_real_escape_string($conn, $tgl_awal);
$tgl_akhir_esc = mysqli_real_escape_string($conn, $tgl_akhir);

$where_lead  = "DATE(l.created_at) BETWEEN '$tgl_awal_esc' AND '$tgl_akhir_esc'";
$where_sales = ($filter_sales > 0) ? " AND l.assigned_sales_id = $filter_sales" : "";

// 1. Hitung 4 KPI Utama Laporan
$q_kpi = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_lead,
        SUM(CASE WHEN l.pipeline_status = 'Won' THEN 1 ELSE 0 END) AS total_won,
        SUM(CASE WHEN l.pipeline_status = 'Lost' THEN 1 ELSE 0 END) AS total_lost,
        SUM(CASE WHEN l.pipeline_status = 'Won' THEN COALESCE(l.estimated_value, 0) ELSE 0 END) AS nilai_won,
        SUM(COALESCE(l.estimated_value, 0)) AS total_potensi
    FROM leads l
    WHERE $where_lead $where_sales
");

$kpi = ($q_kpi) ? mysqli_fetch_assoc($q_kpi) : [];

$total_lead    = (int) ($kpi['total_lead'] ?? 0);
$total_won     = (int) ($kpi['total_won'] ?? 0);
$total_lost    = (int) ($kpi['total_lost'] ?? 0);
$nilai_won     = (float) ($kpi['nilai_won'] ?? 0);
$total_potensi = (float) ($kpi['total_potensi'] ?? 0);
$win_rate      = ($total_lead > 0) ? round(($total_won / $total_lead) * 100, 1) : 0;

// 2. Daftar Tim Sales untuk Dropdown Filter
$q_list_sales = mysqli_query($conn, "SELECT user_id, full_name, username FROM users WHERE LOWER(role) = 'sales' ORDER BY full_name ASC");

// 3. Rekap Performa Per Sales
$where_user = ($filter_sales > 0) ? "AND u.user_id = $filter_sales" : "";
$q_rekap = mysqli_query($conn, "
    SELECT
        u.user_id,
        u.full_name,
        u.username,
        (SELECT COUNT(*) FROM contacts c WHERE c.assigned_sales_id = u.user_id) AS jml_contact,
        COUNT(l.lead_id) AS jml_lead,
        SUM(CASE WHEN l.pipeline_status = 'Won' THEN 1 ELSE 0 END) AS jml_won,
        SUM(CASE WHEN l.pipeline_status = 'Lost' THEN 1 ELSE 0 END) AS jml_lost,
        SUM(CASE WHEN l.pipeline_status = 'Won' THEN COALESCE(l.estimated_value, 0) ELSE 0 END) AS total_nilai_won,
        (
            SELECT COUNT(*)
            FROM followups f
            JOIN leads lf ON f.lead_id = lf.lead_id
            WHERE (lf.assigned_sales_id = u.user_id OR f.created_by = u.user_id)
              AND DATE(f.activity_datetime) BETWEEN '$tgl_awal_esc' AND '$tgl_akhir_esc'
        ) AS jml_followup
    FROM users u
    LEFT JOIN leads l
        ON l.assigned_sales_id = u.user_id
        AND DATE(l.created_at) BETWEEN '$tgl_awal_esc' AND '$tgl_akhir_esc'
    WHERE LOWER(u.role) = 'sales' $where_user
    GROUP BY u.user_id, u.full_name, u.username
    ORDER BY total_nilai_won DESC, jml_won DESC, u.full_name ASC
");

$page_title = "Laporan Penjualan";
include '../includes/header.php';
?>

<div class="page-header-flex">
    <div class="page-header" style="margin-bottom: 0;">
        <h1>Laporan Penjualan &amp; Kinerja Sales</h1>
        <p>Periode: <strong><?= date('d M Y', strtotime($tgl_awal)) ?></strong> s/d <strong><?= date('d M Y', strtotime($tgl_akhir)) ?></strong></p>
    </div>

    <div class="action-group">
        <button type="button" onclick="window.print()" class="btn-primary">&#128424; Cetak Laporan</button>
    </div>
</div>

<!-- Filter Laporan -->
<div class="panel-card" style="margin-bottom: 20px;">
    <form method="GET" action="" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
        <label style="font-size: 14px; font-weight: 500;">Dari:</label>
        <input type="date" name="dari" value="<?= htmlspecialchars($tgl_awal) ?>" class="form-control" style="width: auto;">

        <label style="font-size: 14px; font-weight: 500;">Sampai:</label>
        <input type="date" name="sampai" value="<?= htmlspecialchars($tgl_akhir) ?>" class="form-control" style="width: auto;">

        <select name="sales_id" class="form-control" style="width: auto; min-width: 180px;">
            <option value="">Semua Tim Sales</option>
            <?php if ($q_list_sales): ?>
                <?php while ($s = mysqli_fetch_assoc($q_list_sales)): ?>
                    <option value="<?= $s['user_id'] ?>" <?= ($filter_sales === (int) $s['user_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['full_name'] ?: $s['username']) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <button type="submit" class="btn-primary">Tampilkan</button>
        <a href="reports.php" class="btn-secondary">Reset</a>
    </form>
</div>

<!-- 4 Kartu KPI Laporan -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon icon-blue">
            <img src="../assets/icons/leads.png" alt="Total Lead" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Total Lead Periode Ini</span>
            <strong class="kpi-value"><?= number_format($total_lead) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-green">
            <img src="../assets/icons/money.jpg" alt="Total Nilai Deal Won" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Total Nilai Deal Won</span>
            <strong class="kpi-value">Rp <?= number_format($nilai_won, 0, ',', '.') ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-pink">
            <img src="../assets/icons/winrate.jpg" alt="Win Rate" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Win Rate (Konversi)</span>
            <strong class="kpi-value"><?= $win_rate ?>%</strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-red">
            <img src="../assets/icons/lost.jpg" alt="Deal Won / Lost" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Deal Won / Lost</span>
            <strong class="kpi-value"><?= $total_won ?> / <?= $total_lost ?></strong>
        </div>
    </div>
</div>

<!-- Tabel Rekap Performa Per Sales -->
<section class="panel-card">
    <div class="panel-header">
        <h2>Rekap Performa Per Sales</h2>
        <span class="panel-subtitle">Total potensi pipeline periode ini: Rp <?= number_format($total_potensi, 0, ',', '.') ?></span>
    </div>

    <div class="report-table-wrap">
        <table class="report-table">
            <thead>
                <tr>
                    <th>Nama Sales</th>
                    <th>Total Contact</th>
                    <th>Lead Ditangani</th>
                    <th>Won</th>
                    <th>Lost</th>
                    <th>Win Rate</th>
                    <th>Aktivitas Follow-up</th>
                    <th>Total Nilai Won</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($q_rekap && mysqli_num_rows($q_rekap) > 0): ?>
                    <?php while ($r = mysqli_fetch_assoc($q_rekap)): ?>
                        <?php
                            $s_lead = (int) $r['jml_lead'];
                            $s_won  = (int) $r['jml_won'];
                            $s_rate = ($s_lead > 0) ? round(($s_won / $s_lead) * 100, 1) : 0;
                        ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($r['full_name'] ?: $r['username']) ?></strong><br>
                                <small style="color: #64748b;">@<?= htmlspecialchars($r['username']) ?></small>
                            </td>
                            <td><?= number_format((int) $r['jml_contact']) ?></td>
                            <td><?= number_format($s_lead) ?></td>
                            <td><span class="pill-won"><?= $s_won ?></span></td>
                            <td><span class="pill-lost"><?= (int) $r['jml_lost'] ?></span></td>
                            <td><strong><?= $s_rate ?>%</strong></td>
                            <td><?= number_format((int) $r['jml_followup']) ?> kali</td>
                            <td><strong style="color: #06686C;">Rp <?= number_format((float) $r['total_nilai_won'], 0, ',', '.') ?></strong></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 24px; color: #64748b;">
                            Belum ada data performa sales pada periode ini.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include '../includes/footer.php'; ?>