<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = intval($_GET['id']);
    $status = mysqli_real_escape_string($conn, $_GET['status']);

    // Logika Reset Tanggal Jika Di-Buka Kembali (Open)
    if ($status == 'Open') {
        $query = "UPDATE patrol_findings SET status = 'Open', finish_date = NULL, recheck_date = NULL WHERE id = $id";
    } else {
        $query = "UPDATE patrol_findings SET status = '$status' WHERE id = $id";
    }
    
    mysqli_query($conn, $query);
}

header("Location: index.php");
exit;
?>