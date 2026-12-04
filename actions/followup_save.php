<?php
session_start();
require_once '../confing/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_followup'])) {
    $lead_id           = (int) ($_POST['lead_id'] ?? 0);
    $activity_datetime = $_POST['activity_datetime'] ?? date('Y-m-d H:i:s');
    $channel           = $_POST['channel'] ?? 'WhatsApp';
    $activity_summary  = trim($_POST['activity_summary'] ?? '');
    $followup_result   = trim($_POST['followup_result'] ?? '');
    $next_action       = trim($_POST['next_action'] ?? '');
    $next_followup_at  = !empty($_POST['next_followup_at']) ? $_POST['next_followup_at'] : null;
    $created_by        = (int) $_SESSION['user_id'];
    $redirect_to       = $_POST['redirect_to'] ?? '';

    if ($lead_id > 0 && $activity_summary !== '') {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO followups 
            (lead_id, activity_datetime, channel, activity_summary, followup_result, next_action, next_followup_at, created_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param(
            $stmt,
            "issssssi",
            $lead_id, $activity_datetime, $channel, $activity_summary,
            $followup_result, $next_action, $next_followup_at, $created_by
        );
        mysqli_stmt_execute($stmt);

        // Jika status Lead masih 'New', otomatis naikkan menjadi 'Contacted' setelah di-follow-up
        $stmt_up = mysqli_prepare($conn, "UPDATE leads SET pipeline_status = 'Contacted' WHERE lead_id = ? AND pipeline_status = 'New'");
        mysqli_stmt_bind_param($stmt_up, "i", $lead_id);
        mysqli_stmt_execute($stmt_up);
    }

    if ($redirect_to === 'lead_details') {
        header("Location: ../sales/lead_details.php?id=" . $lead_id . "&msg=followup_saved");
    } else {
        header("Location: ../sales/followups.php?msg=saved");
    }
    exit;
}
?>