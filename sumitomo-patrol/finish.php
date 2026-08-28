<?php
session_start();
if(!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
include 'config.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = intval($_POST['id']);
    $countermeasure = mysqli_real_escape_string($conn, $_POST['countermeasure']);
    $finish_date = mysqli_real_escape_string($conn, $_POST['finish_date']);
    $recheck_date = mysqli_real_escape_string($conn, $_POST['recheck_date']);
    
    // Upload Foto After
    $photo_name = '';
    if (isset($_FILES['picture_after_improved']) && $_FILES['picture_after_improved']['error'] == 0) {
        $photo_name = time() . '_after_' . basename($_FILES['picture_after_improved']['name']);
        move_uploaded_file($_FILES['picture_after_improved']['tmp_name'], "uploads/" . $photo_name);
        
        $query = "UPDATE patrol_findings SET countermeasure='$countermeasure', finish_date='$finish_date', recheck_date='$recheck_date', picture_after_improved='$photo_name', status='Closed' WHERE id=$id";
    } else {
        $query = "UPDATE patrol_findings SET countermeasure='$countermeasure', finish_date='$finish_date', recheck_date='$recheck_date', status='Closed' WHERE id=$id";
    }
    
    mysqli_query($conn, $query);
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Selesaikan Temuan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container my-5" style="max-width: 600px;">
        <div class="card shadow-sm border-success">
            <div class="card-header bg-success text-white fw-bold">Tindak Lanjut & Selesaikan Temuan</div>
            <div class="card-body">
                <form action="finish.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= $id; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Countermeasure (Tindakan Perbaikan)</label>
                        <textarea name="countermeasure" class="form-control" rows="4" required placeholder="Jelaskan apa yang sudah diperbaiki..."></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small">Picture after Improved (Foto Sesudah)</label>
                        <input type="file" name="picture_after_improved" class="form-control" accept="image/*" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small">Finish Date</label>
                            <input type="date" name="finish_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small">Recheck Date (Estimasi Cek Ulang)</label>
                            <input type="date" name="recheck_date" class="form-control">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success w-100 fw-bold">Simpan & Tutup Temuan</button>
                    <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Batal</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>