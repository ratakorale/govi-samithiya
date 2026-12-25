<?php
session_start();
include 'db.php';

// Admin ආරක්ෂාව
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$msg = "";

if (isset($_POST['submit'])) {
    $sn = $_POST['sn'];
    $name = $_POST['name'];
    $nic = $_POST['nic'];
    $address = $_POST['address'];
    $plr_no = $_POST['plr_no'];
    $land_area = $_POST['land_area'];
    $location = $_POST['location'];
    
    // මුලින්ම පද්ධතියේ මේ NIC එක තිබේදැයි බලමු (Duplicate වැළැක්වීමට)
    $check = $pdo->prepare("SELECT * FROM farmers WHERE nic = ? AND plr_no = ?");
    $check->execute([$nic, $plr_no]);
    
    if ($check->rowCount() > 0) {
        $msg = "<div class='alert alert-danger'>මෙම ගොවියා හෝ PLR අංකය දැනටමත් පද්ධතියේ ඇත!</div>";
    } else {
        // අලුත් ගොවියා ඇතුළත් කිරීම
        // Default password එක ලෙස NIC එකම ලබා දෙමු
        $sql = "INSERT INTO farmers (sn, name, nic, address, plr_no, land_area_hectare, location, password, role, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'farmer', 1)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$sn, $name, $nic, $address, $plr_no, $land_area, $location, $nic])) {
            $msg = "<div class='alert alert-success'>ගොවියා සාර්ථකව ඇතුළත් කරන ලදී!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>දෝෂයක් සිදු විය. කරුණාකර නැවත උත්සාහ කරන්න.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>නව ගොවියෙක් එක් කිරීම</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
        .form-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .btn-custom { border-radius: 50px; padding: 10px 30px; font-weight: bold; }
        .bg-green { background-color: #1b4332; color: white; }
    </style>
</head>
<body>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card form-card">
                <div class="card-header bg-green p-4 rounded-top-4">
                    <h4 class="mb-0 text-center"><i class="fas fa-user-plus me-2"></i> නව ගොවියෙක් පද්ධතියට එක් කිරීම</h4>
                </div>
                <div class="card-body p-4">
                    <?= $msg ?>
                    <form method="POST" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">අනු අංකය (SN)</label>
                            <input type="text" name="sn" class="form-control" placeholder="101" required>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label fw-bold">සම්පූර්ණ නම</label>
                            <input type="text" name="name" class="form-control" placeholder="ගොවියාගේ නම" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold">හැඳුනුම්පත් අංකය (NIC)</label>
                            <input type="text" name="nic" class="form-control" placeholder="Login Password එක ලෙසද මෙය භාවිතා වේ" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">ප්‍රදේශය / ගොවි සංවිධානය</label>
                            <select name="location" class="form-select" required>
                                <option value="">තෝරන්න...</option>
                                <option value="මීගසවැව">මීගසවැව</option>
                                <option value="පොලොන්නරුව">පොලොන්නරුව</option>
                                <option value="හිඟුරක්ගොඩ">හිඟුරක්ගොඩ</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">ලිපිනය</label>
                            <input type="text" name="address" class="form-control" placeholder="ස්ථිර පදිංචි ලිපිනය">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">PLR අංකය</label>
                            <input type="text" name="plr_no" class="form-control" placeholder="PLR/XXX/XXXX" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">වගා බිම් ප්‍රමාණය (හෙක්ටයාර)</label>
                            <input type="number" step="0.001" name="land_area" class="form-control" placeholder="0.500" required>
                        </div>

                        <div class="col-12 text-center mt-4">
                            <hr>
                            <button type="submit" name="submit" class="btn btn-success btn-custom me-2 shadow">
                                <i class="fas fa-save me-1"></i> දත්ත සුරකින්න
                            </button>
                            <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-custom">
                                <i class="fas fa-arrow-left me-1"></i> ආපසු පුවරුවට
                            </a>
                            <a href="bulk_upload.php" class="btn btn-outline-info btn-custom">
                                <i class="fas fa-file-upload me-1"></i> CSV ගොනුව මගින් එක් කරන්න
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            <p class="text-center mt-4 text-muted small">පද්ධතිය නිර්මාණය Roy Nova Systems</p>
        </div>
    </div>
</div>

</body>
</html>