<?php
session_start();
// Cek apakah user sudah login, jika belum lempar ke halaman login
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
// ... (lanjutkan dengan kode index.php Anda yang sebelumnya)
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Tangkap data
    $category_id         = intval($_POST['category_id']);
    $location_id         = intval($_POST['location_id']);
    $finding_type        = mysqli_real_escape_string($conn, $_POST['finding_type']); // <-- INI BARU
    $pic_section_id      = intval($_POST['pic_section_id']);
    $problem_description = mysqli_real_escape_string($conn, $_POST['problem_description']);
    
    // Ambil SLA Days dari kategori yang dipilih
    $cat_query = mysqli_query($conn, "SELECT sla_days FROM patrol_categories WHERE id = $category_id");
    $sla_days = mysqli_fetch_assoc($cat_query)['sla_days'];
    
    // Hitung Due Date otomatis
    $due_date = date('Y-m-d', strtotime("+$sla_days days"));

    // Handle Upload Foto
    $photo_name = '';
    if (isset($_FILES['evidence_photo']) && $_FILES['evidence_photo']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $photo_name = time() . '_' . basename($_FILES['evidence_photo']['name']);
        move_uploaded_file($_FILES['evidence_photo']['tmp_name'], $target_dir . $photo_name);
    }

    $query = "INSERT INTO patrol_findings 
              (category_id, location_id, finding_type, pic_section_id, problem_description, status, due_date, evidence_photo) 
              VALUES 
              ($category_id, $location_id, '$finding_type', $pic_section_id, '$problem_description', 'Open', '$due_date', '$photo_name')";
              
    mysqli_query($conn, $query);
    header("Location: index.php");
    exit;
}
?>