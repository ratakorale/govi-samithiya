<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') exit();

$logs = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 100")->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <title>Audit Logs - පද්ධති වාර්තා</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow border-0 rounded-4 p-4">
        <h5 class="fw-bold mb-4 text-secondary"><i class="fas fa-history me-2"></i> පද්ධති ක්‍රියාකාරකම් වාර්තාව (Audit Logs)</h5>
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>දිනය සහ වේලාව</th>
                        <th>පරිපාලක</th>
                        <th>ක්‍රියාව</th>
                        <th>විස්තරය</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $log): ?>
                    <tr>
                        <td class="small"><?= $log['created_at'] ?></td>
                        <td><span class="badge bg-info text-dark"><?= htmlspecialchars($log['admin_name']) ?></span></td>
                        <td class="fw-bold"><?= $log['action'] ?></td>
                        <td class="text-muted small"><?= htmlspecialchars($log['details']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm mt-3">Back to Dashboard</a>
    </div>
</div>
</body>
</html>