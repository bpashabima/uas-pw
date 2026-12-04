<?php
session_start();
require_once '../confing/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lead_id'], $_POST['pipeline_status'])) {
    $lead_id         = (int) $_POST['lead_id'];
    $contact_id      = (int) ($_POST['contact_id'] ?? 0);
    $pipeline_status = $_POST['pipeline_status'];

    $allowed = ['New', 'Contacted', 'Qualified', 'Won', 'Lost'];
    if (in_array($pipeline_status, $allowed) && $lead_id > 0) {
        $closed_at = in_array($pipeline_status, ['Won', 'Lost']) ? date('Y-m-d H:i:s') : null;

        $stmt = mysqli_prepare($conn, "UPDATE leads SET pipeline_status = ?, closed_at = ? WHERE lead_id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $pipeline_status, $closed_at, $lead_id);
        mysqli_stmt_execute($stmt);

        // Otomatis ubah status Contact menjadi Customer jika Won
        if ($pipeline_status === 'Won' && $contact_id > 0) {
            $stmt_conv = mysqli_prepare($conn, "UPDATE contacts SET lifecycle_status = 'Customer' WHERE contact_id = ?");
            mysqli_stmt_bind_param($stmt_conv, "i", $contact_id);
            mysqli_stmt_execute($stmt_conv);
        }
    }

    header("Location: ../sales/leads.php?msg=status_updated");
    exit;
}
?>