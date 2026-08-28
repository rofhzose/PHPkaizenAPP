<?php
session_start();
if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include 'config.php'; 

$target_global = 200;
// --- FILTER PERIODE BULAN & TAHUN ---
$selected_year = isset($_GET['year']) ? intval($_GET['year']) : intval(date('Y'));
$selected_month = isset($_GET['month']) ? intval($_GET['month']) : intval(date('n'));
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $selected_month, $selected_year);

// Ambil daftar tahun dari database
$years_query = mysqli_query($conn, "SELECT DISTINCT YEAR(created_at) as tahun FROM patrol_findings ORDER BY tahun DESC");
$available_years = [];
while($y = mysqli_fetch_assoc($years_query)) {
    if($y['tahun']) $available_years[] = $y['tahun'];
}
if(empty($available_years)) $available_years[] = date('Y');

// Array nama bulan untuk dropdown
$bulan_indo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];
// ------------------------------------

// --- FITUR FILTER KAIZEN (TRIAGE) ---
$is_view_all = isset($_GET['view_all']) ? true : false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['finding_id'])) {
    $finding_id = intval($_POST['finding_id']);
    $action = $_POST['action'];
    
    if ($action === 'approve') $status_kaizen = 'Yes';
    elseif ($action === 'reject') $status_kaizen = 'No';
    
    if (isset($status_kaizen)) {
        mysqli_query($conn, "UPDATE patrol_findings SET is_kaizen = '$status_kaizen' WHERE id = $finding_id");
        $redirect = (isset($_POST['is_view_all']) && $_POST['is_view_all'] == '1') ? "dept_dashboard.php?view_all=1" : "dept_dashboard.php";
        header("Location: " . $redirect);
        exit;
    }
}
// ------------------------------------

// 1. DATA UNTUK GRAFIK KUMULATIF HARIAN
$labels_days = range(1, $days_in_month);
$actual_skt_daily = array_fill(1, $days_in_month, 0);
$actual_200_daily = array_fill(1, $days_in_month, 0);

// Ambil Data SKT (Dari Patrol Finding yang status Closed)
$q_skt = mysqli_query($conn, "SELECT DAY(finish_date) as d, COUNT(id) as total FROM patrol_findings WHERE is_kaizen = 'Yes' AND status = 'Closed' AND MONTH(finish_date) = $selected_month AND YEAR(finish_date) = $selected_year GROUP BY d");
while($r = mysqli_fetch_assoc($q_skt)) {
    if($r['d']) {
        $actual_skt_daily[$r['d']] = $r['total'];
        $actual_200_daily[$r['d']] += $r['total']; 
    }
}

// Ambil Data SS / Internal (Tabel Other Kaizens)
$q_other = mysqli_query($conn, "SELECT DAY(closed_at) as d, COUNT(id) as total FROM other_kaizens WHERE status = 'Closed' AND MONTH(closed_at) = $selected_month AND YEAR(closed_at) = $selected_year GROUP BY d");
while($r = mysqli_fetch_assoc($q_other)) {
    if($r['d']) $actual_200_daily[$r['d']] += $r['total'];
}

// Proses Kumulatif Harian 
$cum_skt = 0; $cum_200 = 0;
$chart_skt_actual = []; $chart_200_actual = [];

// Deteksi waktu Real-Time hari ini
$current_year = intval(date('Y'));
$current_month = intval(date('n'));
$current_day = intval(date('j'));

foreach($labels_days as $d) {
    // Jika melihat grafik bulan & tahun ini, hentikan garis Actual untuk tanggal besok dst.
    if ($selected_year === $current_year && $selected_month === $current_month && $d > $current_day) {
        $chart_skt_actual[] = null; // null memutus garis di Chart.js
        $chart_200_actual[] = null;
    } else {
        $cum_skt += $actual_skt_daily[$d];
        $cum_200 += $actual_200_daily[$d];
        $chart_skt_actual[] = $cum_skt;
        $chart_200_actual[] = $cum_200;
    }
}

// Garis Target Lurus (Linear)
$q_target_skt = mysqli_query($conn, "SELECT SUM(target_value) as t FROM kaizen_targets WHERE target_year = $selected_year AND target_month = $selected_month");
$target_skt_total = mysqli_fetch_assoc($q_target_skt)['t'] ?? 99;

