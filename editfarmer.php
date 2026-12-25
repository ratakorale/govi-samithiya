<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') exit();

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ?");
$stmt->execute([$id]);
$farmer = $stmt->fetch();

if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $nic = $_POST['nic'];
    $plr = $_POST['plr_no'];
    $land = $_POST['land'];
    $loc = $_POST['location'];

    $sql = "UPDATE farmers SET name=?, nic=?, plr_no=?, land_area_hectare=?, location=? WHERE id=?";
    $stmt = $pdo->prepare($sql);
    if($stmt->execute([$name, $nic, $plr, $land, $loc, $id])) {
        header("Location: admin_dashboard.php?status=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <title>Edit Farmer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card shadow border-0 p-4 col-md-6 mx-auto">
        <h4 class="fw-bold mb-4 text-primary">දත්ත සංස්කරණය කරන්න</h4>
        <form method="POST">
            <div class="mb-3"><label>නම</label><input type="text" name="name" class="form-control" value="<?= $farmer['name'] ?>"></div>
            <div class="mb-3"><label>NIC</label><input type="text" name="nic" class="form-control" value="<?= $farmer['nic'] ?>"></div>
            <div class="mb-3"><label>PLR අංකය</label><input type="text" name="plr_no" class="form-control" value="<?= $farmer['plr_no'] ?>"></div>
            <div class="mb-3"><label>ඉඩම (හෙක්)</label><input type="text" name="land" class="form-control" value="<?= $farmer['land_area_hectare'] ?>"></div>
            <div class="mb-3"><label>ප්‍රදේශය</label><input type="text" name="location" class="form-control" value="<?= $farmer['location'] ?>"></div>
            <button type="submit" name="update" class="btn btn-success w-100 fw-bold">Update කරන්න</button>
            <a href="admin_dashboard.php" class="btn btn-link w-100 mt-2 text-decoration-none text-muted">ආපසු යන්න</a>
        </form>
    </div>
</div>
</body>
</html>