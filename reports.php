<?php
session_start();
include 'db.php';

// Admin ආරක්ෂාව
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// 1. ප්‍රදේශ අනුව වගා බිම් ප්‍රමාණය සහ ගොවීන් ගණන ගණනය කිරීම
$report_query = $pdo->query("
    SELECT location, 
           COUNT(*) as farmer_count, 
           SUM(CAST(land_area_hectare AS DECIMAL(10,3))) as total_land 
    FROM farmers 
    GROUP BY location 
    ORDER BY total_land DESC
");
$reports = $report_query->fetchAll();

// 2. සමස්ත එකතුව (Grand Totals)
$grand_total_farmers = 0;
$grand_total_land = 0;
foreach($reports as $r) {
    $grand_total_farmers += $r['farmer_count'];
    $grand_total_land += $r['total_land'];
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>වගා වාර්තා | Reporting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .report-header { background: white; padding: 30px; border-radius: 15px; margin-bottom: 25px; border-left: 5px solid #1a5928; }
        .stats-box { background: #fff; padding: 20px; border-radius: 12px; text-align: center; border: 1px solid #dee2e6; }
        .table-container { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        
        /* Print කරන විට අනවශ්‍ය දේවල් ඉවත් කිරීමට */
        @media print {
            .no-print, .btn, .navbar { display: none !important; }
            body { background-color: white; }
            .report-header { border: none; padding: 0; }
            .table-container { box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="report-header shadow-sm d-flex justify-content-between align-items-center">
        <div>
            <h1 class="fw-bold text-success">SAMAGI GOVI SAMITHIYA</h1>
            <p class="text-muted mb-0"><i class="fas fa-file-alt me-2"></i> Comprehensive Land & Farmer Distribution Report</p>
            <small class="text-muted">Generated on: <?php echo date('Y-m-d H:i:s'); ?></small>
        </div>
        <div class="no-print">
            <button onclick="window.print()" class="btn btn-dark btn-lg"><i class="fas fa-print me-2"></i> Print Report</button>
            <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-lg ms-2">Close</a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6">
            <div class="stats-box shadow-sm">
                <h6 class="text-uppercase text-muted">Total Registered Farmers</h6>
                <h2 class="display-6 fw-bold text-dark"><?php echo $grand_total_farmers; ?></h2>
            </div>
        </div>
        <div class="col-md-6">
            <div class="stats-box shadow-sm">
                <h6 class="text-uppercase text-muted">Total Land Coverage (Hectares)</h6>
                <h2 class="display-6 fw-bold text-success"><?php echo number_format($grand_total_land, 3); ?> Ha</h2>
            </div>
        </div>
    </div>

    <div class="table-container shadow-sm">
        <h4 class="mb-4 text-dark fw-bold">Location-wise Breakdown</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th class="py-3">Location / Area</th>
                        <th class="py-3 text-center">Number of Farmers</th>
                        <th class="py-3 text-center">Total Land (Ha)</th>
                        <th class="py-3 text-center">Average Land per Farmer</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $row): 
                        $avg = $row['total_land'] / $row['farmer_count'];
                    ?>
                    <tr>
                        <td class="fw-bold text-success"><?php echo $row['location'] ? $row['location'] : 'Not Specified'; ?></td>
                        <td class="text-center"><?php echo $row['farmer_count']; ?></td>
                        <td class="text-center"><?php echo number_format($row['total_land'], 3); ?></td>
                        <td class="text-center text-muted"><?php echo number_format($avg, 3); ?> Ha</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td>GRAND TOTAL</td>
                        <td class="text-center"><?php echo $grand_total_farmers; ?></td>
                        <td class="text-center"><?php echo number_format($grand_total_land, 3); ?></td>
                        <td class="text-center">-</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <div class="mt-5 d-none d-print-block">
            <div class="row">
                <div class="col-6">
                    <br><br>
                    <p>..........................................<br>Prepared By (Admin)</p>
                </div>
                <div class="col-6 text-end">
                    <br><br>
                    <p>..........................................<br>Authorized Signature</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>