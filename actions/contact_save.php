<?php
session_start();
require_once '../confing/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_contact'])) {
    $contact_id        = !empty($_POST['contact_id']) ? (int) $_POST['contact_id'] : 0;
    $contact_type      = $_POST['contact_type'] ?? 'Company';
    $company_name      = trim($_POST['company_name'] ?? '');
    $contact_person    = trim($_POST['contact_person'] ?? '');
    $job_title         = trim($_POST['job_title'] ?? '');
    $whatsapp          = trim($_POST['whatsapp'] ?? '');
    $email             = trim($_POST['email'] ?? '');
    $city              = trim($_POST['city'] ?? '');
    $address           = trim($_POST['address'] ?? '');
    $lifecycle_status  = $_POST['lifecycle_status'] ?? 'Prospect';
    $assigned_sales_id = !empty($_POST['assigned_sales_id']) ? (int) $_POST['assigned_sales_id'] : null;

    if ($contact_id > 0) {
        // Update data contact yang sudah ada (termasuk mengganti Sales pemegang)
        $stmt = mysqli_prepare($conn, "
            UPDATE contacts 
            SET contact_type = ?, company_name = ?, contact_person = ?, job_title = ?, 
                whatsapp = ?, email = ?, city = ?, address = ?, lifecycle_status = ?, assigned_sales_id = ?
            WHERE contact_id = ?
        ");
        mysqli_stmt_bind_param(
            $stmt,
            "sssssssssii",
            $contact_type, $company_name, $contact_person, $job_title,
            $whatsapp, $email, $city, $address, $lifecycle_status, $assigned_sales_id, $contact_id
        );
        mysqli_stmt_execute($stmt);

        header("Location: ../sales/contacts.php?msg=updated");
        exit;
    } else {
        // Buat kode otomatis (misal CNT-2026001)
        $res_count = mysqli_query($conn, "SELECT COUNT(*) AS total FROM contacts");
        $next_num  = ($res_count ? (int) mysqli_fetch_assoc($res_count)['total'] : 0) + 1;
        $contact_code = "CNT-" . str_pad($next_num, 4, "0", STR_PAD_LEFT);

        $stmt = mysqli_prepare($conn, "
            INSERT INTO contacts 
            (contact_code, contact_type, company_name, contact_person, job_title, whatsapp, email, city, address, lifecycle_status, assigned_sales_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param(
            $stmt,
            "ssssssssssi",
            $contact_code, $contact_type, $company_name, $contact_person, $job_title,
            $whatsapp, $email, $city, $address, $lifecycle_status, $assigned_sales_id
        );
        mysqli_stmt_execute($stmt);

        header("Location: ../sales/contacts.php?msg=saved");
        exit;
    }
}
?>