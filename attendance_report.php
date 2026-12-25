<?php
session_start();
include 'db.php';

// ආරක්ෂාව: Admin පමණයි
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}

// දවස තෝරාගැනීම (Default අද දිනය)
$selected_date = isset($_GET['report_date']) ? $_GET['report_date'] : date('Y-m-d');

// දත්ත ලබාගැනීම (Farmers table එකත් සමඟ Join කර ඇත)
$query = "SELECT a.time, f.name, f.nic, f.plr_no, f.location 
          FROM attendance a 
          JOIN farmers f ON a.farmer_id = f.id 
          WHERE a.date = ? 
          ORDER BY a.time DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$selected_date]);
$attendees = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>පැමිණීමේ වාර්තාව | Smart Agro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root { --agro-green: #1a5928; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .report-card { background: white; border-radius: 15px; border: none; box-shadow: 0 5px 20px rgba(0,0,0,0.05); }
        .table thead { background-color: var(--agro-green); color: white; }
        .btn-print { background: #2c3e50; color: white; border-radius: 50px; border: none; padding: 8px 25px; transition: 0.3s; }
        .btn-print:hover { background: #1a252f; color: white; }
        
        @media print {
            .no-print { display: none; }
            body { background: white; padding: 0; }
            .report-card { box-shadow: none; border: 1px solid #eee; }
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-md-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h3 class="fw-bold text-success"><i class="fas fa-file-contract me-2"></i>පැමිණීමේ වාර්තාව</h3>
            <p class="text-muted small">දිනය අනුව ගොවි පැමිණීම පරීක්ෂා කරන්න</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-print shadow-sm">
                <i class="fas fa-print me-2"></i>Print / Save PDF
            </button>
            <a href="admin_dashboard.php" class="btn btn-outline-secondary rounded-pill px-4">Dashboard</a>
        </div>
    </div>

    <div class="card p-3 mb-4 report-card no-print">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold">දිනය තෝරන්න:</label>
                <input type="date" name="report_date" class="form-control rounded-pill" value="<?= $selected_date ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100 rounded-pill px-4">සොයන්න</button>
            </div>
        </form>
    </div>

    <div class="card report-card overflow-hidden">
        <div class="card-body p-0">
            <div class="p-4 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">වාර්තාව: <?= $selected_date ?></h5>
                <span class="badge bg-success rounded-pill px-3 py-2">පැමිණ සිටින ගණන: <?= count($attendees) ?></span>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">වෙලාව</th>
                            <th>ගොවියාගේ නම</th>
                            <th>NIC අංකය</th>
                            <th>PLR අංකය</th>
                            <th>ප්‍රදේශය</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($attendees) > 0): ?>
                            <?php foreach($attendees as $row): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-muted"><?= date('h:i A', strtotime($row['time'])) ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                                <td><?= htmlspecialchars($row['nic']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['plr_no']) ?></span></td>
                                <td><?= htmlspecialchars($row['location']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    <i class="fas fa-user-slash fa-3x mb-3 opacity-25"></i><br>
                                    මෙම දිනය සඳහා පැමිණීමේ දත්ත කිසිවක් හමු නොවීය.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</body>
</html>