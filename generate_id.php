<?php
include 'db.php';

if(isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ?");
    $stmt->execute([$id]);
    $farmer = $stmt->fetch();

    if(!$farmer) {
        die("ගොවියා සොයාගත නොහැක.");
    }
    
    // QR එකට දාන දත්ත (ID සහ NIC)
    $qr_value = $farmer['id'] . "-" . $farmer['nic'];
} else {
    die("අවලංගු ඉල්ලීමකි.");
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ගොවි හැඳුනුම්පත | Roy Nova</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    
    <style>
        :root { --agro-green: #1a5928; }
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; display: flex; justify-content: center; align-items: center; min-height: 100vh; flex-direction: column; margin: 0; }
        
        /* ID Card Design */
        .id-card {
            width: 320px;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            text-align: center;
            border: 1px solid #ddd;
            position: relative;
        }
        
        .card-header { background: var(--agro-green); color: white; padding: 25px 20px; }
        .card-header h4 { margin: 0; letter-spacing: 1px; font-size: 20px; }
        
        .profile-img {
            width: 90px; height: 90px;
            background: #ffffff;
            border: 4px solid white;
            border-radius: 50%;
            margin: -45px auto 10px;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            color: #ccc;
        }
        
        .farmer-name { font-size: 19px; font-weight: bold; color: #2c3e50; margin: 5px 15px; }
        .farmer-id-tag { font-size: 13px; color: var(--agro-green); font-weight: bold; margin-bottom: 15px; }
        
        .info-container { width: 85%; margin: 10px auto; text-align: left; font-size: 13px; color: #555; }
        .info-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #eee; }
        .info-label { font-weight: bold; color: #888; }
        
        .qr-section { 
            background: #fdfdfd; 
            padding: 20px; 
            margin-top: 15px; 
            border-top: 1px solid #eee; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
        }
        
        #qrcode { margin-bottom: 10px; }
        
        .card-footer { background: #f8f9fa; padding: 10px; font-size: 10px; color: #aaa; font-weight: bold; text-transform: uppercase; }
        
        .btn-print {
            margin-top: 25px;
            padding: 12px 30px;
            background: var(--agro-green);
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            box-shadow: 0 5px 15px rgba(26,89,40,0.3);
            transition: 0.3s;
        }
        .btn-print:hover { transform: scale(1.05); background: #14461f; }

        @media print { .no-print { display: none; } body { background: white; } .id-card { box-shadow: none; border: 1px solid #000; } }
    </style>
</head>
<body>

    <div class="id-card">
        <div class="card-header">
            <h4>SMART AGRO</h4>
            <div style="font-size: 10px; opacity: 0.8;">ROY NOVA DIGITAL SOLUTIONS</div>
        </div>

        <div class="profile-img">
            <i class="fas fa-user fa-3x"></i>
        </div>

        <div class="farmer-name"><?= htmlspecialchars($farmer['name']) ?></div>
        <div class="farmer-id-tag">ගොවි අංකය: #<?= htmlspecialchars($farmer['id']) ?></div>

        <div class="info-container">
            <div class="info-row">
                <span class="info-label">ජා.හැ. අංකය (NIC)</span>
                <span><?= htmlspecialchars($farmer['nic']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">ලියාපදිංචි අංකය (PLR)</span>
                <span><?= htmlspecialchars($farmer['plr_no']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">ප්‍රදේශය</span>
                <span><?= htmlspecialchars($farmer['location']) ?></span>
            </div>
        </div>

        <div class="qr-section">
            <div id="qrcode"></div>
            <div style="font-size: 9px; color: #666; font-weight: bold; letter-spacing: 1px;">SCAN FOR ATTENDANCE</div>
        </div>

        <div class="card-footer">Authorized by Roy Nova Systems</div>
    </div>

    <div class="no-print">
        <button class="btn-print" onclick="window.print()">
            <i class="fas fa-print me-2"></i> Print ID Card
        </button>
        <br>
        <a href="manage_farmers.php" style="display: block; text-align: center; margin-top: 15px; color: #666; text-decoration: none; font-size: 14px;">Back to Dashboard</a>
    </div>

    <script type="text/javascript">
        // JavaScript එක හරහා QR Code එක සකස් කිරීම
        var qrcode = new QRCode(document.getElementById("qrcode"), {
            text: "<?= $qr_value ?>",
            width: 120,
            height: 120,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    </script>

</body>
</html>