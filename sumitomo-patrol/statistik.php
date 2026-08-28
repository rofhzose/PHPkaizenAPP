<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php';

// ==========================================
// 1. PENGATURAN TAHUN & WARNA
// ==========================================
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

$years_query = mysqli_query($conn, "SELECT DISTINCT YEAR(created_at) as tahun FROM patrol_findings ORDER BY tahun DESC");
$available_years = [];
while($y = mysqli_fetch_assoc($years_query)) {
    if($y['tahun']) $available_years[] = $y['tahun'];
}
if(empty($available_years)) $available_years[] = date('Y');

$colors = ['#0d6efd', '#dc3545', '#198754', '#ffc107', '#6f42c1', '#fd7e14', '#20c997', '#d63384', '#0dcaf0', '#343a40', '#6610f2', '#e83e8c', '#17a2b8', '#28a745', '#6c757d'];

// ==========================================
// 2. HITUNG DATA KPI CARDS
// ==========================================
// Total Temuan
$q_total = mysqli_query($conn, "SELECT COUNT(id) as total FROM patrol_findings WHERE YEAR(created_at) = $selected_year");
$total_findings = mysqli_fetch_assoc($q_total)['total'] ?? 0;

// Titik Temuan Terbanyak (Seksi)
$q_top_sec = mysqli_query($conn, "SELECT s.name, COUNT(f.id) as total FROM patrol_findings f JOIN sections s ON f.pic_section_id = s.id WHERE YEAR(f.created_at) = $selected_year GROUP BY s.id ORDER BY total DESC LIMIT 1");
$top_section = mysqli_fetch_assoc($q_top_sec);
$top_sec_name = $top_section ? $top_section['name'] : 'Belum Ada';
$top_sec_total = $top_section ? $top_section['total'] : 0;

// Temuan Closed & Open
$q_status = mysqli_query($conn, "SELECT status, COUNT(id) as total FROM patrol_findings WHERE YEAR(created_at) = $selected_year GROUP BY status");
$tot_open = 0; $tot_closed = 0;
while($row = mysqli_fetch_assoc($q_status)) {
    if($row['status'] == 'Open') $tot_open = $row['total'];
    if($row['status'] == 'Closed') $tot_closed = $row['total'];
}
$pct_closed = $total_findings > 0 ? round(($tot_closed / $total_findings) * 100, 1) : 0;
$pct_open = $total_findings > 0 ? round(($tot_open / $total_findings) * 100, 1) : 0;

// Performa Close (Rata-rata hari & Persentase Tepat Waktu)
$q_time = mysqli_query($conn, "SELECT AVG(DATEDIFF(finish_date, DATE(created_at))) as avg_days, SUM(CASE WHEN finish_date <= due_date THEN 1 ELSE 0 END) as on_time FROM patrol_findings WHERE status = 'Closed' AND finish_date IS NOT NULL AND YEAR(created_at) = $selected_year");
$time_data = mysqli_fetch_assoc($q_time);
$avg_days = $time_data['avg_days'] !== null ? round($time_data['avg_days'], 1) : 0;
$on_time = $time_data['on_time'] ? $time_data['on_time'] : 0;
$pct_on_time = $tot_closed > 0 ? round(($on_time / $tot_closed) * 100, 1) : 0;

// Tren Jenis Temuan Terbanyak
$q_top_type = mysqli_query($conn, "SELECT IFNULL(NULLIF(finding_type, ''), 'Lainnya') as type, COUNT(id) as total FROM patrol_findings WHERE YEAR(created_at) = $selected_year GROUP BY finding_type ORDER BY total DESC LIMIT 1");
$top_type = mysqli_fetch_assoc($q_top_type);
$top_type_name = $top_type ? $top_type['type'] : 'Belum Ada';
$top_type_total = $top_type ? $top_type['total'] : 0;

// ==========================================
// 3. QUERY DATA UNTUK GRAFIK (WOW DASHBOARD)
// ==========================================

// Daftar Kategori Jenis Temuan & Palet Warnanya
$types_list = ['Safety', 'Environment', 'Quality', 'Productivity', '5S & 2S3T', 'Muda', 'Lainnya'];
$types_colors = [
    'Safety' => '#dc3545',       // Merah
    'Environment' => '#198754',  // Hijau
    'Quality' => '#0d6efd',      // Biru
    'Productivity' => '#ffc107', // Kuning
    '5S & 2S3T' => '#6f42c1',    // Ungu
    'Muda' => '#fd7e14',         // Oranye
    'Lainnya' => '#6c757d'       // Abu-abu
];

