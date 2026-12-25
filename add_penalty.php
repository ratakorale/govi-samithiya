<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}

$message = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $farmer_id = $_POST['farmer_id'];
    $amount = $_POST['amount'];
    $reason = $_POST['reason'];

    $stmt = $pdo->prepare("INSERT INTO penalties (farmer_id, amount, reason) VALUES (?, ?, ?)");
    if ($stmt->execute([$farmer_id, $amount, $reason])) {
        $message = "<div class='alert alert-success'>දඩ මුදල සාර්ථකව ඇතුළත් කළා!</div>";
    }
}

$farmers = $pdo->query("SELECT id, name, nic FROM farmers")->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <title>දඩ පැනවීම | Smart Agro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow-sm border-0 mx-auto" style="max-width: 600px;">
        <div class="card-header bg-danger text-white">
            <h5 class="mb-0">ගොවීන්ට දඩ පැනවීම</h5>
        </div>
        <div class="card-body">
            <?= $message ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label fw-bold">ගොවියා තෝරන්න:</label>
                    <select name="farmer_id" class="form-select" required>
                        <option value="">ගොවියා තෝරන්න...</option>
                        <?php foreach($farmers as $f): ?>
                            <option value="<?= $f['id'] ?>"><?= $f['name'] ?> (<?= $f['nic'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">දඩ මුදල (රු.):</label>
                    <input type="number" name="amount" class="form-control" placeholder="0.00" step="0.01" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">හේතුව:</label>
                    <textarea name="reason" class="form-control" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-danger w-100">දඩය ඇතුළත් කරන්න</button>
            </form>
            <a href="admin_dashboard.php" class="btn btn-link w-100 mt-2 text-decoration-none">Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>