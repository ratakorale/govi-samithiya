<?php
session_start();
include 'db.php';

// ආරක්ෂාව: Admin පමණයි
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}

// 1. දිනය අනුව Filter කිරීම (Default අද දිනය)
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// 2. Attendance දත්ත ලබා ගැනීම (Join Queries පාවිච්චි කරලා ගොවියාගේ නම එක්කම ගමු)
$query = "SELECT a.*, f.name, f.plr_no, f.location 
          FROM attendance a 
          JOIN farmers f ON a.farmer_id = f.id 
          WHERE a.meeting_date = ? 
          ORDER BY a.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$filter_date]);
$attendance_records = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Log | Smart Agro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .log-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
        .table thead { background: #1a5928; color: white; }
        .badge-present { background-color: #28a745; color: white; border-radius: 50px; padding: 5px 15px; }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-success mb-0">පැමිණීමේ වාර්තා (Attendance Log)</h3>
            <p class="text-muted">රැස්වීම් වලට පැමිණි ගොවීන්ගේ ලැයිස්තුව</p>
        </div>
        <a href="admin_dashboard.php" class="btn btn-outline-secondary rounded-pill px-4">ආපසු</a>
    </div>

    <div class="card log-card p-4 mb-4 border-0">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="small fw-bold mb-1">දිනය තෝරන්න:</label>
                <input type="date" name="date" class="form-control rounded-pill" value="<?= $filter_date ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100 rounded-pill shadow-sm">සොයන්න</button>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="admin_scan.php" class="btn btn-primary rounded-pill px-4 shadow-sm">
                    <i class="fas fa-qrcode me-2"></i>QR Scanner එකට යන්න
                </a>
            </div>
        </form>
    </div>

    <div class="card log-card border-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">ගොවියාගේ නම</th>
                        <th>PLR අංකය</th>
                        <th>ප්‍රදේශය</th>
                        <th>තත්ත්වය</th>
                        <th class="text-end pe-4">සටහන් වූ වේලාව</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($attendance_records) > 0): ?>
                        <?php foreach ($attendance_records as $record): ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= $record['name'] ?></td>
                            <td><span class="badge bg-light text-dark border"><?= $record['plr_no'] ?></span></td>
                            <td><?= $record['location'] ?></td>
                            <td><span class="badge badge-present">පැමිණ ඇත</span></td>
                            <td class="text-end pe-4 text-muted small">
                                <?php 
                                    // මෙතනදී අපි DB එකේ තියෙන timestamp එක පාවිච්චි කරනවා (තිබේ නම්)
                                    echo date('h:i A', strtotime($filter_date)); 
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">තෝරාගත් දිනය සඳහා කිසිදු පැමිණීමක් සටහන් වී නැත.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>