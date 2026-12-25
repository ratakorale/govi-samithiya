<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) { header("Location: login.php"); exit(); }
include 'db.php';

$nic = $_GET['nic'] ?? '';

// ගොවියාගේ මූලික විස්තර ලබා ගැනීම (පළමු පේළියෙන්)
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE nic = ? LIMIT 1");
$stmt->execute([$nic]);
$farmer = $stmt->fetch();

if (!$farmer) { die("ගොවියා සොයාගත නොහැක."); }

// එම ගොවියාටම අයත් සියලුම ඉඩම් කොටස් ලබා ගැනීම
$stmt_lands = $pdo->prepare("SELECT * FROM farmers WHERE nic = ? OR (name = '' AND sn = ?) ORDER BY id ASC");
$stmt_lands->execute([$nic, $farmer['sn']]);
$all_lands = $stmt_lands->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <title><?= $farmer['name'] ?> - පැතිකඩ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .profile-header { background: #1b4332; color: white; padding: 30px; border-radius: 15px 15px 0 0; }
        .info-label { font-weight: bold; color: #555; width: 150px; display: inline-block; }
        .land-card { border-left: 5px solid #2d5a27; margin-bottom: 10px; }
        @media print { .no-print { display: none; } } /* Print කරන විට බොත්තම් මැකීමට */
    </style>
</head>
<body>

<div class="container py-5">
    <div class="mb-3 no-print">
        <a href="admin_dashboard.php" class="btn btn-secondary btn-sm">← ආපසු පුවරුවට</a>
        <button onclick="window.print()" class="btn btn-dark btn-sm float-end">මුද්‍රණය කරන්න (Print) 🖨️</button>
    </div>

    <div class="card shadow border-0" style="border-radius: 15px;">
        <div class="profile-header text-center">
            <h2 class="mb-1"><?= $farmer['name'] ?></h2>
            <p class="mb-0">ජාතික හැඳුනුම්පත් අංකය: <?= $farmer['nic'] ?></p>
        </div>
        
        <div class="card-body p-4">
            <div class="row mb-4">
                <div class="col-md-6">
                    <h5 class="text-success border-bottom pb-2">පෞද්ගලික විස්තර</h5>
                    <p><span class="info-label">ලිපිනය:</span> <?= $farmer['address'] ?></p>
                    <p><span class="info-label">උපන් දිනය:</span> <?= $farmer['birth_day'] ?></p>
                    <p><span class="info-label">දුරකථන අංකය:</span> <?= $farmer['contact_number'] ?></p>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="p-3 bg-light rounded">
                        <small class="text-muted">මුළු ඉඩම් ප්‍රමාණය</small>
                        <h3 class="text-primary">
                            <?php 
                            $total = array_sum(array_column($all_lands, 'land_area_hectare'));
                            echo number_format($total, 3);
                            ?> හෙක්.
                        </h3>
                    </div>
                </div>
            </div>

            <h5 class="text-success border-bottom pb-2">වගා බිම් තොරතුරු (සතු සියලුම ඉඩම් කොටස්)</h5>
            <div class="row mt-3">
                <?php foreach ($all_lands as $index => $land): ?>
                <div class="col-md-6">
                    <div class="card land-card shadow-sm p-3">
                        <h6>ඉඩම් කොටස #<?= $index + 1 ?></h6>
                        <table class="table table-sm table-borderless mb-0">
                            <tr><td>PLR අංකය:</td> <td class="fw-bold"><?= $land['plr_no'] ?></td></tr>
                            <tr><td>ප්‍රමාණය:</td> <td class="fw-bold"><?= $land['land_area_hectare'] ?> හෙක්.</td></tr>
                            <tr><td>ප්‍රදේශය:</td> <td><?= $land['location'] ?></td></tr>
                            <tr><td>අමතර:</td> <td class="text-muted"><?= $land['other_details'] ?></td></tr>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="card-footer bg-white text-muted text-center py-3">
            මීගසවැව ඒකාබද්ධ ගොවි සංවිධාන දත්ත පද්ධතිය
        </div>
    </div>
</div>

</body>
</html>