<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

$today = date('Y-m-d');

// ==========================================
// 1. KAMUS WARNA (SINKRON TABEL & GRAFIK)
// ==========================================
$type_colors = [
    'Safety' => '#dc3545',       // Merah
    'Environment' => '#198754',  // Hijau
    'Quality' => '#0d6efd',      // Biru
    'Productivity' => '#ffc107', // Kuning
    '5S & 2S3T' => '#6f42c1',    // Ungu
    'Muda' => '#fd7e14',         // Oranye
    'Lainnya' => '#6c757d'       // Abu-abu
];

$patrol_colors = [
    '123 Patrol' => '#0dcaf0',   // Cyan
    'PD Patrol' => '#e83e8c', // Pink/Magenta
    'Cross Patrol' => '#212529',    // Hitam/Gelap
    'Management Patrol' => '#6610f2' // Nila
];

// ==========================================
// 2. LOGIKA FILTER & SORTING (UNTUK TABEL)
// ==========================================
$where_clauses = ["1=1"];

if (!empty($_GET['category_id'])) $where_clauses[] = "f.category_id = " . intval($_GET['category_id']);
if (!empty($_GET['location_id'])) $where_clauses[] = "f.location_id = " . intval($_GET['location_id']);
if (!empty($_GET['finding_type'])) $where_clauses[] = "f.finding_type = '" . mysqli_real_escape_string($conn, $_GET['finding_type']) . "'";

// LOGIKA BARU UNTUK FILTER STATUS OVERDUE
if (!empty($_GET['status'])) {
    if ($_GET['status'] == 'Overdue') {
        $where_clauses[] = "f.status = 'Open' AND f.due_date < '$today'";
    } else {
        $where_clauses[] = "f.status = '" . mysqli_real_escape_string($conn, $_GET['status']) . "'";
    }
}

$sort_sql = "f.created_at DESC";
$selected_sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
switch ($selected_sort) {
    case 'newest': $sort_sql = "f.created_at DESC"; break;
    case 'oldest': $sort_sql = "f.created_at ASC"; break;
    case 'due_closest': $sort_sql = "f.due_date ASC"; break;
    case 'due_farthest': $sort_sql = "f.due_date DESC"; break;
    // LOGIKA BARU UNTUK SORTING OVERDUE TERATAS
    case 'overdue_first': $sort_sql = "CASE WHEN f.status = 'Open' AND f.due_date < '$today' THEN 0 ELSE 1 END ASC, f.due_date ASC"; break;
}

$where_query = implode(" AND ", $where_clauses);

// ==========================================
// 3. QUERY DATA TABEL & MASTER DROPDOWN
// ==========================================
$sql_table = "SELECT f.*, c.name as category_name, l.name as location_name, s.name as section_name 
              FROM patrol_findings f 
              LEFT JOIN patrol_categories c ON f.category_id = c.id
              LEFT JOIN locations l ON f.location_id = l.id
              LEFT JOIN sections s ON f.pic_section_id = s.id
              WHERE $where_query
              ORDER BY $sort_sql";
$findings = mysqli_query($conn, $sql_table);

$cats = mysqli_query($conn, "SELECT * FROM patrol_categories ORDER BY name ASC");
$locs = mysqli_query($conn, "SELECT * FROM locations ORDER BY name ASC");
$finding_types = ['Safety', 'Environment', 'Quality', 'Productivity', '5S & 2S3T', 'Muda', 'Lainnya'];

// ==========================================
// 4. QUERY DATA KPI & GRAFIK DASHBOARD
// ==========================================
$total_open = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM patrol_findings WHERE status='Open'"))['total'];
$total_closed = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM patrol_findings WHERE status='Closed'"))['total'];
$total_all = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM patrol_findings"))['total'];

// Data Grafik 1: PIC Seksi
$chart_sec_res = mysqli_query($conn, "SELECT s.name, COUNT(f.id) as total FROM patrol_findings f JOIN sections s ON f.pic_section_id = s.id GROUP BY s.id");
$chart_sec_labels = []; $chart_sec_data = [];
while($r = mysqli_fetch_assoc($chart_sec_res)) { $chart_sec_labels[] = $r['name']; $chart_sec_data[] = $r['total']; }

// Data Grafik 2: Jenis Patrol
$chart_cat_res = mysqli_query($conn, "SELECT c.name, COUNT(f.id) as total FROM patrol_findings f JOIN patrol_categories c ON f.category_id = c.id GROUP BY c.id");
$chart_cat_labels = []; $chart_cat_data = [];
while($r = mysqli_fetch_assoc($chart_cat_res)) { $chart_cat_labels[] = $r['name']; $chart_cat_data[] = $r['total']; }