$chart_skt_target = []; $chart_200_target = [];
for($i = 1; $i <= $days_in_month; $i++) {
    $chart_skt_target[] = round(($target_skt_total / $days_in_month) * $i);
    $chart_200_target[] = round(($target_global / $days_in_month) * $i);
}
// --- FITUR BARU: DATA PERFORMA KAIZEN DEPARTEMEN (OPEN BACKLOG VS CLOSED BULAN INI) ---
$q_dept_perf = mysqli_query($conn, "
    SELECT s.name as section_name,
           -- Total Outstanding Open (Akumulasi tunggakan sampai saat ini)
           SUM(CASE WHEN f.status = 'Open' AND f.is_kaizen = 'Yes' THEN 1 ELSE 0 END) as total_open,
           -- Total Closed KHUSUS di bulan & tahun yang dipilih
           SUM(CASE WHEN f.status = 'Closed' AND f.is_kaizen = 'Yes' AND MONTH(f.finish_date) = $selected_month AND YEAR(f.finish_date) = $selected_year THEN 1 ELSE 0 END) as total_closed
    FROM sections s
    LEFT JOIN patrol_findings f ON s.id = f.pic_section_id
    GROUP BY s.id
    HAVING total_open > 0 OR total_closed > 0
    ORDER BY total_open DESC, total_closed DESC
");

$dept_labels = []; $dept_open = []; $dept_closed = [];
while($r = mysqli_fetch_assoc($q_dept_perf)) {
    $dept_labels[] = $r['section_name'];
    $dept_open[] = $r['total_open'];
    $dept_closed[] = $r['total_closed'];
}
// --------------------------------------------------------------------------------------
// 2. DATA UNTUK DAFTAR TRIAGE
$limit_sql = $is_view_all ? "" : "LIMIT 5";
$q_pending = mysqli_query($conn, "SELECT f.*, s.name as section_name FROM patrol_findings f JOIN sections s ON f.pic_section_id = s.id WHERE f.is_kaizen = 'Pending' ORDER BY f.id DESC $limit_sql");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Improvement Control Tower</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Modern Scrollbar untuk tabel */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }
    </style>
    <!-- Konfigurasi PWA -->
    <meta name="theme-color" content="#0d6efd">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="icon-192.png">
