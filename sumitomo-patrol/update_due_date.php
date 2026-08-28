<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id']) && isset($_POST['due_date'])) {
    $id = intval($_POST['id']);
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);

    $query = "UPDATE patrol_findings SET due_date = '$due_date' WHERE id = $id";
    mysqli_query($conn, $query);
}

header("Location: index.php");
exit;
?>