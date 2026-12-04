<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';

wajib_role('admin');

// 1. Query Kartu Ringkasan (KPI)
$q_contacts = mysqli_query($conn, "SELECT COUNT(*) AS total FROM contacts");
$total_contact = ($q_contacts) ? mysqli_fetch_assoc($q_contacts)['total'] : 0;

$q_aktif = mysqli_query($conn, "SELECT COUNT(*) AS total FROM leads WHERE pipeline_status IN ('New', 'Contacted', 'Qualified')");
$lead_aktif = ($q_aktif) ? mysqli_fetch_assoc($q_aktif)['total'] : 0;

$q_won = mysqli_query($conn, "SELECT COUNT(*) AS total FROM leads WHERE pipeline_status = 'Won'");
$lead_won = ($q_won) ? mysqli_fetch_assoc($q_won)['total'] : 0;

$q_lost = mysqli_query($conn, "SELECT COUNT(*) AS total FROM leads WHERE pipeline_status = 'Lost'");
$lead_lost = ($q_lost) ? mysqli_fetch_assoc($q_lost)['total'] : 0;

// 2. Query Sales Pipeline (5 Tahapan: New, Contacted, Qualified, Won, Lost)
$stages = [
    'New'       => ['count' => 0, 'color' => '#ec4899'],
    'Contacted' => ['count' => 0, 'color' => '#f97316'],
    'Qualified' => ['count' => 0, 'color' => '#eab308'],
    'Won'       => ['count' => 0, 'color' => '#22c55e'],
    'Lost'      => ['count' => 0, 'color' => '#ef4444'],
];

$q_pipeline = mysqli_query($conn, "SELECT pipeline_status, COUNT(*) AS jumlah FROM leads GROUP BY pipeline_status");
$total_pipeline = 0;

if ($q_pipeline) {
    while ($row = mysqli_fetch_assoc($q_pipeline)) {
        $status = $row['pipeline_status'];
        if (isset($stages[$status])) {
            $jumlah = (int) $row['jumlah'];
            $stages[$status]['count'] = $jumlah;
            $total_pipeline += $jumlah;
        }
    }
}

// 3. Query Aktivitas Follow-up Mendatang / Terbaru
$q_followups = mysqli_query($conn, "
    SELECT 
        f.followup_id,
        f.channel,
        f.activity_summary,
        COALESCE(f.next_followup_at, f.activity_datetime) AS jadwal,
        l.lead_title,
        c.company_name,
        c.contact_person
    FROM followups f
    JOIN leads l ON f.lead_id = l.lead_id
    JOIN contacts c ON l.contact_id = c.contact_id
    ORDER BY jadwal DESC
    LIMIT 5
");

$page_title = "Dashboard Admin";
include '../includes/header.php';
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Ringkasan data pelanggan, prospek penjualan, dan jadwal tindak lanjut.</p>
</div>

<!-- 4 Kartu KPI -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon icon-blue">
            <img src="../assets/icons/contacts.jpg" alt="Total Contact" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Total Contact</span>
            <strong class="kpi-value"><?= number_format($total_contact) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-pink">
            <img src="../assets/icons/leads.jpg" alt="Lead Aktif" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Lead Aktif</span>
            <strong class="kpi-value"><?= number_format($lead_aktif) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-green">
            <img src="../assets/icons/won.jpg" alt="Won" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Won</span>
            <strong class="kpi-value"><?= number_format($lead_won) ?></strong>
        </div>
    </div>

    <div class="kpi-card">
        <div class="kpi-icon icon-red">
            <img src="../assets/icons/lost.jpg" alt="Lost" width="24" height="24" class="kpi-icon-img" style="width:24px; height:24px; object-fit:contain; mix-blend-mode:multiply;">
        </div>
        <div class="kpi-data">
            <span class="kpi-label">Lost</span>
            <strong class="kpi-value"><?= number_format($lead_lost) ?></strong>
        </div>
    </div>
</div>

<!-- 2 Kolom Bawah: Sales Pipeline & Aktivitas Follow-up -->
<div class="dashboard-grid">
    <!-- Panel Kiri: Sales Pipeline -->
    <section class="panel-card">
        <div class="panel-header">
            <h2>Sales Pipeline</h2>
            <span class="panel-subtitle">Distribusi tahapan prospek</span>
        </div>

        <div class="pipeline-list">
            <?php foreach ($stages as $label => $info): ?>
                <?php
                    // 1 data = 10%, 5 data = 50%, >= 10 data = 100%
                    $persen = min(100, $info['count'] * 10);
                ?>
                <div class="pipeline-row">
                    <div class="funnel-bar-wrap">
                        <?php if ($info['count'] > 0): ?>
                            <div class="funnel-bar" style="width: <?= $persen ?>%; padding: 0; background-color: <?= $info['color'] ?>;"></div>
                        <?php endif; ?>
                    </div>
                    <div class="pipeline-meta">
                        <span class="pipeline-name"><?= htmlspecialchars($label) ?></span>
                        <strong class="pipeline-count"><?= $info['count'] ?></strong>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Panel Kanan: Aktivitas Follow-up -->
    <section class="panel-card">
        <div class="panel-header">
            <h2>Aktivitas Follow-up</h2>
            <a href="../sales/followups.php" class="panel-link">Lihat semua</a>
        </div>

        <div class="followup-list">
            <?php if ($q_followups && mysqli_num_rows($q_followups) > 0): ?>
                <?php while ($fu = mysqli_fetch_assoc($q_followups)): ?>
                    <?php
                        $nama_klien = !empty($fu['company_name']) ? $fu['company_name'] : $fu['contact_person'];
                        $waktu = date('d M Y, H:i', strtotime($fu['jadwal']));
                    ?>
                    <div class="followup-item">
                        <div class="followup-icon">
                            <img src="../assets/icons/followup.png" alt="Follow-up" width="22" height="22" class="kpi-icon-img" style="width:22px; height:22px; object-fit:contain; mix-blend-mode:multiply;">
                        </div>
                        <div class="followup-detail">
                            <h4><?= htmlspecialchars($fu['channel']) ?> &mdash; <?= htmlspecialchars($nama_klien) ?></h4>
                            <p><?= htmlspecialchars($fu['lead_title']) ?> &bull; <span><?= $waktu ?></span></p>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Belum ada aktivitas follow-up yang tercatat.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php include '../includes/footer.php'; ?>