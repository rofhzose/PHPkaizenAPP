<?php
session_start();
if(!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; 
}
include 'config.php';

// Ambil ID dari URL
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil data lama berdasarkan ID
$result = mysqli_query($conn, "SELECT * FROM patrol_findings WHERE id = $id");
$data = mysqli_fetch_assoc($result);

if (!$data) {
    header("Location: index.php");
    exit;
}

// Ambil data untuk dropdown master
$locations = mysqli_query($conn, "SELECT * FROM locations");
$sections = mysqli_query($conn, "SELECT * FROM sections");

// Proses saat form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $location_id         = intval($_POST['location_id']);
    $pic_section_id      = intval($_POST['pic_section_id']);
    $finding_type = mysqli_real_escape_string($conn, $_POST['finding_type']);
    $problem_description = mysqli_real_escape_string($conn, $_POST['problem_description']);
    $countermeasure      = mysqli_real_escape_string($conn, $_POST['countermeasure']);
    $due_date            = mysqli_real_escape_string($conn, $_POST['due_date']);
    $status              = mysqli_real_escape_string($conn, $_POST['status']);
    
    // --- 1. HANDLE FOTO TEMUAN (BEFORE) ---
    $photo_before = $data['evidence_photo'];
    
    // Jika user mencentang tombol "Hapus Foto Before"
    if (isset($_POST['delete_evidence']) && $_POST['delete_evidence'] == '1') {
        if (!empty($photo_before) && file_exists("uploads/" . $photo_before)) {
            unlink("uploads/" . $photo_before); // Hapus file fisik dari server
        }
        $photo_before = ''; // Kosongkan data di database
    }
    
    // Jika user mengunggah foto Before baru (akan menimpa instruksi hapus jika dicentang)
    if (isset($_FILES['evidence_photo']) && $_FILES['evidence_photo']['error'] == 0) {
        // Hapus foto lama agar tidak menumpuk di server
        if (!empty($data['evidence_photo']) && file_exists("uploads/" . $data['evidence_photo'])) {
            unlink("uploads/" . $data['evidence_photo']);
        }
        $new_before = time() . '_before_' . basename($_FILES['evidence_photo']['name']);
        if (move_uploaded_file($_FILES['evidence_photo']['tmp_name'], "uploads/" . $new_before)) {
            $photo_before = $new_before;
        }
    }


    // --- 2. HANDLE FOTO PERBAIKAN (AFTER) ---
    $photo_after = $data['picture_after_improved'];
    
    // Jika user mencentang tombol "Hapus Foto After"
    if (isset($_POST['delete_after']) && $_POST['delete_after'] == '1') {
        if (!empty($photo_after) && file_exists("uploads/" . $photo_after)) {
            unlink("uploads/" . $photo_after); // Hapus file fisik dari server
        }
        $photo_after = ''; // Kosongkan data di database
    }
    
    // Jika user mengunggah foto After baru
    if (isset($_FILES['picture_after_improved']) && $_FILES['picture_after_improved']['error'] == 0) {
        // Hapus foto lama dari server
        if (!empty($data['picture_after_improved']) && file_exists("uploads/" . $data['picture_after_improved'])) {
            unlink("uploads/" . $data['picture_after_improved']);
        }
        $new_after = time() . '_after_' . basename($_FILES['picture_after_improved']['name']);
        if (move_uploaded_file($_FILES['picture_after_improved']['tmp_name'], "uploads/" . $new_after)) {
            $photo_after = $new_after;
        }
    }

    // --- UPDATE DATABASE ---
    $reset_dates = "";
    if ($status == 'Open') {
        $reset_dates = ", finish_date = NULL, recheck_date = NULL";
    }

    $update_query = "UPDATE patrol_findings SET 
                        location_id = $location_id, 
                        finding_type = '$finding_type',
                        pic_section_id = $pic_section_id, 
                        problem_description = '$problem_description', 
                        countermeasure = '$countermeasure', 
                        due_date = '$due_date', 
                        status = '$status',
                        evidence_photo = '$photo_before',
                        picture_after_improved = '$photo_after'
                        $reset_dates
                     WHERE id = $id";

    if (mysqli_query($conn, $update_query)) {
        header("Location: index.php");
        exit;
    } else {
        $error = "Gagal memperbarui data: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Temuan Patrol - Sumitomo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container my-5" style="max-width: 700px;">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-primary text-white fw-bold py-3 d-flex justify-content-between align-items-center">
                <div><i class="fa-solid fa-pen-to-square me-2"></i> Edit Data Temuan Patrol</div>
                <span class="badge bg-light text-primary">ID: #<?= $data['id']; ?></span>
            </div>
            <div class="card-body p-4">
                
                <?php if(isset($error)) { echo "<div class='alert alert-danger'>$error</div>"; } ?>

                <form action="edit.php?id=<?= $id; ?>" method="POST" enctype="multipart/form-data">
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Lokasi / Area</label>
                            <select name="location_id" class="form-select" required>
                                <?php while($l = mysqli_fetch_assoc($locations)) { ?>
                                    <option value="<?= $l['id']; ?>" <?= ($l['id'] == $data['location_id']) ? 'selected' : ''; ?>>
                                        <?= $l['name']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="mb-3">
                        <label class="form-label fw-bold small">Kategori / Jenis Temuan</label>
                            <select name="finding_type" class="form-select" required>
                                        <?php 
                                        $types = ['Safety', 'Environment', 'Quality', 'Productivity', '5S & 2S3T', 'Muda'];
                                    foreach($types as $type) {
                                $selected = ($data['finding_type'] == $type) ? 'selected' : '';
                                echo "<option value='$type' $selected>$type</option>";
                            }
                            ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">PIC Seksi Tujuan</label>
                            <select name="pic_section_id" class="form-select" required>
                                <?php while($s = mysqli_fetch_assoc($sections)) { ?>
                                    <option value="<?= $s['id']; ?>" <?= ($s['id'] == $data['pic_section_id']) ? 'selected' : ''; ?>>
                                        <?= $s['name']; ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Status</label>
                            <select name="status" class="form-select fw-bold <?= $data['status'] == 'Closed' ? 'text-success' : 'text-warning'; ?>">
                                <option value="Open" <?= $data['status'] == 'Open' ? 'selected' : ''; ?>>OPEN</option>
                                <option value="Closed" <?= $data['status'] == 'Closed' ? 'selected' : ''; ?>>CLOSED</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Due Date (Batas Waktu)</label>
                            <input type="date" name="due_date" class="form-control" value="<?= $data['due_date']; ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Deskripsi Masalah (Temuan)</label>
                        <textarea name="problem_description" class="form-control" rows="3" required><?= htmlspecialchars($data['problem_description']); ?></textarea>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-bold small">Tindakan Perbaikan (Countermeasure)</label>
                        <textarea name="countermeasure" class="form-control" rows="3"><?= htmlspecialchars($data['countermeasure'] ?? ''); ?></textarea>
                    </div>

                    <hr class="my-4 text-muted">

                    <div class="row mb-4">
                        <!-- Upload & Hapus Foto Temuan (Before) -->
                        <div class="col-md-6 border-end">
                            <label class="form-label fw-bold small text-danger">Foto Temuan (Before)</label>
                            <?php if(!empty($data['evidence_photo'])) { ?>
                                <div class="mb-2">
                                    <img src="uploads/<?= $data['evidence_photo']; ?>" width="100" class="rounded border shadow-sm mb-2 d-block">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="delete_evidence" value="1" id="delBefore">
                                        <label class="form-check-label text-danger small fw-semibold" for="delBefore">
                                            <i class="fa-solid fa-trash-can"></i> Hapus Foto Ini
                                        </label>
                                    </div>
                                </div>
                            <?php } else { ?>
                                <div class="mb-2 text-muted small fst-italic">Belum ada foto temuan.</div>
                            <?php } ?>
                            <input type="file" name="evidence_photo" class="form-control form-control-sm mt-2" accept="image/*">
                        </div>

                        <!-- Upload & Hapus Foto Perbaikan (After) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold small text-success">Foto Perbaikan (After)</label>
                            <?php if(!empty($data['picture_after_improved'])) { ?>
                                <div class="mb-2">
                                    <img src="uploads/<?= $data['picture_after_improved']; ?>" width="100" class="rounded border shadow-sm border-success mb-2 d-block">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="delete_after" value="1" id="delAfter">
                                        <label class="form-check-label text-danger small fw-semibold" for="delAfter">
                                            <i class="fa-solid fa-trash-can"></i> Hapus Foto Ini
                                        </label>
                                    </div>
                                </div>
                            <?php } else { ?>
                                <div class="mb-2 text-muted small fst-italic">Belum ada foto perbaikan.</div>
                            <?php } ?>
                            <input type="file" name="picture_after_improved" class="form-control form-control-sm mt-2" accept="image/*">
                        </div>
                    </div>

                    <div class="d-flex gap-2 pt-2 border-top">
                        <button type="submit" class="btn btn-primary w-100 fw-bold"><i class="fa-solid fa-save me-1"></i> Simpan Perubahan</button>
                        <a href="index.php" class="btn btn-outline-secondary w-100">Batal</a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</body>
</html>