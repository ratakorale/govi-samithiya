<?php
include 'db.php';

// දඩයක් 'Paid' ලෙස mark කිරීම
if (isset($_GET['pay_id'])) {
    $stmt = $pdo->prepare("UPDATE penalties SET status = 'Paid' WHERE id = ?");
    $stmt->execute([$_GET['pay_id']]);
    header("Location: penalty_list.php");
}

$query = "SELECT p.*, f.name, f.nic FROM penalties p JOIN farmers f ON p.farmer_id = f.id ORDER BY p.created_at DESC";
$penalties = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>දඩ වාර්තාව | Smart Agro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <h3 class="fw-bold text-danger mb-4">දඩ මුදල් වාර්තාව</h3>
    <div class="table-responsive bg-white p-3 rounded shadow-sm">
        <table class="table table-hover">
            <thead class="table-dark">
                <tr>
                    <th>දිනය</th>
                    <th>ගොවියා</th>
                    <th>හේතුව</th>
                    <th>මුදල</th>
                    <th>තත්ත්වය</th>
                    <th>ක්‍රියාකාරකම්</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($penalties as $p): ?>
                <tr>
                    <td><?= date('Y-m-d', strtotime($p['created_at'])) ?></td>
                    <td><?= $p['name'] ?> (<?= $p['nic'] ?>)</td>
                    <td><?= htmlspecialchars($p['reason']) ?></td>
                    <td class="fw-bold">රු. <?= number_format($p['amount'], 2) ?></td>
                    <td>
                        <span class="badge bg-<?= $p['status'] == 'Paid' ? 'success' : 'warning text-dark' ?>">
                            <?= $p['status'] ?>
                        </span>
                    </td>
                    <td>
                        <?php if($p['status'] == 'Pending'): ?>
                            <a href="?pay_id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-success">ගෙවා ඇත</a>
                        <?php else: ?>
                            <span class="text-success fw-bold small">අවසන්</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>