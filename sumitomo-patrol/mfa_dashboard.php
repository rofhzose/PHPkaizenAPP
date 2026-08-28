<?php
session_start();
// Dummy Data 2025 untuk Visualisasi Langsung
$year = 2025;
$assessor = "SECJ Mr.Higuchi, Ms.Erni, SEI Mr.Akao";
$pass_2024 = 32; // Total item Lulus (Level III+) thn 2024
$pass_2025 = 36; // Total item Lulus thn 2025
$target_pass = 50; 

// Data Radar & Bar (5 Pilar)
$pillars = ['Safety & Env', 'Quality', 'Equipment', 'Plant', 'Kaizen'];
$score_2024 = [69.2, 58.3, 42.8, 90.0, 57.1];
$score_2025 = [61.5, 83.3, 75.0, 70.0, 71.4];

// Auto-Insight Logic
$max_index = array_keys($score_2025, max($score_2025))[0];
$min_index = array_keys($score_2025, min($score_2025))[0];
$top_pillar = $pillars[$max_index];
$bottom_pillar = $pillars[$min_index];

// Data Action Plan Dummy
$action_plans = [
    ['no'=>1, 'pillar'=>'Safety', 'item'=>"Top management's active participation", 'mmeu'=>'III', 'trend'=>'Same', 'comment'=>"July & August backlog is increasing. Check on-site.", 'pic'=>'Production', 'due'=>'2025-10-31', 'status'=>'Open'],
    ['no'=>8, 'pillar'=>'Safety', 'item'=>"Abnormality response", 'mmeu'=>'II', 'trend'=>'Down', 'comment'=>"Share abnormalities at morning meeting next day, not monthly.", 'pic'=>'Maintenance', 'due'=>'2025-11-15', 'status'=>'Open'],
    ['no'=>22, 'pillar'=>'Quality', 'item'=>"Change point control", 'mmeu'=>'IV', 'trend'=>'Up', 'comment'=>"Excellent improvement on tracebility since last year.", 'pic'=>'QA', 'due'=>'-', 'status'=>'Closed']
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MFA Control Tower - Sumitomo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        .mfa-card { border: none; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .trend-up { color: #198754; font-weight: bold; }
        .trend-down { color: #dc3545; font-weight: bold; }
        .trend-same { color: #6c757d; font-weight: bold; }
    </style>
</head>
<body class="bg-light pb-5">

<div class="container-fluid mt-4 px-4">
    <!-- Header Eksekutif -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center mb-4 pb-3 border-bottom gap-3">
        <div class="w-100">
            <h3 class="fw-bold text-dark mb-1" style="font-size: 1.5rem;">
                <i class="fa-solid fa-ranking-star text-warning me-2"></i> MFA Control Tower
                <span class="text-muted fw-normal ms-1 border-start border-2 ps-2" style="font-size: 1rem;">モノづくり基礎評価</span>
            </h3>
            <p class="text-muted mb-0">Official MMEU Audit Results - <b><?= $year ?></b> | Assessor: <?= $assessor ?></p>
        </div>
        <div class="d-flex gap-2 w-100 justify-content-start justify-content-lg-end">
            <a href="mfa_input.php" class="btn fw-bold shadow-sm text-white" style="background-color: #6f42c1;">
                <i class="fa-solid fa-pen-to-square me-1"></i> Update Data MFA
            </a>
            <a href="index.php" class="btn btn-outline-secondary fw-bold shadow-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Dashboard Patrol
            </a>
        </div>
    </div>

    <!-- ROW 1: Gauge, Rasio Kelulusan, Auto-Insight -->
    <div class="row g-4 mb-4">
        <!-- Speedometer -->
        <div class="col-lg-4">
            <div class="card mfa-card h-100 border-top border-primary border-4">
                <div class="card-body text-center">
                    <h6 class="fw-bold text-muted text-uppercase mb-1">MFA Factory Score (MMEU) <span class="d-block fw-normal" style="font-size: 10px;">工場総合スコア</span></h6>
                    <div style="height: 180px; position: relative;" class="mt-3">
                        <canvas id="gaugeChart"></canvas>
                        <div style="position: absolute; top: 60%; left: 50%; transform: translate(-50%, -50%);">
                            <h2 class="fw-bold text-dark mb-0"><?= round(($pass_2025/$target_pass)*100, 1) ?>%</h2>
                            <small class="text-muted">Target: 100%</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Rasio Level III/IV/V -->
        <div class="col-lg-4">
            <div class="card mfa-card h-100 border-top border-info border-4">
                <div class="card-body">
                    <h6 class="fw-bold text-muted text-uppercase mb-3">Level III/IV/V Ratio <span class="d-block fw-normal" style="font-size: 10px;">合格レベル比率</span></h6>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1 small"><span class="fw-bold text-secondary">Tahun 2024</span><span><?= $pass_2024 ?> / 50 Items</span></div>
                        <div class="progress" style="height: 15px;"><div class="progress-bar bg-secondary" style="width: <?= ($pass_2024/$target_pass)*100 ?>%"></div></div>
                    </div>
                    
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1 small"><span class="fw-bold text-primary">Tahun 2025 (Aktual)</span><span class="fw-bold"><?= $pass_2025 ?> / 50 Items</span></div>
                        <div class="progress" style="height: 20px;"><div class="progress-bar bg-primary progress-bar-striped progress-bar-animated" style="width: <?= ($pass_2025/$target_pass)*100 ?>%"></div></div>
                    </div>
                    <p class="text-success small fw-bold mt-3"><i class="fa-solid fa-arrow-trend-up me-1"></i> +<?= $pass_2025 - $pass_2024 ?> Item Lulus dibanding tahun lalu</p>
                </div>
            </div>
        </div>

        <!-- Auto-Insight AI -->
        <div class="col-lg-4">
            <div class="d-flex flex-column gap-3 h-100">
                <div class="card mfa-card bg-success bg-opacity-10 h-50 border-start border-success border-4">
                    <div class="card-body p-3">
                        <small class="text-success fw-bold text-uppercase"><i class="fa-solid fa-trophy me-1"></i> Top Gainer Pillar</small>
                        <h4 class="fw-bold text-dark mt-2 mb-0"><?= $top_pillar ?></h4>
                        <small class="text-muted">Pencapaian skor tertinggi tahun ini</small>
                    </div>
                </div>
                <div class="card mfa-card bg-danger bg-opacity-10 h-50 border-start border-danger border-4">
                    <div class="card-body p-3">
                        <small class="text-danger fw-bold text-uppercase"><i class="fa-solid fa-triangle-exclamation me-1"></i> Priority Focus (Weakness)</small>
                        <h4 class="fw-bold text-dark mt-2 mb-0"><?= $bottom_pillar ?></h4>
                        <small class="text-muted">Area dengan skor terendah, butuh kaizen segera</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 2: Radar Chart & Line Chart -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card mfa-card h-100">
                <div class="card-body">
                    <h6 class="fw-bold text-muted text-uppercase mb-3"><i class="fa-solid fa-spider text-primary me-2"></i>MFA 5-Pillar Radar <span class="d-block fw-normal mt-1" style="font-size: 10px;">MMEUレーダーチャート</span></h6>
                    <div style="height: 300px;"><canvas id="radarChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card mfa-card h-100">
                <div class="card-body">
                    <h6 class="fw-bold text-muted text-uppercase mb-3"><i class="fa-solid fa-chart-line text-info me-2"></i>Historical Score Trend <span class="d-block fw-normal mt-1" style="font-size: 10px;">過去の推移</span></h6>
                    <div style="height: 300px;"><canvas id="lineChart"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    <!-- ROW 3: Data Table PR -->
    <div class="card mfa-card overflow-hidden">
        <div class="card-header bg-dark text-white pt-3 pb-2 px-4">
            <h6 class="fw-bold mb-0"><i class="fa-solid fa-list-check me-2 text-warning"></i>MMEU Action Plan Tracking <span class="fw-normal ms-2 border-start ps-2" style="font-size: 11px;">MMEU指摘事項と対策</span></h6>
        </div>
        <!-- PANEL FILTER CUSTOM -->
        <div class="bg-light p-3 border-bottom d-flex gap-3 flex-wrap">
            <div style="min-width: 200px;">
                <label class="form-label small fw-bold text-muted mb-1">Filter Pilar:</label>
                <select id="filterPilar" class="form-select form-select-sm fw-bold border-secondary">
                    <option value="">Semua Pilar</option>
                    <option value="Safety">Safety & Env</option>
                    <option value="Quality">Quality</option>
                    <option value="Equipment">Equipment</option>
                    <option value="Plant">Plant</option>
                    <option value="Kaizen">Kaizen</option>
                </select>
            </div>
            <div style="min-width: 150px;">
                <label class="form-label small fw-bold text-muted mb-1">Filter PIC:</label>
                <select id="filterPIC" class="form-select form-select-sm fw-bold border-secondary">
                    <option value="">Semua PIC</option>
                    <option value="Production">Production</option>
                    <option value="Maintenance">Maintenance</option>
                    <option value="QA">QA</option>
                </select>
            </div>
            <div style="min-width: 150px;">
                <label class="form-label small fw-bold text-muted mb-1">Filter Status:</label>
                <select id="filterStatus" class="form-select form-select-sm fw-bold border-secondary">
                    <option value="">Semua Status</option>
                    <option value="Open">⭕ Open</option>
                    <option value="Closed">✅ Closed</option>
                </select>
            </div>
        </div>
        <!-- AKHIR PANEL FILTER -->
        <div class="table-responsive">
            <table id="actionPlanTable" class="table table-hover align-middle mb-0" style="width: 100%; min-width: 1000px;">
                <thead class="table-light text-uppercase" style="font-size: 11px;">
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 15%;">Pilar & Item</th>
                        <th class="text-center" style="width: 8%;">Level</th>
                        <th class="text-center" style="width: 8%;">Trend</th>
                        <th style="width: 30%;">SEI Auditor Comment (Original)</th>
                        <th style="width: 14%;">PIC & Due Date</th>
                        <th class="text-center" style="width: 10%;">Status</th>
                        <th class="text-center" style="width: 10%;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($action_plans as $pr) { 
                        $t_class = $pr['trend']=='Up' ? 'trend-up' : ($pr['trend']=='Down' ? 'trend-down' : 'trend-same');
                        $t_icon = $pr['trend']=='Up' ? 'fa-arrow-up' : ($pr['trend']=='Down' ? 'fa-arrow-down' : 'fa-minus');
                    ?>
                    <tr>
                        <td class="text-center fw-bold text-muted"><?= $pr['no'] ?></td>
                        <td>
                            <span class="badge bg-primary mb-1"><?= $pr['pillar'] ?></span>
                            <div class="small fw-semibold text-truncate"><?= $pr['item'] ?></div>
                        </td>
                        <td class="text-center"><span class="badge bg-dark fs-6"><?= $pr['mmeu'] ?></span></td>
                        <td class="text-center <?= $t_class ?>"><i class="fa-solid <?= $t_icon ?>"></i> <?= $pr['trend'] ?></td>
                        <td class="text-wrap fst-italic text-danger" style="font-size: 12px; border-left: 3px solid #dc3545; background-color: #fff5f5;">
                            "<?= $pr['comment'] ?>"
                        </td>
                        <td style="font-size: 12px;" data-sort="<?= $pr['due'] ?>">
                            <div class="fw-bold"><i class="fa-solid fa-user-gear me-1"></i><?= $pr['pic'] ?></div>
                            <div class="text-danger mt-1"><i class="fa-regular fa-clock me-1"></i><?= $pr['due'] ?></div>
                        </td>
                        <td class="text-center">
                            <span class="badge <?= $pr['status']=='Closed'?'bg-success':'bg-warning text-dark' ?> w-100 py-2"><?= $pr['status'] ?></span>
                        </td>
                        <td class="text-center">
                            <!-- Tombol Update yang memanggil Modal beserta Datanya -->
                            <button class="btn btn-sm btn-outline-primary fw-bold" 
                                data-bs-toggle="modal" 
                                data-bs-target="#updatePRModal"
                                onclick="bukaModalUpdate('<?= $pr['no'] ?>', '<?= addslashes($pr['item']) ?>', '<?= addslashes($pr['comment']) ?>', '<?= $pr['pic'] ?>', '<?= $pr['due'] ?>', '<?= $pr['status'] ?>')">
                                <i class="fa-solid fa-pen-to-square"></i> Update
                            </button>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- ROW 4: MFA 50-Points Heatmap Landscape (Visualisasi Tanpa Teks) -->
    <div class="card mfa-card mt-4 mb-5 border-top border-dark border-4">
        <div class="card-header bg-white pt-3 pb-2 px-4 d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-grip me-2 text-primary"></i>50-Points Heatmap Landscape</h6>
                <small class="text-muted">Peta visual kesehatan pabrik berdasarkan 50 check-point MMEU</small>
            </div>
            <div class="d-flex gap-3 small fw-bold">
                <span class="text-danger"><i class="fa-solid fa-square me-1"></i>Lvl I-II</span>
                <span class="text-info"><i class="fa-solid fa-square me-1"></i>Lvl III</span>
                <span class="text-success"><i class="fa-solid fa-square me-1"></i>Lvl IV-V</span>
            </div>
        </div>
        <div class="card-body p-4">
            
            <style>
                .heatmap-box {
                    width: 38px; height: 38px; 
                    display: flex; align-items: center; justify-content: center;
                    border-radius: 6px; color: white; font-weight: bold; font-size: 13px;
                    cursor: pointer; transition: all 0.2s ease-in-out;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }
                .heatmap-box:hover { transform: scale(1.15); z-index: 10; box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
                .pillar-group { background-color: #f8f9fa; border-radius: 10px; padding: 15px; border: 1px solid #dee2e6; }
            </style>

            <div class="row g-3">
                <!-- Pilar 1: Safety & Env (Misal: Item 1-9) -->
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <div class="pillar-group h-100">
                        <h6 class="fw-bold text-success mb-3 text-center" style="font-size: 12px;">SAFETY & ENV</h6>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] Top management active participation">1</div>
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] S-T-O-P Campaign">2</div>
                            <div class="heatmap-box bg-success" data-bs-toggle="tooltip" title="[Lvl V] Switch-OFF & Residual Energy ZERO">3</div>
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] Prevention of Serious Accidents">4</div>
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] SEI group-wide audit">5</div>
                            <div class="heatmap-box bg-danger" data-bs-toggle="tooltip" title="[Lvl II] Safety guard & PPE">6</div>
                            <div class="heatmap-box bg-danger" data-bs-toggle="tooltip" title="[Lvl II] Safety Education">7</div>
                            <div class="heatmap-box bg-danger" data-bs-toggle="tooltip" title="[Lvl II] Abnormality response (Safety)">8</div>
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] Emergency response">9</div>
                        </div>
                    </div>
                </div>

                <!-- Pilar 2: Quality (Misal: Item 10-19) -->
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="pillar-group h-100">
                        <h6 class="fw-bold text-primary mb-3 text-center" style="font-size: 12px;">QUALITY</h6>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <div class="heatmap-box bg-success" data-bs-toggle="tooltip" title="[Lvl IV] QA Network">10</div>
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] Standard operation">11</div>
                            <div class="heatmap-box bg-danger" data-bs-toggle="tooltip" title="[Lvl II] Change point control">12</div>
                            <div class="heatmap-box bg-info" data-bs-toggle="tooltip" title="[Lvl III] Quality abnormality">13</div>
                            <div class="heatmap-box bg-success" data-bs-toggle="tooltip" title="[Lvl V] Traceability">14</div>
                            <!-- (Tambahkan box hingga item 19 sebagai ilustrasi) -->
                            <div class="heatmap-box bg-success">15</div><div class="heatmap-box bg-info">16</div>
                            <div class="heatmap-box bg-info">17</div><div class="heatmap-box bg-success">18</div>
                            <div class="heatmap-box bg-info">19</div>
                        </div>
                    </div>
                </div>

                <!-- Pilar 3: Equipment (Misal: Item 20-29) -->
                <div class="col-lg-3 col-md-4 col-sm-12">
                    <div class="pillar-group h-100">
                        <h6 class="fw-bold text-secondary mb-3 text-center" style="font-size: 12px;">EQUIPMENT</h6>
                        <div class="d-flex flex-wrap gap-2 justify-content-center">
                            <div class="heatmap-box bg-info">20</div><div class="heatmap-box bg-danger">21</div>
                            <div class="heatmap-box bg-info">22</div><div class="heatmap-box bg-success">23</div>
                            <div class="heatmap-box bg-info">24</div><div class="heatmap-box bg-success">25</div>
                            <div class="heatmap-box bg-info">26</div><div class="heatmap-box bg-danger">27</div>
                            <div class="heatmap-box bg-info">28</div><div class="heatmap-box bg-info">29</div>
                        </div>
                    </div>
                </div>
                
                <!-- (Pilar Plant & Kaizen digabung dalam ruang tersisa) -->
                <div class="col-lg-4 col-md-12">
                    <div class="row h-100 g-3">
                        <div class="col-6">
                            <div class="pillar-group h-100">
                                <h6 class="fw-bold text-info mb-3 text-center" style="font-size: 12px;">PLANT</h6>
                                <div class="d-flex flex-wrap gap-2 justify-content-center">
                                    <div class="heatmap-box bg-info">30</div><div class="heatmap-box bg-info">31</div>
                                    <div class="heatmap-box bg-danger">32</div><div class="heatmap-box bg-danger">33</div>
                                    <div class="heatmap-box bg-info">34</div><div class="heatmap-box bg-success">35</div>
                                    <div class="heatmap-box bg-info">36</div><div class="heatmap-box bg-info">37</div>
                                    <div class="heatmap-box bg-success">38</div><div class="heatmap-box bg-info">39</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="pillar-group h-100">
                                <h6 class="fw-bold text-warning mb-3 text-center" style="font-size: 12px;">KAIZEN</h6>
                                <div class="d-flex flex-wrap gap-2 justify-content-center">
                                    <div class="heatmap-box bg-info">40</div><div class="heatmap-box bg-info">41</div>
                                    <div class="heatmap-box bg-success">42</div><div class="heatmap-box bg-danger">43</div>
                                    <div class="heatmap-box bg-info">44</div><div class="heatmap-box bg-info">45</div>
                                    <div class="heatmap-box bg-info">46</div><div class="heatmap-box bg-success">47</div>
                                    <div class="heatmap-box bg-danger">48</div><div class="heatmap-box bg-info">49</div>
                                    <div class="heatmap-box bg-info">50</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- MODAL UPDATE ACTION PLAN -->
    <div class="modal fade" id="updatePRModal" tabindex="-1" aria-labelledby="updatePRModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
                <div class="modal-header text-white" style="background-color: #6f42c1; border-top-left-radius: 12px; border-top-right-radius: 12px;">
                    <h5 class="modal-title fw-bold" id="updatePRModalLabel"><i class="fa-solid fa-pen-to-square me-2"></i>Update Progress Tindak Lanjut</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <form action="mfa_update_pr.php" method="POST">
                    <div class="modal-body p-4">
                        
                        <!-- Header Konteks Masalah -->
                        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 45px; height: 45px; font-size: 1.2rem;" id="modalNoItem">#</div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark" id="modalNamaItem">Nama Item Audit</h6>
                                <small class="text-muted">Item Checklist MFA</small>
                            </div>
                        </div>

                        <div class="row g-4">
                            <!-- Kolom Kiri: Teguran Jepang (Read-Only) -->
                            <div class="col-md-6">
                                <label class="fw-bold text-danger mb-2 small text-uppercase"><i class="fa-solid fa-comment-dots me-1"></i>MMEU Auditor Comment</label>
                                <div class="p-3 rounded bg-danger bg-opacity-10 border border-danger border-opacity-25 h-100">
                                    <p class="fst-italic text-danger mb-0" id="modalKomentarJepang" style="font-size: 13px;">"Memuat komentar..."</p>
                                </div>
                            </div>
                            
                            <!-- Kolom Kanan: Input Perbaikan Lokal -->
                            <div class="col-md-6">
                                <label class="fw-bold text-primary mb-2 small text-uppercase"><i class="fa-solid fa-wrench me-1"></i>Local Countermeasure</label>
                                <textarea name="countermeasure" class="form-control bg-light border-primary" rows="4" placeholder="Tuliskan tindakan perbaikan yang telah dilakukan tim..." required></textarea>
                            </div>
                        </div>

                        <div class="row g-3 mt-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">PIC Section</label>
                                <input type="text" name="pic_section" class="form-control form-control-sm" id="modalPIC" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Target Selesai (Due Date)</label>
                                <input type="date" name="due_date" class="form-control form-control-sm" id="modalDue">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-muted">Status Progress</label>
                                <select name="status" class="form-select form-select-sm fw-bold" id="modalStatus">
                                    <option value="Open" class="text-warning">⭕ OPEN (Proses)</option>
                                    <option value="Closed" class="text-success">✅ CLOSED (Selesai)</option>
                                </select>
                            </div>
                        </div>
                        
                        <!-- Hidden Input untuk mengirim ID/No Item ke database -->
                        <input type="hidden" name="item_no" id="modalHiddenNoItem">
                        
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success fw-bold shadow-sm" style="background-color: #6f42c1; border: none;"><i class="fa-solid fa-save me-2"></i>Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- TAMBAHKAN INI: jQuery & DataTables JS -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
    // 1. Gauge Chart (Speedometer)
    new Chart(document.getElementById('gaugeChart'), {
        type: 'doughnut',
        data: {
            labels: ['Kurang (<60%)', 'Aman (60-80%)', 'Excellent (>80%)'],
            datasets: [{ data: [60, 20, 20], backgroundColor: ['#dc3545', '#ffc107', '#198754'], borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            circumference: 180, rotation: -90,
            cutout: '75%', plugins: { legend: { display: false }, tooltip: { enabled: false } }
        }
    });

    // 2. Radar Chart
    new Chart(document.getElementById('radarChart'), {
        type: 'radar',
        data: {
            labels: <?= json_encode($pillars) ?>,
            datasets: [
                { label: '2025 Aktual (MMEU)', data: <?= json_encode($score_2025) ?>, backgroundColor: 'rgba(220, 53, 69, 0.2)', borderColor: '#dc3545', pointBackgroundColor: '#dc3545', borderWidth: 2 },
                { label: '2024 Lalu', data: <?= json_encode($score_2024) ?>, backgroundColor: 'rgba(108, 117, 125, 0.1)', borderColor: '#6c757d', borderDash: [5, 5], borderWidth: 1 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { r: { min: 0, max: 100, ticks: { stepSize: 20 } } } }
    });

    // 3. Line Chart
    new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: {
            labels: ['2021', '2022', '2023', '2024', '2025'],
            datasets: [{ label: 'Total Skor Kelulusan (%)', data: [45, 52, 60, 65.3, 72.0], borderColor: '#0d6efd', backgroundColor: 'rgba(13, 110, 253, 0.1)', borderWidth: 3, fill: true, tension: 0.4 }]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { min: 0, max: 100 } }, plugins: { legend: { position: 'bottom' } } }
    });
</script>
<!-- Script untuk mengaktifkan fitur Tooltip (Pop-up teks saat disentuh) -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl)
            })
        });
    </script>