// Data Grafik 3: Kategori Jenis Temuan
$chart_type_res = mysqli_query($conn, "SELECT IFNULL(NULLIF(finding_type, ''), 'Lainnya') as name, COUNT(id) as total FROM patrol_findings GROUP BY finding_type");
$chart_type_labels = []; $chart_type_data = [];
while($r = mysqli_fetch_assoc($chart_type_res)) { $chart_type_labels[] = $r['name']; $chart_type_data[] = $r['total']; }
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Patrol - Sumitomo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .custom-badge { color: white; padding: 0.35em 0.65em; border-radius: 4px; font-weight: 600; font-size: 0.75em; }
    </style>
    <!-- Konfigurasi PWA -->
    <meta name="theme-color" content="#0d6efd">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icon-192.png">
</head>
<body class="bg-light pb-5">

    <div class="container-fluid mt-4 px-4">
        
        <!-- HEADER (VERSI RESPONSIVE MOBILE) -->
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center mb-4 pb-3 border-bottom gap-3">
            <div class="w-100">
                <h3 class="fw-bold text-dark mb-1" style="font-size: 1.5rem;">
                    <i class="fa-solid fa-industry text-primary me-2"></i> Section Improvement 
                    <span class="text-muted fw-normal ms-1 ms-md-2 border-start border-2 ps-2" style="font-size: 1rem;">改善部門</span>
                </h3>
                <p class="text-muted mb-0">Selamat datang, <b><?= isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin'; ?></b> <span class="ms-1">| ようこそ</span></p>
            </div>
            
            <!-- Kumpulan Tombol Pindah ke Bawah di HP -->
            <div class="d-flex flex-wrap gap-2 w-100 justify-content-start justify-content-lg-end">
                <a href="mfa_dashboard.php" class="btn fw-bold shadow-sm text-white flex-grow-1 flex-lg-grow-0" style="background-color: #6f42c1; font-size: 13px;" title="Monozukuri Fundamental Assessment">
                    <i class="fa-solid fa-ranking-star me-1 text-warning"></i> Audit MFA
                </a>
                <a href="dept_dashboard.php" class="btn btn-dark fw-bold shadow-sm text-white border border-secondary flex-grow-1 flex-lg-grow-0" style="font-size: 13px;">
                    <i class="fa-solid fa-tower-observation me-1 text-warning"></i> Control Tower
                </a>
                <a href="statistik.php" class="btn btn-info fw-bold shadow-sm text-white flex-grow-1 flex-lg-grow-0" style="font-size: 13px;">
                    <i class="fa-solid fa-chart-line me-1"></i> Statistik
                </a>
                <a href="add.php" class="btn btn-primary fw-bold shadow-sm flex-grow-1 flex-lg-grow-0" style="font-size: 13px;">
                    <i class="fa-solid fa-plus me-1"></i> Laporan Baru
                </a>
                <a href="logout.php" class="btn btn-danger shadow-sm flex-shrink-0" title="Logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </a>
            </div>
        </div>

        <!-- KPI CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-white border-start border-primary border-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small fw-bold text-uppercase">Total Temuan <span class="fw-normal opacity-75 ms-1">(総発見数)</span></div>
                        <h3 class="fw-bold mb-0 text-dark"><?= $total_all; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-white border-start border-warning border-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small fw-bold text-uppercase">Status Open <span class="fw-normal opacity-75 ms-1">(未対応)</span></div>
                        <h3 class="fw-bold mb-0 text-warning"><?= $total_open; ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm bg-white border-start border-success border-4 h-100">
                    <div class="card-body">
                        <div class="text-muted small fw-bold text-uppercase">Status Closed <span class="fw-normal opacity-75 ms-1">(完了)</span></div>
                        <h3 class="fw-bold mb-0 text-success"><?= $total_closed; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3 GRAFIK DASHBOARD -->
        <div class="row g-3 mb-4">
            <div class="col-lg-4 col-md-12">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="fw-bold text-muted text-uppercase mb-3" style="font-size: 12px;">
                            <i class="fa-solid fa-chart-column text-primary me-2"></i>Temuan per PIC Section
                            <span class="d-block fw-normal text-secondary mt-1" style="font-size: 10px; letter-spacing: 1px;">部門別発見数</span>
                        </h6>
                        <div style="height: 220px; width: 100%;"><canvas id="sectionChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="fw-bold text-muted text-uppercase mb-3" style="font-size: 12px;">
                            <i class="fa-solid fa-shield-halved text-info me-2"></i>Temuan per Jenis Patrol
                            <span class="d-block fw-normal text-secondary mt-1" style="font-size: 10px; letter-spacing: 1px;">巡回種類別</span>
                        </h6>
                        <div style="height: 220px; width: 100%;"><canvas id="categoryChart"></canvas></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h6 class="fw-bold text-muted text-uppercase mb-3" style="font-size: 12px;">
                            <i class="fa-solid fa-tags text-warning me-2"></i>Kategori Jenis Temuan
                            <span class="d-block fw-normal text-secondary mt-1" style="font-size: 10px; letter-spacing: 1px;">発見カテゴリー</span>
                        </h6>
                        <div style="height: 220px; width: 100%;"><canvas id="findingTypeChart"></canvas></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOTAK PENCARIAN & FILTER CANGGIH -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-3 px-4">
                <h6 class="fw-bold text-secondary mb-0"><i class="fa-solid fa-filter me-2"></i> Smart Filter & Sort <span class="fw-normal ms-2 border-start ps-2">検索条件</span></h6>
            </div>
            <div class="card-body px-4 pb-4 pt-2">
                <form method="GET" action="index.php" class="row g-3 align-items-end">
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Status</label>
                        <select name="status" class="form-select border-secondary border-opacity-25 shadow-sm">
                            <option value="">Semua</option>
                            <option value="Open" <?= (isset($_GET['status']) && $_GET['status'] == 'Open') ? 'selected' : ''; ?>>Open</option>
                            <option value="Closed" <?= (isset($_GET['status']) && $_GET['status'] == 'Closed') ? 'selected' : ''; ?>>Closed</option>
                            <!-- OPSI OVERDUE BARU -->
                            <option value="Overdue" <?= (isset($_GET['status']) && $_GET['status'] == 'Overdue') ? 'selected' : ''; ?> class="text-danger fw-bold">Overdue</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Jenis Patrol</label>
                        <select name="category_id" class="form-select border-secondary border-opacity-25 shadow-sm">
                            <option value="">Semua Jenis</option>
                            <?php while($c = mysqli_fetch_assoc($cats)) { 
                                $sel = (isset($_GET['category_id']) && $_GET['category_id'] == $c['id']) ? 'selected' : '';
                                echo "<option value='{$c['id']}' $sel>{$c['name']}</option>"; 
                            } ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Kategori Temuan</label>
                        <select name="finding_type" class="form-select border-secondary border-opacity-25 shadow-sm">
                            <option value="">Semua Kategori</option>
                            <?php foreach($finding_types as $ft) { 
                                $sel = (isset($_GET['finding_type']) && $_GET['finding_type'] == $ft) ? 'selected' : '';
                                echo "<option value='{$ft}' $sel>{$ft}</option>"; 
                            } ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Area / Mesin</label>
                        <select name="location_id" class="form-select border-secondary border-opacity-25 shadow-sm">
                            <option value="">Semua Lokasi</option>
                            <?php while($l = mysqli_fetch_assoc($locs)) { 
                                $sel = (isset($_GET['location_id']) && $_GET['location_id'] == $l['id']) ? 'selected' : '';
                                echo "<option value='{$l['id']}' $sel>{$l['name']}</option>"; 
                            } ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold text-muted mb-1">Urutkan</label>
                        <select name="sort" class="form-select border-secondary border-opacity-25 shadow-sm bg-light">
                            <option value="newest" <?= $selected_sort == 'newest' ? 'selected' : '' ?>>Report Terbaru</option>
                            <option value="oldest" <?= $selected_sort == 'oldest' ? 'selected' : '' ?>>Report Terlama</option>
                            <option value="due_closest" <?= $selected_sort == 'due_closest' ? 'selected' : '' ?>>Due Date Terdekat</option>
                            <option value="due_farthest" <?= $selected_sort == 'due_farthest' ? 'selected' : '' ?>>Due Date Terlama</option>
                            <!-- OPSI PRIORITAS OVERDUE BARU -->
                            <option value="overdue_first" <?= $selected_sort == 'overdue_first' ? 'selected' : '' ?> class="text-danger fw-bold">Prioritas Overdue</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary fw-bold shadow-sm w-100"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                        <a href="index.php" class="btn btn-outline-secondary shadow-sm" title="Reset Filter"><i class="fa-solid fa-rotate-right"></i></a>
                    </div>
                </form>
            </div>
        </div>

        <!-- TABEL DATA UTAMA -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="table-layout: fixed; min-width: 1000px;">
                        <thead class="table-dark text-uppercase align-middle" style="font-size: 11px; letter-spacing: 0.5px;">
                            <tr>
                                <th class="text-center py-3" style="width: 8%;">No<br><span class="text-secondary fw-normal" style="font-size: 11px;">番号</span></th>
                                <th style="width: 18%;">Detail Patrol<br><span class="text-secondary fw-normal" style="font-size: 11px;">巡回詳細</span></th>
                                <th style="width: 25%;">Temuan (Before)<br><span class="text-secondary fw-normal" style="font-size: 11px;">発見（改善前）</span></th>
                                <th style="width: 25%;">Tindakan (After)<br><span class="text-secondary fw-normal" style="font-size: 11px;">対策（改善後）</span></th>
                                <th style="width: 12%;">Timeline<br><span class="text-secondary fw-normal" style="font-size: 11px;">スケジュール</span></th>
                                <th class="text-center" style="width: 15%;">Status & Aksi<br><span class="text-secondary fw-normal" style="font-size: 11px;">状態・操作</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            if(mysqli_num_rows($findings) > 0) {
                                while($row = mysqli_fetch_assoc($findings)) { 
                                    $is_overdue = ($row['status'] == 'Open' && $row['due_date'] < $today);
                                    
                                    // Set warna Badge Sinkron
                                    $patrol_name = $row['category_name'];
                                    $p_color = isset($patrol_colors[$patrol_name]) ? $patrol_colors[$patrol_name] : '#6c757d';
                                    
                                    $type_name = $row['finding_type'] ? $row['finding_type'] : 'Lainnya';
                                    $t_color = isset($type_colors[$type_name]) ? $type_colors[$type_name] : '#6c757d';
                                    
                                    $is_kaizen_icon = $row['is_kaizen'] == 'Yes' ? '<i class="fa-solid fa-check text-success ms-1" title="Kaizen Resmi"></i>' : '';
                            ?>
                            <tr class="<?= $is_overdue ? 'table-danger bg-opacity-10' : ''; ?>">
                                <td class="text-center text-muted fw-bold"><?= $no++; ?></td>
                                
                                <!-- KOLOM 1: DETAIL PATROL -->
                                <td>
                                    <span class="custom-badge shadow-sm mb-1 d-inline-block" style="background-color: <?= $p_color ?>;"><?= htmlspecialchars($patrol_name); ?></span><br>
                                    <small class="fw-bold text-dark d-block text-truncate" title="<?= htmlspecialchars($row['location_name']); ?>">
                                        <i class="fa-solid fa-location-dot text-danger me-1"></i> <?= htmlspecialchars($row['location_name']); ?>
                                    </small>
                                    <small class="text-muted"><i class="fa-solid fa-user-gear text-secondary me-1"></i> <?= htmlspecialchars($row['section_name']); ?></small>
                                </td>

                                <!-- KOLOM 2: TEMUAN & BUKTI -->
                                <td>
                                    <div class="d-flex gap-2 align-items-start">
                                        <?php if(!empty($row['photo'])) { ?>
                                            <a href="uploads/<?= $row['photo']; ?>" target="_blank" class="flex-shrink-0">
                                                <img src="uploads/<?= $row['photo']; ?>" width="55" height="55" class="rounded object-fit-cover border shadow-sm">
                                            </a>
                                        <?php } ?>
                                        <div class="w-100">
                                            <span class="custom-badge shadow-sm mb-1 d-inline-block" style="background-color: <?= $t_color ?>; color: <?= $type_name == 'Productivity' ? '#000' : '#fff' ?>;">
                                                <i class="fa-solid fa-tag"></i> <?= htmlspecialchars($type_name); ?>
                                            </span>
                                            <div class="text-wrap" style="font-size: 12px; line-height: 1.4; max-height: 60px; overflow-y: auto;">
                                                <?= htmlspecialchars($row['problem_description']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- KOLOM 3: TINDAKAN & HASIL -->
                                <td>
                                    <?php if($row['status'] == 'Closed' || !empty($row['countermeasure'])) { ?>
                                        <div class="d-flex gap-2 align-items-start">
                                            <?php if(!empty($row['picture_after_improved'])) { ?>
                                                <a href="uploads/<?= $row['picture_after_improved']; ?>" target="_blank" class="flex-shrink-0">
                                                    <img src="uploads/<?= $row['picture_after_improved']; ?>" width="55" height="55" class="rounded border border-success border-2 shadow-sm">
                                                </a>
                                            <?php } ?>
                                            <div class="text-success fw-semibold text-wrap" style="font-size: 12px; line-height: 1.4; max-height: 80px; overflow-y: auto;">
                                                <?= htmlspecialchars($row['countermeasure']); ?>
                                            </div>
                                        </div>
                                    <?php } else { ?>
                                        <span class="text-muted fst-italic" style="font-size: 11px;"><i class="fa-solid fa-clock text-warning"></i> Menunggu tindakan...</span>
                                    <?php } ?>
                                </td>

                                <!-- KOLOM 4: TIMELINE -->
                                <td style="font-size: 11px;">
                                    <div class="text-muted mb-1"><span class="fw-bold">Report:</span><br><?= date('d M Y', strtotime($row['created_at'])); ?></div>
                                    <div class="<?= $is_overdue ? 'text-danger fw-bold' : 'text-dark' ?> mb-1">
                                        <span class="fw-bold">Due Date:</span><br><?= date('d M Y', strtotime($row['due_date'])); ?>
                                    </div>
                                    <?php if($row['finish_date']) { ?>
                                        <div class="text-success mb-1"><span class="fw-bold">Finish:</span><br><?= date('d M Y', strtotime($row['finish_date'])); ?></div>
                                    <?php } ?>
                                </td>

                                <!-- KOLOM 5: STATUS & AKSI -->
                                <td class="text-center">
                                    <div class="mb-2">
                                        <?php if($row['status'] == 'Closed') { ?>
                                            <span class="badge bg-success shadow-sm w-100 py-2"><i class="fa-solid fa-check-circle me-1"></i> CLOSED <?= $is_kaizen_icon ?></span>
                                        <?php } else { ?>
                                            <span class="badge <?= $is_overdue ? 'bg-danger' : 'bg-warning text-dark'; ?> shadow-sm w-100 py-2">
                                                <?= $is_overdue ? '<i class="fa-solid fa-triangle-exclamation me-1"></i> OVERDUE' : '<i class="fa-solid fa-hourglass-half me-1"></i> OPEN' ?>
                                            </span>
                                        <?php } ?>
                                    </div>
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="view.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-info px-2" title="Lihat Detail"><i class="fa-solid fa-eye"></i></a>
                                        <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-primary px-2" title="Edit Data"><i class="fa-solid fa-pen"></i></a>
                                        <?php if($row['status'] == 'Open') { ?>
                                            <a href="finish.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-success px-2" title="Input Countermeasure & Selesaikan"><i class="fa-solid fa-check"></i></a>
                                        <?php } ?>
                                        <a href="delete.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-outline-danger px-2" title="Hapus Data Permanen" onclick="return confirm('PENTING: Yakin ingin menghapus data ini?');"><i class="fa-solid fa-trash-can"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php } } else { ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fa-solid fa-folder-open fs-3 mb-2 d-block"></i> Belum ada data yang cocok dengan filter.</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- SCRIPT CHART.JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Tangkap Kamus Warna dari PHP
        const mapTypeColors = <?= json_encode($type_colors); ?>;
        const mapPatrolColors = <?= json_encode($patrol_colors); ?>;

        // 1. Chart PIC Seksi
        new Chart(document.getElementById('sectionChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($chart_sec_labels); ?>,
                datasets: [{
                    data: <?= json_encode($chart_sec_data); ?>,
                    backgroundColor: 'rgba(13, 110, 253, 0.75)',
                    borderRadius: 4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
        });

        // 2. Chart Jenis Patrol (Sinkron Warna)
        const catLabels = <?= json_encode($chart_cat_labels); ?>;
        const catColors = catLabels.map(label => mapPatrolColors[label] || '#6c757d');
        
        new Chart(document.getElementById('categoryChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{ data: <?= json_encode($chart_cat_data); ?>, backgroundColor: catColors, borderWidth: 1 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { boxWidth: 10 } } }, cutout: '55%' }
        });

        // 3. Chart Kategori Temuan (Sinkron Warna)
        const typeLabels = <?= json_encode($chart_type_labels); ?>;
        const typeBgColors = typeLabels.map(label => mapTypeColors[label] || '#6c757d');

        new Chart(document.getElementById('findingTypeChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: typeLabels,
                datasets: [{ data: <?= json_encode($chart_type_data); ?>, backgroundColor: typeBgColors, borderWidth: 1 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'right', labels: { boxWidth: 10 } } }, cutout: '55%' }
        });
    </script>
</body>
</html>