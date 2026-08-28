<?php
session_start();
// Dummy Data Struktur 50 Poin (Saya ringkas beberapa sebagai contoh struktur)
$mfa_structure = [
    'Safety & Environment' => [
        1 => 'Top management active participation & 1-2-3',
        2 => 'S-T-O-P Campaign to reduce falls',
        3 => 'Switch-OFF & Residual Energy ZERO',
        8 => 'Abnormality response (Safety)'
    ],
    'Quality' => [
        14 => '3 point control & QA Network',
        22 => 'Change point control',
        24 => 'Handling non-conforming products'
    ],
    'Equipment' => [
        28 => 'Management of measuring instruments',
        31 => 'PM (Preventive Maintenance)',
        32 => 'Daily machine checks'
    ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Detail MFA - Sumitomo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .accordion-button:not(.collapsed) { background-color: #f8f9fa; color: #6f42c1; font-weight: bold; }
        .accordion-button { font-weight: 600; color: #495057; }
        .form-control-sm { border-radius: 6px; }
    </style>
</head>
<body class="bg-light pb-5">

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-pen-to-square text-primary me-2"></i> Input 50-Points MFA</h3>
            <p class="text-muted mb-0 mt-1">Isi level evaluasi (I, II, III, IV, V) per item ceklis</p>
        </div>
        <a href="mfa_dashboard.php" class="btn btn-outline-secondary fw-bold shadow-sm"><i class="fa-solid fa-arrow-left me-1"></i> Kembali</a>
    </div>

    <form method="POST" action="">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold text-muted small">Tahun Audit</label>
                        <input type="number" class="form-control fw-bold" value="2025" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold text-muted small">Nama Auditor SEI / MMEU</label>
                        <input type="text" class="form-control" placeholder="Contoh: Mr. Higuchi, Ms. Erni" required>
                    </div>
                </div>

                <!-- SMART ACCORDION UNTUK 50 POIN -->
                <div class="accordion" id="accordionMFA">
                    <?php 
                    $acc_id = 1;
                    foreach($mfa_structure as $pillar => $items) { ?>
                    <div class="accordion-item border-0 mb-3 shadow-sm rounded overflow-hidden">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed bg-white border-bottom" type="button" data-bs-toggle="collapse" data-bs-target="#col_<?= $acc_id ?>">
                                <i class="fa-solid fa-folder-open text-warning me-2"></i> Pilar: <?= $pillar ?> (<?= count($items) ?> Item)
                            </button>
                        </h2>
                        <div id="col_<?= $acc_id ?>" class="accordion-collapse collapse" data-bs-parent="#accordionMFA">
                            <div class="accordion-body bg-light p-0">
                                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                                    <thead class="table-secondary text-muted">
                                        <tr>
                                            <th style="width: 5%;" class="text-center">No</th>
                                            <th style="width: 35%;">Check Point Title</th>
                                            <th style="width: 15%;" class="text-center">Lvl Mandiri</th>
                                            <th style="width: 15%;" class="text-center">Lvl MMEU</th>
                                            <th style="width: 30%;">Komentar Auditor / Action Plan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($items as $no => $title) { ?>
                                        <tr>
                                            <td class="text-center fw-bold"><?= $no ?></td>
                                            <td class="fw-semibold text-dark"><?= $title ?></td>
                                            <td>
                                                <select class="form-select form-select-sm text-center">
                                                    <option value="-">-</option><option value="I">I</option><option value="II">II</option><option value="III">III</option><option value="IV">IV</option><option value="V">V</option>
                                                </select>
                                            </td>
                                            <td>
                                                <select class="form-select form-select-sm border-primary text-center fw-bold">
                                                    <option value="-">-</option><option value="I">I</option><option value="II">II</option><option value="III">III</option><option value="IV">IV</option><option value="V">V</option>
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control form-control-sm" placeholder="Tulis instruksi SEI..."></td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php $acc_id++; } ?>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-success px-5 fw-bold shadow" style="background-color: #6f42c1; border:none;"><i class="fa-solid fa-floppy-disk me-2"></i> Simpan Seluruh Data</button>
                </div>
            </div>
        </div>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>