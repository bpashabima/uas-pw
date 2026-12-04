<?php
function wajib_role($role_diizinkan) {
    if (!isset($_SESSION['role']) || strtolower($_SESSION['role']) !== strtolower($role_diizinkan)) {
        header("Location: ../login.php");
        exit;
    }
}
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
?>