<!-- Script untuk Memasukkan Data dari Tabel ke dalam Modal Update -->
    <script>
        function bukaModalUpdate(no, item, comment, pic, due, status) {
            // Memasukkan data ke tampilan teks
            document.getElementById('modalNoItem').innerText = no;
            document.getElementById('modalNamaItem').innerText = item;
            document.getElementById('modalKomentarJepang').innerText = '"' + comment + '"';
            
            // Memasukkan data ke dalam form input
            document.getElementById('modalHiddenNoItem').value = no;
            document.getElementById('modalPIC').value = pic;
            document.getElementById('modalStatus').value = status;
            
            // Format tanggal jika valid (Abaikan jika '-')
            if(due !== '-' && due !== '') {
                document.getElementById('modalDue').value = due;
            } else {
                document.getElementById('modalDue').value = '';
            }
        }
    </script>
    <!-- Script Aktivasi Tabel Canggih (Custom Sort & Filter) -->
<script>
    $(document).ready(function() {
        // Inisialisasi DataTables
        var table = $('#actionPlanTable').DataTable({
            "dom": '<"top"l>rt<"bottom"ip><"clear">', // "dom" ini membuang kotak pencarian global bawaan yang tidak berguna
            "pageLength": 5,
            "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
            "language": {
                "lengthMenu": "Tampilkan _MENU_ baris",
                "info": "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                "infoEmpty": "Tidak ada data yang sesuai",
                "paginate": {
                    "next": "<i class='fa-solid fa-chevron-right'></i>",
                    "previous": "<i class='fa-solid fa-chevron-left'></i>"
                }
            },
            "ordering": true,
            // Konfigurasi Sortir Presisi Tinggi (True = Bisa di-sort, False = Hanya diam)
            "columnDefs": [
                { "targets": 0, "orderable": true },  // No: Bisa Sort
                { "targets": 1, "orderable": false }, // Pilar: TIDAK Sort (Hanya Filter Dropdown)
                { "targets": 2, "orderable": true },  // Level: Bisa Sort
                { "targets": 3, "orderable": false }, // Trend: TIDAK Sort
                { "targets": 4, "orderable": false }, // Comment: TIDAK Sort
                { "targets": 5, "orderable": true },  // PIC/Due Date: Bisa Sort (Berdasarkan data-sort tanggal)
                { "targets": 6, "orderable": false }, // Status: TIDAK Sort (Hanya Filter Dropdown)
                { "targets": 7, "orderable": false }  // Aksi: TIDAK Sort
            ]
        });

        // MENGHUBUNGKAN DROPDOWN FILTER KE DATATABLES
        // Filter Kolom 1 (Pilar)
        $('#filterPilar').on('change', function() {
            table.column(1).search(this.value).draw();
        });
        
        // Filter Kolom 5 (PIC)
        $('#filterPIC').on('change', function() {
            table.column(5).search(this.value).draw();
        });
        
        // Filter Kolom 6 (Status)
        $('#filterStatus').on('change', function() {
            table.column(6).search(this.value).draw();
        });
    });
</script>
</body>
</html>