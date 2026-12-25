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

    // දත්ත Update කිරීම
    $sql = "UPDATE farmers SET name=?, nic=?, plr_no=?, land_area_hectare=?, location=? WHERE id=?";
    $stmt = $pdo->prepare($sql);
    
    if($stmt->execute([$name, $nic, $plr, $land, $loc, $id])) {
        // --- LOG WRITING ---
        $action = "DATA_UPDATE";
        $details = "Updated farmer: $name. New PLR: $plr, New Land: $land Hec";
        logAction($pdo, $action, $id, $details);
        // -------------------

        header("Location: admin_dashboard.php?status=updated");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <title>දත්ත සංස්කරණය</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-5">
    <div class="container bg-white p-4 shadow rounded-4 col-md-6">
        <h4 class="fw-bold text-success mb-4">ගොවි දත්ත සංස්කරණය</h4>
        <form method="POST">
            <div class="mb-3"><label>නම</label><input type="text" name="name" class="form-control" value="<?= $farmer['name'] ?>"></div>
            <div class="mb-2 row">
                <div class="col"><label>NIC</label><input type="text" name="nic" class="form-control" value="<?= $farmer['nic'] ?>"></div>
                <div class="col"><label>PLR No</label><input type="text" name="plr_no" class="form-control" value="<?= $farmer['plr_no'] ?>"></div>
            </div>
            <div class="mb-3"><label>ඉඩම (හෙක්)</label><input type="text" name="land" class="form-control" value="<?= $farmer['land_area_hectare'] ?>"></div>
            <div class="mb-4"><label>ප්‍රදේශය</label><input type="text" name="location" class="form-control" value="<?= $farmer['location'] ?>"></div>
            <button type="submit" name="update" class="btn btn-primary w-100 fw-bold">Update & Log Action</button>
        </form>
    </div>
</body>
</html>