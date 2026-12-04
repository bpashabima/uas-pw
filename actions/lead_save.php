<?php
session_start();
require_once '../confing/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_lead'])) {
    $lead_id             = !empty($_POST['lead_id']) ? (int) $_POST['lead_id'] : 0;
    $contact_id          = (int) ($_POST['contact_id'] ?? 0);
    $lead_title          = trim($_POST['lead_title'] ?? '');
    $product_or_service  = trim($_POST['product_or_service'] ?? '');
    $requirement         = trim($_POST['requirement'] ?? '');
    $lead_source         = trim($_POST['lead_source'] ?? '');
    $estimated_value     = (float) ($_POST['estimated_value'] ?? 0);
    $priority            = $_POST['priority'] ?? 'Medium';
    $pipeline_status     = $_POST['pipeline_status'] ?? 'New';
    $assigned_sales_id   = !empty($_POST['assigned_sales_id']) ? (int) $_POST['assigned_sales_id'] : (int) $_SESSION['user_id'];
    $expected_close_date = !empty($_POST['expected_close_date']) ? $_POST['expected_close_date'] : null;
    $lost_reason         = trim($_POST['lost_reason'] ?? '');

    $closed_at = in_array($pipeline_status, ['Won', 'Lost']) ? date('Y-m-d H:i:s') : null;

    if ($lead_id > 0) {
        $stmt = mysqli_prepare($conn, "
            UPDATE leads 
            SET contact_id = ?, lead_title = ?, product_or_service = ?, requirement = ?, 
                lead_source = ?, estimated_value = ?, priority = ?, pipeline_status = ?, 
                assigned_sales_id = ?, expected_close_date = ?, lost_reason = ?, closed_at = ?
            WHERE lead_id = ?
        ");
        mysqli_stmt_bind_param(
            $stmt,
            "issssdssisssi",
            $contact_id, $lead_title, $product_or_service, $requirement,
            $lead_source, $estimated_value, $priority, $pipeline_status,
            $assigned_sales_id, $expected_close_date, $lost_reason, $closed_at, $lead_id
        );
        mysqli_stmt_execute($stmt);
        $msg = "updated";
    } else {
        $res_count = mysqli_query($conn, "SELECT COUNT(*) AS total FROM leads");
        $next_num  = ($res_count ? (int) mysqli_fetch_assoc($res_count)['total'] : 0) + 1;
        $lead_code = "LD-" . str_pad($next_num, 4, "0", STR_PAD_LEFT);

        $stmt = mysqli_prepare($conn, "
            INSERT INTO leads 
            (lead_code, contact_id, lead_title, product_or_service, requirement, lead_source, estimated_value, priority, pipeline_status, assigned_sales_id, expected_close_date, lost_reason, closed_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param(
            $stmt,
            "sissssdssisss",
            $lead_code, $contact_id, $lead_title, $product_or_service, $requirement,
            $lead_source, $estimated_value, $priority, $pipeline_status,
            $assigned_sales_id, $expected_close_date, $lost_reason, $closed_at
        );
        mysqli_stmt_execute($stmt);
        $msg = "saved";
    }

    // Sesuai Slide 3 PDF: Jika status Lead = Won, konversi Contact menjadi Customer
    if ($pipeline_status === 'Won' && $contact_id > 0) {
        $stmt_conv = mysqli_prepare($conn, "UPDATE contacts SET lifecycle_status = 'Customer' WHERE contact_id = ?");
        mysqli_stmt_bind_param($stmt_conv, "i", $contact_id);
        mysqli_stmt_execute($stmt_conv);
    }

    header("Location: ../sales/leads.php?msg=" . $msg);
    exit;
}
?>