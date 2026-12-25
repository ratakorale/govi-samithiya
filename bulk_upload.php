<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$message = "";

if (isset($_POST['upload_csv'])) {
    $filename = $_FILES['csv_file']['tmp_name'];

    if ($_FILES['csv_file']['size'] > 0) {
        $file = fopen($filename, "r");
        
        // පළමු පේළිය (Headers) ඉවත් කිරීමට
        fgetcsv($file);

        $success_count = 0;
        while (($column = fgetcsv($file, 10000, ",")) !== FALSE) {
            
            // CSV හි Column පිළිවෙළ: SN, Name, NIC, Address, PLR, Land, Location
            $sn = $column[0];
            $name = $column[1];
            $nic = $column[2];
            $address = $column[3];
            $plr = $column[4];
            $land = $column[5];
            $location = $column[6];

            // NIC එක දැනටමත් තිබේදැයි බලමු
            $check = $pdo->prepare("SELECT id FROM farmers WHERE nic = ?");
            $check->execute([$nic]);
            
            if ($check->rowCount() == 0) {
                // Default Password එක ලෙස NIC එක ලබා දෙමු
                $sql = "INSERT INTO farmers (sn, name, nic, address, plr_no, land_area_hectare, location, password, role, is_active) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'farmer', 1)";
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute([$sn, $name, $nic, $address, $plr, $land, $location, $nic])) {
                    $success_count++;
                }
            }
        }
        
        if ($success_count > 0) {
            logAction($pdo, "BULK_IMPORT", 0, "Imported $success_count farmers via CSV.");
            $message = "<div class='alert alert-success'>ගොවීන් $success_count දෙනෙකු සාර්ථකව පද්ධතියට එක් කරන ලදී!</div>";
        } else {
            $message = "<div class='alert alert-warning'>අලුත් දත්ත කිසිවක් හමු නොවීය. (දැනටමත් පද්ධතියේ ඇති දත්ත විය හැක)</div>";
        }
        fclose($file);
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <title>Bulk Upload | Roy Nova Systems</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light p-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow border-0 rounded-4 p-4">
                <h4 class="fw-bold mb-4 text-success"><i class="fas fa-file-csv me-2"></i> CSV ගොනුව මගින් දත්ත එක් කරන්න</h4>
                
                <div class="alert alert-info small">
                    <b>මතක තබා ගන්න:</b> ඔබේ Excel ගොනුවේ තීරු (Columns) පහත පිළිවෙළට තිබිය යුතුය:<br>
                    <code>SN | Name | NIC | Address | PLR_No | Land_Area | Location</code>
                </div>

                <?= $message ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label class="form-label fw-bold">CSV ගොනුව තෝරන්න (.csv)</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                    </div>
                    <button type="submit" name="upload_csv" class="btn btn-success w-100 fw-bold">Upload කර පද්ධතියට එක් කරන්න</button>
                    <a href="admin_dashboard.php" class="btn btn-link w-100 mt-2 text-decoration-none text-muted">ආපසු පුවරුවට</a>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>