// --- CHART 1: STACKED BAR (SECTION VS JENIS TEMUAN) ---
$sec_labels_q = mysqli_query($conn, "SELECT DISTINCT s.name FROM patrol_findings f JOIN sections s ON f.pic_section_id = s.id WHERE YEAR(f.created_at) = $selected_year ORDER BY s.name ASC");
$c1_labels = [];
while($r = mysqli_fetch_assoc($sec_labels_q)) $c1_labels[] = $r['name'];

$c1_data = [];
foreach($types_list as $t) $c1_data[$t] = array_fill(0, count($c1_labels), 0);

$q_c1 = mysqli_query($conn, "SELECT s.name as section, IFNULL(NULLIF(f.finding_type, ''), 'Lainnya') as type, COUNT(f.id) as total FROM patrol_findings f JOIN sections s ON f.pic_section_id = s.id WHERE YEAR(f.created_at) = $selected_year GROUP BY s.id, type");
while($row = mysqli_fetch_assoc($q_c1)) {
    $idx = array_search($row['section'], $c1_labels);
    $type = in_array($row['type'], $types_list) ? $row['type'] : 'Lainnya';
    if($idx !== false) $c1_data[$type][$idx] = $row['total'];
}

// --- CHART 2: DOUGHNUT (KOMPOSISI JENIS TEMUAN) ---
$q_c2 = mysqli_query($conn, "SELECT IFNULL(NULLIF(finding_type, ''), 'Lainnya') as type, COUNT(id) as total FROM patrol_findings WHERE YEAR(created_at) = $selected_year GROUP BY type");
$c2_labels = []; $c2_data = []; $c2_bg = [];
while($row = mysqli_fetch_assoc($q_c2)) {
    $t = in_array($row['type'], $types_list) ? $row['type'] : 'Lainnya';
    $c2_labels[] = $t;
    $c2_data[] = $row['total'];
    $c2_bg[] = $types_colors[$t];
}

// --- LIST 1: RANKING SUMBER LAPORAN (JENIS PATROL) ---
$rank_patrol = mysqli_query($conn, "SELECT c.name, COUNT(f.id) as total FROM patrol_findings f JOIN patrol_categories c ON f.category_id = c.id WHERE YEAR(f.created_at) = $selected_year GROUP BY c.id ORDER BY total DESC LIMIT 5");

// --- LIST 2: RANKING DOMINASI SECTION ---
$rank_section = mysqli_query($conn, "SELECT s.name, COUNT(f.id) as total FROM patrol_findings f JOIN sections s ON f.pic_section_id = s.id WHERE YEAR(f.created_at) = $selected_year GROUP BY s.id ORDER BY total DESC LIMIT 5");

// --- CHART 3: HORIZONTAL STACKED BAR (JENIS PATROL VS JENIS TEMUAN) ---
$cat_labels_q = mysqli_query($conn, "SELECT DISTINCT c.name FROM patrol_findings f JOIN patrol_categories c ON f.category_id = c.id WHERE YEAR(f.created_at) = $selected_year ORDER BY COUNT(f.id) DESC");
$c3_labels = [];
while($r = mysqli_fetch_assoc($cat_labels_q)) $c3_labels[] = $r['name'];

$c3_data = [];
foreach($types_list as $t) $c3_data[$t] = array_fill(0, count($c3_labels), 0);

$q_c3 = mysqli_query($conn, "SELECT c.name as category, IFNULL(NULLIF(f.finding_type, ''), 'Lainnya') as type, COUNT(f.id) as total FROM patrol_findings f JOIN patrol_categories c ON f.category_id = c.id WHERE YEAR(f.created_at) = $selected_year GROUP BY c.id, type");
while($row = mysqli_fetch_assoc($q_c3)) {
    $idx = array_search($row['category'], $c3_labels);
    $type = in_array($row['type'], $types_list) ? $row['type'] : 'Lainnya';
    if($idx !== false) $c3_data[$type][$idx] = $row['total'];
}
?>
<!-- TUTUP TAG PHP SEBELUM MEMULAI HTML -->


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Statistik & Tren Patrol - Sumitomo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .list-group-item { font-size: 13px; }
        .rank-badge { width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-weight: bold; }
    </style>
