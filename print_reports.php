<?php
session_start();
include 'db.php';

// ආරක්ෂාව: Admin පමණයි
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}

// දත්ත ලබා ගැනීම (පසුගිය දින 30ක සියලුම ඉල්ලීම්)
$query = $pdo->query("SELECT m.*, f.name, f.nic, f.plr_no 
                      FROM messages m 
                      JOIN farmers f ON m.sender_id = f.id 
                      WHERE m.type = 'request' 
                      ORDER BY m.created_at DESC");
$reports = $query->fetchAll();

// සංඛ්‍යාලේඛන
$total = count($reports);
$resolved = 0;
foreach($reports as $r) { if($r['status'] == 'Resolved') $resolved++; }
$pending = $total - $resolved;
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>ගොවි ඉල්ලීම් වාර්තාව - <?= date('Y-m-d') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: white; font-family: 'Segoe UI', sans-serif; }
        .report-header { border-bottom: 2px solid #1a5928; padding-bottom: 10px; margin-bottom: 30px; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .table { width: 100% !important; }
        }
        .status-resolved { color: green; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
    </style>
</head>
<body class="p-5">

    <div class="container">
        <div class="text-end no-print mb-4">
            <button onclick="window.print()" class="btn btn-primary rounded-pill px-4">
                <i class="fas fa-print me-2"></i> Print Report (PDF)
            </button>
            <a href="admin_messages.php" class="btn btn-secondary rounded-pill px-4">Back</a>
        </div>

        <div class="report-header text-center">
            <h2 class="fw-bold text-success">මීගසවැව ඒකාබද්ධ ගොවි සංවිධානය</h2>
            <h5 class="text-muted">ගොවි ඉල්ලීම් සහ ගැටලු පිළිබඳ මාසික වාර්තාව</h5>
            <p class="small mb-0">නිකුත් කළ දිනය: <?= date('Y-m-d H:i') ?></p>
        </div>

        <div class="row mb-4 text-center">
            <div class="col-4">
                <div class="border p-2 rounded">
                    <small class="text-muted d-block">මුළු ඉල්ලීම්</small>
                    <span class="h4 fw-bold"><?= $total ?></span>
                </div>
            </div>
            <div class="col-4">
                <div class="border p-2 rounded">
                    <small class="text-muted d-block">විසඳා ඇති</small>
                    <span class="h4 fw-bold text-success"><?= $resolved ?></span>
                </div>
            </div>
            <div class="col-4">
                <div class="border p-2 rounded">
                    <small class="text-muted d-block">සලකා බලමින්</small>
                    <span class="h4 fw-bold text-warning"><?= $pending ?></span>
                </div>
            </div>
        </div>

        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr class="small text-center">
                    <th>දිනය</th>
                    <th>ගොවියාගේ නම</th>
                    <th>PLR අංකය</th>
                    <th>වර්ගය</th>
                    <th>ගැටලුව / ඉල්ලීම</th>
                    <th>තත්ත්වය</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($reports as $row): ?>
                <tr class="small">
                    <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                    <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                    <td><?= htmlspecialchars($row['plr_no']) ?></td>
                    <td><span class="badge bg-light text-dark border"><?= $row['category'] ?></span></td>
                    <td><?= htmlspecialchars($row['message']) ?></td>
                    <td class="text-center">
                        <span class="<?= $row['status'] == 'Resolved' ? 'status-resolved' : 'status-pending' ?>">
                            <?= $row['status'] ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="row mt-5 pt-5">
            <div class="col-6 text-center">
                <p>..........................................<br>සකස් කළේ (Admin)</p>
            </div>
            <div class="col-6 text-center">
                <p>..........................................<br>සභාපති අත්සන</p>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>