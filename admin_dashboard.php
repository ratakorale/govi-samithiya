<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}

// 1. සංඛ්‍යාලේඛන (Original + Attendance)
$total_farmers = $pdo->query("SELECT COUNT(*) FROM farmers")->fetchColumn();
$pending_approvals = $pdo->query("SELECT COUNT(*) FROM farmers WHERE is_active = 0")->fetchColumn();
$total_land = $pdo->query("SELECT SUM(CAST(land_area_hectare AS DECIMAL(10,3))) FROM farmers")->fetchColumn() ?: 0;
$today = date('Y-m-d');
$present_count = $pdo->query("SELECT COUNT(*) FROM attendance WHERE date = '$today'")->fetchColumn();

// 2. Chart Data (Original)
$chart_query = $pdo->query("SELECT location, SUM(CAST(land_area_hectare AS DECIMAL(10,3))) as total FROM farmers GROUP BY location LIMIT 5");
$locations = []; $land_values = [];
foreach ($chart_query as $row) { $locations[] = $row['location'] ?: 'Unknown'; $land_values[] = $row['total']; }
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>පාලක පුවරුව | Smart Agro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .sidebar { background: #1a5928; min-height: 100vh; color: white; padding-top: 20px; }
        .sidebar a { color: #d1d1d1; text-decoration: none; padding: 12px 20px; display: block; transition: 0.3s; border-radius: 5px; margin: 0 5px; font-size: 14px; }
        .sidebar a:hover, .sidebar a.active { background: #28a745; color: white; }
        .stat-card { border: none; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); color: white; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar d-none d-md-block position-fixed">
            <div class="text-center mb-4"><i class="fas fa-leaf fa-2x mb-2 text-warning"></i><h6 class="fw-bold">Smart AGRO</h6><small class="text-white-50">Admin Panel</small></div>
            <a href="admin_dashboard.php" class="active"><i class="fas fa-home me-2"></i> Dashboard</a>
            <a href="manage_farmers.php"><i class="fas fa-users me-2"></i> Farmers</a>
            <a href="add_penalty.php" class="text-warning fw-bold"><i class="fas fa-gavel me-2"></i> Add Penalty</a>
            <a href="penalty_list.php"><i class="fas fa-file-invoice-dollar me-2"></i> Penalty Report</a>
            <a href="admin_messages.php"><i class="fas fa-comments me-2"></i> Messages</a>
            <a href="admin_scan.php"><i class="fas fa-qrcode me-2"></i> QR Attendance</a>
            <a href="attendance_report.php"><i class="fas fa-file-alt me-2"></i> Attendance Report</a>
            <a href="logout.php" class="text-warning mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
        </div>

        <div class="col-md-10 offset-md-2 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div><h2 class="fw-bold mb-0">Admin Overview</h2><small class="text-muted">අද දින: <b><?= $today ?></b></small></div>
                <div class="d-flex gap-2">
                    <a href="add_penalty.php" class="btn btn-danger rounded-pill px-4 shadow-sm"><i class="fas fa-plus-circle me-2"></i>Add Penalty</a>
                    <a href="admin_scan.php" class="btn btn-success rounded-pill px-4 shadow-sm"><i class="fas fa-camera me-2"></i>Scan QR</a>
                </div>
            </div>

            <div class="row g-3 mb-5">
                <div class="col-md-3"><div class="card stat-card bg-success p-3"><h6>Total Farmers</h6><h3><?= $total_farmers ?></h3></div></div>
                <div class="col-md-3"><div class="card stat-card bg-primary p-3"><h6>Today Present</h6><h3><?= $present_count ?></h3></div></div>
                <div class="col-md-3"><div class="card stat-card bg-warning p-3"><h6>Pending Approvals</h6><h3><?= $pending_approvals ?></h3></div></div>
                <div class="col-md-3"><div class="card stat-card bg-info p-3"><h6>Total Land (Ha)</h6><h3><?= number_format($total_land, 1) ?></h3></div></div>
            </div>

            <div class="row">
                <div class="col-md-8"><div class="bg-white p-4 rounded shadow-sm"><h6 class="fw-bold text-success mb-4"><i class="fas fa-chart-pie me-2"></i>වගා බිම් සාරාංශය</h6><canvas id="landChart" height="150"></canvas></div></div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm p-4" style="border-radius: 20px;">
                    <h6 class="fw-bold mb-4"><i class="fas fa-bell me-2 text-danger"></i>අලුත් ඉල්ලීම්</h6>
                    <?php $stmt = $pdo->query("SELECT id, name, location FROM farmers WHERE is_active = 0 LIMIT 4");
                    while ($row = $stmt->fetch()) { echo "<div class='d-flex justify-content-between mb-3 small'><div><strong>{$row['name']}</strong><br>{$row['location']}</div><a href='approve_farmer.php?id={$row['id']}' class='btn btn-sm btn-success rounded-pill'>Approve</a></div>"; } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    const ctx = document.getElementById('landChart').getContext('2d');
    new Chart(ctx, { type: 'bar', data: { labels: <?= json_encode($locations) ?>, datasets: [{ label: 'Hectares', data: <?= json_encode($land_values) ?>, backgroundColor: '#28a745', borderRadius: 8 }] }, options: { responsive: true, plugins: { legend: { display: false } } } });
</script>
</body>
</html>