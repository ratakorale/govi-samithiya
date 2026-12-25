<?php
session_start();
include 'db.php';

// ආරක්ෂාව: Admin පමණයි
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); exit();
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Attendance | Smart Agro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .scanner-container { max-width: 500px; margin: auto; padding: 20px; }
        #reader { border-radius: 20px; overflow: hidden; border: 5px solid #1a5928 !important; background: white; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .btn-agro { background: #1a5928; color: white; border-radius: 50px; transition: 0.3s; font-weight: bold; }
        .btn-agro:hover { background: #14461f; color: white; transform: translateY(-2px); }
        .result-card { border-radius: 15px; border: none; background: white; }
        .data-label { font-size: 12px; color: #888; text-transform: uppercase; font-weight: bold; }
        .data-value { font-size: 18px; color: #1a5928; font-weight: bold; }
    </style>
</head>
<body>

<audio id="success-sound" src="https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3" preload="auto"></audio>
<audio id="error-sound" src="https://assets.mixkit.co/active_storage/sfx/2873/2873-preview.mp3" preload="auto"></audio>

<div class="container mt-4 text-center">
    <h4 class="fw-bold text-success mb-4"><i class="fas fa-qrcode me-2"></i>ගොවි පැමිණීම සටහන් කරන්න</h4>
    
    <div class="scanner-container">
        <div id="reader"></div>
        
        <div id="scan-result" class="mt-4 d-none p-4 card result-card shadow-sm">
            <div class="row">
                <div class="col-6 border-end">
                    <div class="data-label">ගොවි අංකය</div>
                    <div id="display-id" class="data-value">-</div>
                </div>
                <div class="col-6">
                    <div class="data-label">NIC අංකය</div>
                    <div id="display-nic" class="data-value">-</div>
                </div>
            </div>
            <hr>
            <button id="confirmBtn" onclick="saveAttendance()" class="btn btn-agro w-100 py-2 shadow-sm">
                <i class="fas fa-check-circle me-2"></i>පැමිණීම තහවුරු කරන්න
            </button>
            <button onclick="location.reload()" class="btn btn-link btn-sm mt-2 text-decoration-none text-muted">
                <i class="fas fa-redo me-1"></i>නැවත Scan කරන්න
            </button>
        </div>
    </div>
    
    <div class="mt-4">
        <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-4">
            <i class="fas fa-arrow-left me-2"></i>ආපසු පාලක පුවරුවට
        </a>
    </div>
</div>

<script>
    let lastScannedData = null;

    function onScanSuccess(decodedText, decodedResult) {
        if(decodedText !== lastScannedData) {
            lastScannedData = decodedText;
            
            // Format parsing: ID-NIC
            let dataParts = decodedText.split('-');
            let farmerId = dataParts[0] || "Unknown";
            let farmerNic = dataParts[1] || "Unknown";

            document.getElementById('scan-result').classList.remove('d-none');
            document.getElementById('display-id').innerText = "#" + farmerId;
            document.getElementById('display-nic').innerText = farmerNic;
            
            html5QrcodeScanner.clear();
            if (navigator.vibrate) navigator.vibrate(100);
        }
    }

    let html5QrcodeScanner = new Html5QrcodeScanner("reader", { 
        fps: 20, 
        qrbox: {width: 250, height: 250},
        rememberLastUsedCamera: true
    }, false);
    
    html5QrcodeScanner.render(onScanSuccess);

    function saveAttendance() {
        if(!lastScannedData) return;

        const btn = document.getElementById('confirmBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>සටහන් කරමින්...';

        let formData = new URLSearchParams();
        formData.append('farmer_qr', lastScannedData);

        fetch('process_attendance.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: formData.toString()
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                // Play Success Sound
                document.getElementById('success-sound').play();

                Swal.fire({
                    icon: 'success',
                    title: 'සාර්ථකයි!',
                    text: data.message,
                    confirmButtonColor: '#1a5928',
                    confirmButtonText: 'හරි',
                    showConfirmButton: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        location.reload();
                    }
                });
            } else {
                // Play Error Sound
                document.getElementById('error-sound').play();
                
                Swal.fire({
                    icon: 'error',
                    title: 'අසාර්ථකයි!',
                    text: data.message,
                    confirmButtonColor: '#d33',
                    confirmButtonText: 'නැවත උත්සාහ කරන්න'
                });
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>පැමිණීම තහවුරු කරන්න';
            }
        })
        .catch(err => {
            document.getElementById('error-sound').play();
            Swal.fire('දෝෂයකි!', 'සර්වර් එක සමඟ සම්බන්ධ විය නොහැක.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-circle me-2"></i>පැමිණීම තහවුරු කරන්න';
        });
    }
</script>
</body>
</html>