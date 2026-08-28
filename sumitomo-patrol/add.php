<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

// --- LOGIKA PENYIMPANAN DATA (FORM SUBMIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type = $_POST['report_type']; // 'temuan' atau 'kaizen'
    
    // Konfigurasi Upload Gambar
    $target_dir = "uploads/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if ($report_type === 'temuan') {
        // --- 1. PROSES INPUT TEMUAN PATROL ---
        $cat_id = intval($_POST['category_id']);
        $loc_id = intval($_POST['location_id']);
        $finding_type = mysqli_real_escape_string($conn, $_POST['finding_type']);
        $sec_id = intval($_POST['pic_section_id']);
        $patrol_pic = mysqli_real_escape_string($conn, $_POST['patrol_pic']);
        $problem = mysqli_real_escape_string($conn, $_POST['problem_description']);
        $date = $_POST['created_at'];
        $due_date = $_POST['due_date'];
        
        $photo_path = "NULL";
        if (!empty($_FILES["photo"]["name"])) {
            $filename = time() . "_" . basename($_FILES["photo"]["name"]);
            if (move_uploaded_file($_FILES["photo"]["tmp_name"], $target_dir . $filename)) {
                $photo_path = "'$filename'";
            }
        }

        $sql = "INSERT INTO patrol_findings (category_id, location_id, finding_type, pic_section_id, patrol_pic, problem_description, status, due_date, created_at, photo) 
                VALUES ($cat_id, $loc_id, '$finding_type', $sec_id, '$patrol_pic', '$problem', 'Open', '$due_date', '$date', $photo_path)";
                
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Berhasil! Temuan Patrol telah dilaporkan.'); window.location.href='index.php';</script>";
        } else {
            echo "<script>alert('Gagal menyimpan Temuan!');</script>";
        }

    } elseif ($report_type === 'kaizen') {
        // --- 2. PROSES INPUT KAIZEN / IMPROVEMENT ---
        $source = mysqli_real_escape_string($conn, $_POST['source']);
        $title = mysqli_real_escape_string($conn, $_POST['title']);
        $sec_id = intval($_POST['kaizen_section_id']);
        $cond_before = mysqli_real_escape_string($conn, $_POST['condition_before']);
        $cond_after = mysqli_real_escape_string($conn, $_POST['condition_after']);
        $date = $_POST['kaizen_date'];
        $status = $_POST['kaizen_status'];
        $closed_date = ($status === 'Closed') ? "'$date'" : "NULL"; // Jika langsung close, set tanggal close hari ini

        // Upload Foto Before
        $photo_before_path = "NULL";
        if (!empty($_FILES["photo_before"]["name"])) {
            $fn_before = "B_" . time() . "_" . basename($_FILES["photo_before"]["name"]);
            if (move_uploaded_file($_FILES["photo_before"]["tmp_name"], $target_dir . $fn_before)) {
                $photo_before_path = "'$fn_before'";
            }
        }

        // Upload Foto After
        $photo_after_path = "NULL";
        if (!empty($_FILES["photo_after"]["name"])) {
            $fn_after = "A_" . time() . "_" . basename($_FILES["photo_after"]["name"]);
            if (move_uploaded_file($_FILES["photo_after"]["tmp_name"], $target_dir . $fn_after)) {
                $photo_after_path = "'$fn_after'";
            }
        }

        $sql = "INSERT INTO other_kaizens (source, title, condition_before, photo_before, condition_after, photo_after, pic_section_id, status, created_at, closed_at) 
                VALUES ('$source', '$title', '$cond_before', $photo_before_path, '$cond_after', $photo_after_path, $sec_id, '$status', '$date', $closed_date)";
                
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Luar Biasa! Kaizen $source berhasil disimpan.'); window.location.href='index.php';</script>";
        } else {
            echo "<script>alert('Gagal menyimpan Kaizen: ".mysqli_error($conn)."');</script>";
        }
    }
}