</head>
<body class="bg-light pb-5">

    <div class="container-fluid mt-4 px-4">
        <!-- HEADER -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-tower-observation text-primary me-2"></i> Improvement Control Tower</h4>
                <small class="text-secondary fw-semibold">Digital Analytics & Genba Target</small>
            </div>
            <a href="index.php" class="btn btn-dark shadow-sm"><i class="fa-solid fa-house me-1"></i> Kembali ke Home</a>
        </div>
        <!-- FILTER BULAN & TAHUN -->
        <div class="card border-0 shadow-sm mb-4 rounded-4">
            <div class="card-body px-4 py-3">
                <form method="GET" action="dept_dashboard.php" class="row g-3 align-items-center">
                    
                    <div class="col-auto">
                        <label class="fw-bold mb-0 text-dark">
                            <i class="fa-solid fa-calendar-day text-primary me-2"></i>Periode Analisis:
                        </label>
                    </div>
                    
                    <div class="col-auto">
                        <select name="month" class="form-select fw-semibold text-primary border-primary border-opacity-50" style="min-width: 150px;">
                            <?php foreach($bulan_indo as $m_num => $m_name) { ?>
                                <option value="<?= $m_num ?>" <?= $selected_month == $m_num ? 'selected' : '' ?>>
                                    <?= $m_name ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    
                    <div class="col-auto">
                        <select name="year" class="form-select fw-semibold text-primary border-primary border-opacity-50">
                            <?php foreach($available_years as $y) { ?>
                                <option value="<?= $y ?>" <?= $selected_year == $y ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary fw-bold shadow-sm px-4">
                            <i class="fa-solid fa-magnifying-glass me-1"></i> Terapkan
                        </button>
                    </div>

                </form>
            </div>
        </div>
        <div class="row g-4 mb-4">
            <!-- CHART 1: 200 KAIZEN TARGET (CUMULATIVE) -->
            <div class="col-lg-6">
                <div class="card border-0 shadow h-100 rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Road to 200 Kaizen</h5>
                            <small class="text-muted fw-semibold">Pencapaian Akumulatif <?= date('M Y', mktime(0, 0, 0, $selected_month, 10, $selected_year)) ?></small>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 d-flex align-items-center justify-content-center" style="width:45px; height:45px;">
                            <i class="fa-solid fa-rocket fs-5"></i>
                        </div>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <canvas id="kaizen200Chart" height="280"></canvas>
                    </div>
                </div>
            </div>

            <!-- CHART 2: SKT IMPROVEMENT TARGET (CUMULATIVE) -->
            <div class="col-lg-6">
                <div class="card border-0 shadow h-100 rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">SKT Improvement Target</h5>
                            <small class="text-muted fw-semibold">Pencapaian Dept. Internal <?= date('M Y', mktime(0, 0, 0, $selected_month, 10, $selected_year)) ?></small>
                        </div>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle p-3 d-flex align-items-center justify-content-center" style="width:45px; height:45px;">
                            <i class="fa-solid fa-seedling fs-5"></i>
                        </div>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <canvas id="sktChart" height="280"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- CHART 3: PERFORMA PENYELESAIAN DEPARTEMEN (MEETING MATERIAL)   -->
        <!-- ============================================================== -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mb-4 mt-2">
            <div class="card-header bg-white border-0 pt-4 pb-0 px-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold text-dark mb-0">Kinerja Penyelesaian Kaizen per Departemen</h5>
                    <small class="text-muted fw-semibold">
                        Outstanding Open (Total Tunggakan) vs Closed (Selesai pada <?= date('M Y', mktime(0, 0, 0, $selected_month, 10, $selected_year)) ?>)
                    </small>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger rounded-circle p-3 d-flex align-items-center justify-content-center" style="width:45px; height:45px;">
                    <i class="fa-solid fa-users-gear fs-5"></i>
                </div>
            </div>
            <div class="card-body px-4 pb-4">
                <canvas id="deptPerformanceChart" height="320"></canvas>
            </div>
        </div>
        <!-- ============================================================== -->
        <!-- ROW 3: TRIAGE / FILTERING TABLE -->
        <div class="card border-0 shadow rounded-4 overflow-hidden mt-4">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-filter text-warning me-2"></i> Menunggu Keputusan Filter (Triage)</h6>
                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-3 py-2">Aksi Diperlukan</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 border-transparent">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4 text-muted small text-uppercase">Tanggal Masuk</th>
                                <th class="text-muted small text-uppercase">Seksi Tujuan</th>
                                <th class="text-muted small text-uppercase">Deskripsi Temuan</th>
                                <th class="text-center pe-4 text-muted small text-uppercase">Tindakan Cepat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(mysqli_num_rows($q_pending) > 0) {
                                while($p = mysqli_fetch_assoc($q_pending)) { ?>
                                <tr>
                                    <td class="ps-4"><span class="badge bg-secondary bg-opacity-10 text-secondary border"><?= $p['created_at'] ?></span></td>
                                    <td><span class="fw-bold text-dark"><?= $p['section_name'] ?></span></td>
                                    <td class="text-wrap text-muted" style="max-width: 350px; font-size: 13px;"><?= $p['problem_description'] ?></td>
                                    <td class="text-center pe-4">
                                        <form method="POST" action="dept_dashboard.php" class="m-0">
                                            <input type="hidden" name="finding_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="is_view_all" value="<?= $is_view_all ? '1' : '0' ?>">
                                            <div class="btn-group shadow-sm">
                                                <button type="submit" name="action" value="approve" class="btn btn-sm btn-success fw-bold px-3"><i class="fa-solid fa-check me-1"></i> Kaizen</button>
                                                <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline-danger fw-bold px-3"><i class="fa-solid fa-xmark me-1"></i> Tolak</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php } } else { ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fa-solid fa-face-smile-wink fs-1 text-success mb-3 d-block opacity-50"></i> Semua temuan telah di-filter. Area bersih!</td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light border-0 text-center py-3">
                <?php if($is_view_all) { ?>
                    <a href="dept_dashboard.php" class="btn btn-sm btn-secondary rounded-pill px-4"><i class="fa-solid fa-compress ms-1"></i> Tampilkan Lebih Sedikit</a>
                <?php } else { ?>
                    <a href="dept_dashboard.php?view_all=1" class="btn btn-sm btn-primary rounded-pill px-4 shadow-sm">Lihat Semua Antrean <i class="fa-solid fa-expand ms-1"></i></a>
                <?php } ?>
            </div>
        </div>

    </div>

    <!-- SCRIPT CHART.JS (MODERN WOW DESIGN) -->
    <script>
        // Set Font Global untuk kesan modern
        Chart.defaults.font.family = "'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif";
        Chart.defaults.color = '#6c757d';

        // Konfigurasi Modern Tooltip & Layout
        const modernOptions = {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false, // Memunculkan tooltip saat kursor digeser secara vertikal
            },
            plugins: {
                legend: { 
                    position: 'top', 
                    align: 'end',
                    labels: { usePointStyle: true, boxWidth: 8, font: { weight: 'bold' } } 
                },
                tooltip: {
                    backgroundColor: 'rgba(33, 37, 41, 0.9)', // Tooltip Gelap ala UI Modern
                    titleFont: { size: 13 },
                    bodyFont: { size: 14, weight: 'bold' },
                    padding: 12,
                    cornerRadius: 8,
                    displayColors: true,
                    caretSize: 6
                }
            },
            scales: {
                x: { 
                    grid: { display: false }, // Hilangkan garis tegak
                    ticks: { font: { size: 11 } }
                },
                y: { 
                    grid: { 
                        color: '#f8f9fa', 
                        borderDash: [5, 5] // Garis mendatar putus-putus tipis
                    },
                    beginAtZero: true,
                    ticks: { font: { size: 11 } }
                }
            },
            elements: {
                line: { tension: 0.4 }, // 0.4 = Garis lengkung halus (Smooth Curve)
                point: { 
                    radius: 0, // Sembunyikan titik agar bersih
                    hitRadius: 10, 
                    hoverRadius: 6, // Muncul titik hanya saat di-hover
                    borderWidth: 3 
                }
            }
        };

        // Buat Fungsi Gradasi Warna untuk Area di bawah garis (Actual)
        function createGradient(ctx, colorStart, colorEnd) {
            let gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, colorStart);
            gradient.addColorStop(1, colorEnd);
            return gradient;
        }

        // --- 1. CHART 200 KAIZEN ---
        const ctx200 = document.getElementById('kaizen200Chart').getContext('2d');
        new Chart(ctx200, {
            type: 'line',
            data: {
                labels: <?= json_encode($labels_days) ?>,
                datasets: [
                    {
                        label: 'Aktual Pencapaian',
                        data: <?= json_encode($chart_200_actual) ?>,
                        borderColor: '#0d6efd', // Biru Terang
                        backgroundColor: createGradient(ctx200, 'rgba(13, 110, 253, 0.4)', 'rgba(13, 110, 253, 0.0)'),
                        borderWidth: 4,
                        fill: true, // Mengaktifkan warna area gradasi
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#0d6efd'
                    },
                    {
                        label: 'Garis Target',
                        data: <?= json_encode($chart_200_target) ?>,
                        borderColor: '#adb5bd', // Abu-abu elegan
                        borderWidth: 2,
                        borderDash: [6, 6], // Garis putus-putus
                        fill: false,
                        pointRadius: 0,
                        pointHoverRadius: 0
                    }
                ]
            },
            options: modernOptions
        });

        // --- 2. CHART SKT IMPROVEMENT ---
        const ctxSkt = document.getElementById('sktChart').getContext('2d');
        new Chart(ctxSkt, {
            type: 'line',
            data: {
                labels: <?= json_encode($labels_days) ?>,
                datasets: [
                    {
                        label: 'Aktual Pencapaian',
                        data: <?= json_encode($chart_skt_actual) ?>,
                        borderColor: '#20c997', // Hijau Teal Bercahaya
                        backgroundColor: createGradient(ctxSkt, 'rgba(32, 201, 151, 0.4)', 'rgba(32, 201, 151, 0.0)'),
                        borderWidth: 4,
                        fill: true, 
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#20c997'
                    },
                    {
                        label: 'Garis Target',
                        data: <?= json_encode($chart_skt_target) ?>,
                        borderColor: '#adb5bd', 
                        borderWidth: 2,
                        borderDash: [6, 6], 
                        fill: false,
                        pointRadius: 0,
                        pointHoverRadius: 0
                    }
                ]
            },
            options: modernOptions
        });
        // --- 3. CHART PERFORMA DEPARTEMEN (GROUPED BAR) ---
        const ctxDept = document.getElementById('deptPerformanceChart').getContext('2d');
        new Chart(ctxDept, {
            type: 'bar',
            data: {
                labels: <?= json_encode($dept_labels) ?>,
                datasets: [
                    {
                        label: 'Masih Open (Tunggakan Kaizen)',
                        data: <?= json_encode($dept_open) ?>,
                        backgroundColor: 'rgba(220, 53, 69, 0.85)', // Merah
                        borderColor: '#dc3545',
                        borderWidth: 1,
                        borderRadius: 4, // Ujung bar tumpul
                        datalabels: { color: '#dc3545', align: 'end', anchor: 'end' } // Angka di pucuk bar
                    },
                    {
                        label: 'Closed (Selesai Bulan Ini)',
                        data: <?= json_encode($dept_closed) ?>,
                        backgroundColor: 'rgba(25, 135, 84, 0.85)', // Hijau
                        borderColor: '#198754',
                        borderWidth: 1,
                        borderRadius: 4,
                        datalabels: { color: '#198754', align: 'end', anchor: 'end' }
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { 
                        position: 'top', 
                        labels: { usePointStyle: true, boxWidth: 8, font: { weight: 'bold' } } 
                    },
                    tooltip: modernOptions.plugins.tooltip,
                    datalabels: {
                        font: { size: 11, weight: 'bold' },
                        formatter: function(value) { return value > 0 ? value : ''; }
                    }
                },
                scales: {
                    x: { 
                        grid: { display: false }, 
                        ticks: { font: { size: 11, weight: 'bold' } } 
                    },
                    y: { 
                        beginAtZero: true, 
                        grid: { color: '#f8f9fa', borderDash: [5, 5] },
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    </script>
</body>
</html>