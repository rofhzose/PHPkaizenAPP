<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // 1. Ambil nama file foto sebelum baris datanya dihapus
    $query = "SELECT evidence_photo, picture_after_improved FROM patrol_findings WHERE id = $id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        
        // 2. Hapus file fisik foto Before (jika ada)
        if (!empty($data['evidence_photo']) && file_exists("uploads/" . $data['evidence_photo'])) {
            unlink("uploads/" . $data['evidence_photo']);
        }
        // 3. Hapus file fisik foto After (jika ada)
        if (!empty($data['picture_after_improved']) && file_exists("uploads/" . $data['picture_after_improved'])) {
            unlink("uploads/" . $data['picture_after_improved']);
        }

        // 4. Hapus baris data dari database
        mysqli_query($conn, "DELETE FROM patrol_findings WHERE id = $id");
    }
}

// Kembalikan ke halaman utama
header("Location: index.php");
exit;
?>