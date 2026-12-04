<?php
$host = "127.0.0.1";
$user = "root";
$pass = "1234";
$db   = "db_crm_ts";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>