// --- AMBIL DATA MASTER UNTUK DROPDOWN ---
$categories = mysqli_query($conn, "SELECT * FROM patrol_categories ORDER BY name ASC");
$locations = mysqli_query($conn, "SELECT * FROM locations ORDER BY name ASC");
$sections = mysqli_query($conn, "SELECT * FROM sections ORDER BY name ASC");
$sections_kaizen = mysqli_query($conn, "SELECT * FROM sections ORDER BY name ASC"); // Copy untuk dropdown form kedua
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Temuan & Kaizen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .type-selector { display: none; }
        .type-label { cursor: pointer; border: 2px solid #e9ecef; transition: all 0.2s; }
        .type-selector:checked + .type-label { border-color: #0d6efd; background-color: #f8fbff; transform: scale(1.02); }
        .type-selector:checked + .type-label.kaizen-card { border-color: #198754; background-color: #f4fdf8; }
        .form-section { display: none; animation: fadeIn 0.5s; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
    <!-- Konfigurasi PWA -->
    <meta name="theme-color" content="#0d6efd">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icon-192.png">
</head>
<body class="bg-light pb-5">

    <div class="container mt-4" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Form Pelaporan Terpadu</h4>
            <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Batal</a>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-body p-4 text-center">
                <h5 class="fw-bold mb-3">Apa yang ingin Anda laporkan hari ini?</h5>
                
                <!-- TOMBOL PEMILIHAN FORM -->
                <div class="row g-3 justify-content-center">
                    <div class="col-md-5">
                        <input type="radio" name="form_chooser" id="choose_temuan" class="type-selector" onchange="toggleForm('temuan')">
                        <label for="choose_temuan" class="type-label card h-100 rounded-4">
                            <div class="card-body py-4">
                                <i class="fa-solid fa-triangle-exclamation fs-1 text-danger mb-2"></i>
                                <h6 class="fw-bold text-dark">Temuan Patrol</h6>
                                <small class="text-muted">Lapor masalah, bahaya, atau abnormality</small>
                            </div>
                        </label>
                    </div>
                    <div class="col-md-5">
                        <input type="radio" name="form_chooser" id="choose_kaizen" class="type-selector" onchange="toggleForm('kaizen')">
                        <label for="choose_kaizen" class="type-label kaizen-card card h-100 rounded-4">
                            <div class="card-body py-4">
                                <i class="fa-solid fa-lightbulb fs-1 text-success mb-2"></i>
                                <h6 class="fw-bold text-dark">Kaizen / Improvement</h6>
                                <small class="text-muted">Input SS, RBS, SGA, atau Internal Dept</small>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- FORM 1: TEMUAN PATROL -->
        <!-- ============================================== -->
        <div id="formTemuan" class="form-section card border-0 shadow-sm rounded-4 border-top border-danger border-4">
            <div class="card-body p-4">
                <h5 class="fw-bold text-danger mb-4"><i class="fa-solid fa-triangle-exclamation me-2"></i> Form Temuan Patrol</h5>
                <form action="add.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="report_type" value="temuan">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tanggal Temuan</label>
                            <input type="date" name="created_at" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Due Date (Target Selesai)</label>
                            <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Jenis Patrol (Sumber)</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <?php while($c = mysqli_fetch_assoc($categories)) { echo "<option value='{$c['id']}'>{$c['name']}</option>"; } ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tipe Temuan</label>
                            <select name="finding_type" class="form-select" required>
                                <option value="Safety">Safety</option>
                                <option value="Environment">Environment</option>
                                <option value="Quality">Quality</option>
                                <option value="Productivity">Productivity</option>
                                <option value="5S & 2S3T">5S & 2S3T</option>
                                <option value="Muda">Muda</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Lokasi / Area</label>
                            <select name="location_id" class="form-select" required>
                                <option value="">-- Pilih Lokasi --</option>
                                <?php while($l = mysqli_fetch_assoc($locations)) { echo "<option value='{$l['id']}'>{$l['name']}</option>"; } ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Seksi PIC (Tanggung Jawab)</label>
                            <select name="pic_section_id" class="form-select" required>
                                <option value="">-- Pilih PIC --</option>
                                <?php while($s = mysqli_fetch_assoc($sections)) { echo "<option value='{$s['id']}'>{$s['name']}</option>"; } ?>
                            </select>
                        </div>
                        <!-- INPUT PIC PATROL (AUTO-FILL DARI SESSION) -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Nama Penemu / PIC Patrol <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input type="text" name="patrol_pic" class="form-control border-primary" 
                                   placeholder="Kosongkan jika PD Patrol" 
                                   value="<?= isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '' ?>">
                            <div class="form-text text-primary" style="font-size: 11px;">
                                <i class="fa-solid fa-circle-info me-1"></i> Otomatis terisi nama Anda. Hapus/ubah jika mewakili orang lain.
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Masalah</label>
                            <textarea name="problem_description" class="form-control" rows="3" required placeholder="Jelaskan detail masalah yang ditemukan..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Foto Temuan (Opsional)</label>
                            <input type="file" name="photo" class="form-control" accept="image/*" capture="environment">
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    <button type="submit" class="btn btn-danger fw-bold px-4 py-2 w-100"><i class="fa-solid fa-paper-plane me-1"></i> Simpan Laporan Temuan</button>
                </form>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- FORM 2: KAIZEN / IMPROVEMENT -->
        <!-- ============================================== -->
        <div id="formKaizen" class="form-section card border-0 shadow-sm rounded-4 border-top border-success border-4">
            <div class="card-body p-4">
                <h5 class="fw-bold text-success mb-4"><i class="fa-solid fa-lightbulb me-2"></i> Form Registrasi Kaizen</h5>
                <form action="add.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="report_type" value="kaizen">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Sumber Inisiatif</label>
                            <select name="source" class="form-select border-success" required>
                                <option value="">-- Pilih Sumber --</option>
                                <option value="Suggestion Scheme">Suggestion Scheme (SS)</option>
                                <option value="Internal Improvement">Internal Dept Improvement</option>
                                <option value="RBS">Request By Section (RBS)</option>
                                <option value="SGA">Small Group Activity (SGA)</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tanggal Dibuat</label>
                            <input type="date" name="kaizen_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Judul / Tema Kaizen</label>
                            <input type="text" name="title" class="form-control" placeholder="Contoh: Modifikasi Jalur Pipa Coolant Mesin V8" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Seksi Pelaksana</label>
                            <select name="kaizen_section_id" class="form-select" required>
                                <option value="">-- Pilih Seksi --</option>
                                <?php while($sk = mysqli_fetch_assoc($sections_kaizen)) { echo "<option value='{$sk['id']}'>{$sk['name']}</option>"; } ?>
                            </select>
                        </div>

                        <!-- AREA BEFORE -->
                        <div class="col-md-6 mt-4">
                            <div class="p-3 bg-danger bg-opacity-10 border border-danger border-opacity-25 rounded-3 h-100">
                                <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-times-circle me-1"></i> Kondisi BEFORE (Sebelum)</h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Deskripsi</label>
                                    <textarea name="condition_before" class="form-control form-control-sm" rows="3" required placeholder="Jelaskan kondisi awal yang buruk/muda..."></textarea>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">Foto Before (Opsional)</label>
                                    <input type="file" name="photo_before" class="form-control form-control-sm" accept="image/*">
                                </div>
                            </div>
                        </div>

                        <!-- AREA AFTER -->
                        <div class="col-md-6 mt-4">
                            <div class="p-3 bg-success bg-opacity-10 border border-success border-opacity-25 rounded-3 h-100">
                                <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-check-circle me-1"></i> Kondisi AFTER (Sesudah)</h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Deskripsi Perbaikan</label>
                                    <textarea name="condition_after" class="form-control form-control-sm" rows="3" placeholder="Jelaskan apa yang dirubah/diperbaiki..."></textarea>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold">Foto After (Opsional)</label>
                                    <input type="file" name="photo_after" class="form-control form-control-sm" accept="image/*">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <label class="form-label fw-bold">Status Kaizen Saat Ini</label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kaizen_status" value="Closed" id="stClosed" checked>
                                    <label class="form-check-label fw-semibold text-success" for="stClosed">Closed (Sudah Selesai Diimplementasikan)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="kaizen_status" value="Open" id="stOpen">
                                    <label class="form-check-label fw-semibold text-danger" for="stOpen">Open (Masih Dalam Proses/Perencanaan)</label>
                                </div>
                            </div>
                        </div>

                    </div>
                    
                    <hr class="my-4">
                    <button type="submit" class="btn btn-success fw-bold px-4 py-2 w-100"><i class="fa-solid fa-seedling me-1"></i> Simpan Kaizen Baru</button>
                </form>
            </div>
        </div>

    </div>

    <!-- SCRIPT LOGIKA FORM TOGGLE -->
    <script>
        function toggleForm(type) {
            const fTemuan = document.getElementById('formTemuan');
            const fKaizen = document.getElementById('formKaizen');
            
            if(type === 'temuan') {
                fTemuan.style.display = 'block';
                fKaizen.style.display = 'none';
            } else if (type === 'kaizen') {
                fTemuan.style.display = 'none';
                fKaizen.style.display = 'block';
            }
        }
    </script>
</body>
</html>