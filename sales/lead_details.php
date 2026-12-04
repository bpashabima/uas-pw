<?php
require_once '../confing/database.php';
require_once '../includes/auth_check.php';

$lead_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($lead_id <= 0) {
    header("Location: leads.php");
    exit;
}

// Ambil detail Lead + Contact + Sales PIC
$stmt = mysqli_prepare($conn, "
    SELECT l.*, c.company_name, c.contact_person, c.job_title, c.whatsapp, c.email, c.city, c.address, c.lifecycle_status,
           u.full_name AS sales_name
    FROM leads l
    JOIN contacts c ON l.contact_id = c.contact_id
    LEFT JOIN users u ON l.assigned_sales_id = u.user_id
    WHERE l.lead_id = ?
");
mysqli_stmt_bind_param($stmt, "i", $lead_id);
mysqli_stmt_execute($stmt);
$lead = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$lead) {
    header("Location: leads.php");
    exit;
}

// Ambil riwayat follow-up khusus lead ini
$stmt_fu = mysqli_prepare($conn, "
    SELECT f.*, u.full_name AS creator_name
    FROM followups f
    LEFT JOIN users u ON f.created_by = u.user_id
    WHERE f.lead_id = ?
    ORDER BY f.activity_datetime DESC
");
mysqli_stmt_bind_param($stmt_fu, "i", $lead_id);
mysqli_stmt_execute($stmt_fu);
$fu_list = mysqli_stmt_get_result($stmt_fu);

$page_title = "Detail Lead - " . ($lead['lead_code'] ?: 'LD-' . $lead['lead_id']);
include '../includes/header.php';
?>

<div class="page-header-flex">
    <div class="page-header" style="margin-bottom: 0;">
        <h1><?php echo htmlspecialchars($lead['lead_title']); ?></h1>
        <p>Kode: <strong><?php echo htmlspecialchars($lead['lead_code'] ?: 'LD-' . $lead['lead_id']); ?></strong> &bull; PIC Sales: <strong><?php echo htmlspecialchars($lead['sales_name'] ?: '-'); ?></strong></p>
    </div>
    <a href="leads.php" class="btn-secondary">&larr; Kembali ke Leads</a>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'followup_saved'): ?>
    <div class="alert-success">Catatan follow-up baru berhasil ditambahkan ke lead ini.</div>
<?php endif; ?>