</head>
<body class="bg-light pb-5">

    <div class="container-fluid mt-4 px-4">
        <!-- HEADER & TOMBOL KEMBALI -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold"><i class="fa-solid fa-chart-pie text-primary me-2"></i> Dashboard Analisis Performa Patrol</h4>
            <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Data</a>
        </div>

        <!-- FILTER TAHUN -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="statistik.php" class="d-flex align-items-center gap-3">
                    <label class="fw-bold mb-0">Pilih Tahun Analisis:</label>
                    <select name="year" class="form-select w-auto fw-bold text-primary">
                        <?php foreach($available_years as $y) { ?>
                            <option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php } ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Terapkan</button>
                </form>
            </div>
        </div>
        <!-- ========================================== -->
        <!-- EXECUTIVE SUMMARY KPI CARDS (8 KOTAK)      -->
        <!-- ========================================== -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-4">
            
            <!-- 1. Total Temuan -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-primary bg-opacity-10 border-start border-primary border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Total Temuan</h6>
                                <h3 class="fw-black text-primary mb-0"><?= $total_findings ?></h3>
                                <small class="text-muted" style="font-size: 11px;">Tahun Laporan: <b><?= $selected_year ?></b></small>
                            </div>
                            <div class="bg-primary text-white rounded p-3"><i class="fa-solid fa-file-contract fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Titik Temuan Terbanyak (Seksi) -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-secondary bg-opacity-10 border-start border-secondary border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Titik Terbanyak</h6>
                                <h3 class="fw-black text-dark mb-0"><?= $top_sec_total ?></h3>
                                <small class="text-muted" style="font-size: 11px;">Seksi: <b><?= $top_sec_name ?></b></small>
                            </div>
                            <div class="bg-secondary text-white rounded p-3"><i class="fa-solid fa-map-location-dot fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Temuan Closed -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-success bg-opacity-10 border-start border-success border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Telah Di-Close</h6>
                                <h3 class="fw-black text-success mb-0"><?= $tot_closed ?> <span class="fs-6 text-muted">(<?= $pct_closed ?>%)</span></h3>
                                <small class="text-muted" style="font-size: 11px;">Dari total temuan tahun <?= $selected_year ?></small>
                            </div>
                            <div class="bg-success text-white rounded p-3"><i class="fa-solid fa-check-double fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Temuan Open -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-danger bg-opacity-10 border-start border-danger border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Masih Open</h6>
                                <h3 class="fw-black text-danger mb-0"><?= $tot_open ?> <span class="fs-6 text-muted">(<?= $pct_open ?>%)</span></h3>
                                <small class="text-muted" style="font-size: 11px;">Menunggu tindakan perbaikan</small>
                            </div>
                            <div class="bg-danger text-white rounded p-3"><i class="fa-solid fa-triangle-exclamation fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Performa Waktu Close -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-info bg-opacity-10 border-start border-info border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Performa Close</h6>
                                <h3 class="fw-black text-info mb-0"><?= $pct_on_time ?>%</h3>
                                <small class="text-muted" style="font-size: 11px;">Tepat waktu. Rata-rata <b><?= $avg_days ?> Hari</b></small>
                            </div>
                            <div class="bg-info text-white rounded p-3"><i class="fa-solid fa-stopwatch fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. Tren Jenis Temuan Terbanyak -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-warning bg-opacity-10 border-start border-warning border-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Kategori Terbanyak</h6>
                                <h3 class="fw-black text-warning mb-0 text-dark"><?= $top_type_total ?></h3>
                                <small class="text-muted" style="font-size: 11px;">Kategori: <b><?= $top_type_name ?></b></small>
                            </div>
                            <div class="bg-warning text-dark rounded p-3"><i class="fa-solid fa-fire fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. Prediksi AI: Tren Naik -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-dark bg-opacity-10 border-start border-dark border-4 position-relative overflow-hidden">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center opacity-50">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Prediksi Tren Naik <i class="fa-solid fa-wand-magic-sparkles text-primary"></i></h6>
                                <h3 class="fw-black text-dark mb-0">-</h3>
                                <small class="text-muted" style="font-size: 11px;">Data sedang dikumpulkan AI...</small>
                            </div>
                            <div class="bg-dark text-white rounded p-3"><i class="fa-solid fa-arrow-trend-up fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 8. Prediksi AI: Tren Turun -->
            <div class="col">
                <div class="card border-0 shadow-sm h-100 bg-dark bg-opacity-10 border-start border-dark border-4 position-relative overflow-hidden">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center opacity-50">
                            <div>
                                <h6 class="text-muted fw-bold mb-1" style="font-size: 11px; text-transform: uppercase;">Prediksi Tren Turun <i class="fa-solid fa-wand-magic-sparkles text-primary"></i></h6>
                                <h3 class="fw-black text-dark mb-0">-</h3>
                                <small class="text-muted" style="font-size: 11px;">Data sedang dikumpulkan AI...</small>
                            </div>
                            <div class="bg-dark text-white rounded p-3"><i class="fa-solid fa-arrow-trend-down fs-4"></i></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <!-- ========================================== -->


        <!-- ========================================== -->
        <!-- AREA GRAFIK WOW BARU                       -->
        <!-- ========================================== -->
        
        <!-- BARIS 1: Stacked Bar Section & Doughnut Kategori -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3"><i class="fa-solid fa-chart-column text-primary me-2"></i> Komposisi Temuan per Seksi (Stacked by Kategori)</div>
                    <div class="card-body">
                        <canvas id="stackedSectionChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3"><i class="fa-solid fa-chart-pie text-danger me-2"></i> Rasio Kategori Temuan Global</div>
                    <div class="card-body d-flex justify-content-center align-items-center">
                        <canvas id="doughnutTypeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- BARIS 2: 2 Leaderboard & Horizontal Stacked Bar -->
        <div class="row g-4">
            
            <!-- LIST 1: RANKING SUMBER LAPORAN -->
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3"><i class="fa-solid fa-trophy text-warning me-2"></i> Top 5 Sumber Laporan</div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php $no=1; while($r = mysqli_fetch_assoc($rank_patrol)) { ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge <?= $no==1 ? 'bg-warning text-dark' : 'bg-light text-secondary border' ?> rounded-circle rank-badge"><?= $no ?></span>
                                    <span class="fw-semibold text-dark"><?= $r['name'] ?></span>
                                </div>
                                <span class="badge bg-primary rounded-pill"><?= $r['total'] ?></span>
                            </li>
                            <?php $no++; } ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- LIST 2: RANKING DOMINASI SECTION -->
            <div class="col-lg-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3"><i class="fa-solid fa-building-circle-exclamation text-danger me-2"></i> Top 5 Dominasi Seksi</div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            <?php $no=1; while($r = mysqli_fetch_assoc($rank_section)) { ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge <?= $no==1 ? 'bg-danger' : 'bg-light text-secondary border' ?> rounded-circle rank-badge"><?= $no ?></span>
                                    <span class="fw-semibold text-dark"><?= $r['name'] ?></span>
                                </div>
                                <span class="badge bg-danger rounded-pill"><?= $r['total'] ?></span>
                            </li>
                            <?php $no++; } ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- CHART 3: HORIZONTAL STACKED BAR -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-bold py-3"><i class="fa-solid fa-bars-staggered text-success me-2"></i> Analisis Jenis Patrol (Stacked by Kategori)</div>
                    <div class="card-body">
                        <canvas id="horizStackedChart" height="250"></canvas>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- SCRIPT RENDER GRAFIK CHART.JS -->
    <script>
        // Data Palet Warna dari PHP
        const colorsDict = <?= json_encode($types_colors) ?>;
        
        // Helper: Convert PHP array to Chart.js datasets
        function buildStackedDatasets(dataObject) {
            let datasets = [];
            for (const [type, dataArr] of Object.entries(dataObject)) {
                datasets.push({
                    label: type,
                    data: dataArr,
                    backgroundColor: colorsDict[type] || '#6c757d',
                    borderWidth: 1
                });
            }
            return datasets;
        }

        // 1. Stacked Bar Chart (Section vs Jenis Temuan)
        new Chart(document.getElementById('stackedSectionChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($c1_labels) ?>,
                datasets: buildStackedDatasets(<?= json_encode($c1_data) ?>)
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, ticks: { font: { size: 10 } } },
                    y: { stacked: true, beginAtZero: true }
                },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
            }
        });

        // 2. Doughnut Chart (Komposisi Kategori Jenis Temuan)
        new Chart(document.getElementById('doughnutTypeChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($c2_labels) ?>,
                datasets: [{
                    data: <?= json_encode($c2_data) ?>,
                    backgroundColor: <?= json_encode($c2_bg) ?>,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } }
            }
        });

        // 3. Horizontal Stacked Bar (Jenis Patrol vs Jenis Temuan)
        new Chart(document.getElementById('horizStackedChart'), {
            type: 'bar', // Pakai 'bar' tapi set indexAxis: 'y'
            data: {
                labels: <?= json_encode($c3_labels) ?>,
                datasets: buildStackedDatasets(<?= json_encode($c3_data) ?>)
            },
            options: {
                indexAxis: 'y', // Membuatnya Horizontal
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: { stacked: true, beginAtZero: true },
                    y: { stacked: true, ticks: { font: { size: 10 } } }
                },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } } }
            }
        });
    </script>
</body>
</html>