<div class="dashboard-grid" style="margin-bottom: 24px;">
    <!-- Informasi Peluang & Klien -->
    <section class="panel-card">
        <div class="panel-header">
            <h2>Informasi Peluang &amp; Klien</h2>
            <span class="badge pipe-<?php echo strtolower($lead['pipeline_status']); ?>"><?php echo htmlspecialchars($lead['pipeline_status']); ?></span>
        </div>

        <div class="detail-list">
            <div class="detail-row"><span>Instansi / Perusahaan</span><strong><?php echo htmlspecialchars($lead['company_name'] ?: '-'); ?></strong></div>
            <div class="detail-row"><span>Kontak PIC</span><strong><?php echo htmlspecialchars($lead['contact_person']); ?> (<?php echo htmlspecialchars($lead['job_title'] ?: '-'); ?>)</strong></div>
            <div class="detail-row"><span>WhatsApp / Email</span><strong><?php echo htmlspecialchars($lead['whatsapp'] ?: '-'); ?> / <?php echo htmlspecialchars($lead['email'] ?: '-'); ?></strong></div>
            <div class="detail-row"><span>Kota / Alamat</span><strong><?php echo htmlspecialchars($lead['city'] ?: '-'); ?> &mdash; <?php echo htmlspecialchars($lead['address'] ?: '-'); ?></strong></div>
            <div class="detail-row"><span>Produk / Layanan</span><strong><?php echo htmlspecialchars($lead['product_or_service'] ?: '-'); ?></strong></div>
            <div class="detail-row"><span>Estimasi Nilai</span><strong>Rp <?php echo number_format((float)$lead['estimated_value'], 0, ',', '.'); ?></strong></div>
            <div class="detail-row"><span>Prioritas</span><strong><?php echo htmlspecialchars($lead['priority']); ?></strong></div>
            <div class="detail-row"><span>Target Closing</span><strong><?php echo !empty($lead['expected_close_date']) ? date('d M Y', strtotime($lead['expected_close_date'])) : '-'; ?></strong></div>
            <div class="detail-row"><span>Kebutuhan</span><strong><?php echo htmlspecialchars($lead['requirement'] ?: '-'); ?></strong></div>
        </div>
    </section>

    <!-- Form Cepat Catat Follow-up untuk Lead ini -->
    <section class="panel-card">
        <div class="panel-header">
            <h2>Tambah Follow-up Cepat</h2>
        </div>

        <form action="../actions/followup_save.php" method="POST" class="crm-form">
            <input type="hidden" name="lead_id" value="<?php echo $lead_id; ?>">
            <input type="hidden" name="redirect_to" value="lead_details">

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Waktu Aktivitas *</label>
                    <input type="datetime-local" name="activity_datetime" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Channel *</label>
                    <select name="channel" required>
                        <option value="WhatsApp">WhatsApp</option>
                        <option value="Phone">Phone</option>
                        <option value="Meeting">Meeting</option>
                        <option value="Email">Email</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Ringkasan Komunikasi *</label>
                <input type="text" name="activity_summary" placeholder="Apa yang dibahas dengan klien?" required>
            </div>

            <div class="form-group">
                <label>Hasil Follow-up</label>
                <input type="text" name="followup_result" placeholder="Respon klien saat ini...">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Next Action</label>
                    <input type="text" name="next_action" placeholder="Langkah selanjutnya...">
                </div>

                <div class="form-group">
                    <label>Jadwal Berikutnya</label>
                    <input type="datetime-local" name="next_followup_at">
                </div>
            </div>

            <button type="submit" name="save_followup" class="btn-primary">Simpan Follow-up</button>
        </form>
    </section>
</div>

<!-- Riwayat Follow-up Lead Ini -->
<section class="panel-card">
    <div class="panel-header">
        <h2>Riwayat Tindak Lanjut (Timeline)</h2>
    </div>

    <div class="followup-list">
        <?php if ($fu_list && mysqli_num_rows($fu_list) > 0): ?>
            <?php while ($fu = mysqli_fetch_assoc($fu_list)): ?>
                <div class="followup-item">
                    <div class="followup-icon">&#128172;</div>
                    <div class="followup-detail" style="flex: 1;">
                        <h4>
                            <span class="badge ch-<?php echo strtolower($fu['channel']); ?>"><?php echo htmlspecialchars($fu['channel']); ?></span>
                            &nbsp; <?php echo date('d M Y, H:i', strtotime($fu['activity_datetime'])); ?> WIB
                            <span style="font-weight: 400; color: #64748b;">(oleh <?php echo htmlspecialchars($fu['creator_name'] ?: '-'); ?>)</span>
                        </h4>
                        <p style="color: #1e293b; margin-top: 4px;"><?php echo htmlspecialchars($fu['activity_summary']); ?></p>
                        <?php if (!empty($fu['followup_result'])): ?>
                            <p style="margin-top: 4px;"><strong>Hasil:</strong> <?php echo htmlspecialchars($fu['followup_result']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($fu['next_followup_at'])): ?>
                            <p style="margin-top: 4px;"><strong>Jadwal Berikutnya:</strong> <span><?php echo date('d M Y, H:i', strtotime($fu['next_followup_at'])); ?></span> (<?php echo htmlspecialchars($fu['next_action'] ?: '-'); ?>)</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">Belum ada riwayat follow-up untuk lead ini.</div>
        <?php endif; ?>
    </div>
</section>

<?php include '../includes/footer.php'; ?>