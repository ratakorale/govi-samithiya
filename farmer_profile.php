<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'farmer') {
    header("Location: login.php"); exit();
}

$farmer_id = $_SESSION['user_id'];
$farmer_nic = $_SESSION['farmer_nic'];

// --- WEATHER API (Original Feature) ---
$apiKey = "dc07317847a9d498493e9f278df72723"; 
$city = "Meegaswewa"; 
$apiUrl = "https://api.openweathermap.org/data/2.5/weather?q=$city&units=metric&lang=si&appid=$apiKey";
$weatherData = @file_get_contents($apiUrl);
$temp = "31"; $desc = "අහස වලාකුළින් බරයි"; $icon = "02d"; $hum = "65"; $wind = "3.2";

if ($weatherData) {
    $w = json_decode($weatherData);
    $temp = round($w->main->temp);
    $desc = $w->weather[0]->description;
    $icon = $w->weather[0]->icon;
    $hum = $w->main->humidity;
    $wind = $w->wind->speed;
}

// --- NEW: PENALTY DATA ---
$stmt_penalty = $pdo->prepare("SELECT SUM(amount) FROM penalties WHERE farmer_id = ? AND status = 'Pending'");
$stmt_penalty->execute([$farmer_id]);
$total_penalty = $stmt_penalty->fetchColumn() ?: 0;

// --- ACTIONS: ඉල්ලීම් යැවීම (Original Feature) ---
if(isset($_POST['send_request'])) {
    $cat = $_POST['category'];
    $msg = $_POST['request_msg'];
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, title, message, type, category, status) VALUES (?, 1, 'ගොවි ඉල්ලීම', ?, 'request', ?, 'Pending')");
    if($stmt->execute([$farmer_id, $msg, $cat])) {
        header("Location: farmer_profile.php?status=sent"); exit();
    }
}

// --- DATA RETRIEVAL (Original Feature) ---
$stmt_land = $pdo->prepare("SELECT * FROM farmers WHERE nic = ?");
$stmt_land->execute([$farmer_nic]);
$lands = $stmt_land->fetchAll();
$main_data = $lands[0];
$total_ha = 0;
foreach($lands as $l) { $total_ha += $l['land_area_hectare']; }

$notifs = $pdo->prepare("SELECT * FROM messages WHERE (receiver_id = ? OR receiver_id IS NULL) AND type != 'request' ORDER BY created_at DESC LIMIT 3");
$notifs->execute([$farmer_id]);
$all_notifs = $notifs->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ගොවි පද්ධතිය | Roy Nova</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root { --agro-green: #1a5928; }
        body { background-color: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .nav-agro { background: var(--agro-green); color: white; padding: 15px; }
        .card { border-radius: 15px; border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.05); transition: 0.3s; }
        .weather-box { background: linear-gradient(135px, #1e3c72 0%, #2a5298 100%) !important; color: #ffffff !important; border-radius: 20px; padding: 25px; }
        .btn-agro { background: var(--agro-green); color: white; border-radius: 50px; padding: 10px 25px; }
        .status-badge { font-size: 10px; padding: 3px 10px; border-radius: 20px; }
    </style>
</head>
<body>

<div class="nav-agro d-flex justify-content-between align-items-center mb-4 text-white">
    <h5 class="mb-0 fw-bold px-3"><i class="fas fa-leaf me-2 text-warning"></i>Smart AGRO</h5>
    <div class="small px-3 text-white">
        <span class="me-3"><?= htmlspecialchars($main_data['name']) ?></span>
        <a href="logout.php" class="text-white"><i class="fas fa-power-off"></i></a>
    </div>
</div>

<div class="container pb-5">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="weather-box mb-4 shadow">
                <div class="d-flex justify-content-between align-items-start">
                    <div><h5 class="fw-bold mb-0">Meegaswewa</h5><p class="small opacity-75 mb-0"><?= date('l, d M') ?></p></div>
                    <img src="https://openweathermap.org/img/wn/<?= $icon ?>@2x.png" width="60">
                </div>
                <div class="text-center mt-3"><h1 class="display-3 fw-bold mb-0"><?= $temp ?>°C</h1><p class="mb-3 text-capitalize"><?= $desc ?></p>
                <div class="d-flex justify-content-around small"><div><i class="fas fa-tint text-info me-1"></i> <?= $hum ?>%</div><div><i class="fas fa-wind text-warning me-1"></i> <?= $wind ?> m/s</div></div></div>
            </div>

            <div class="card p-4 mb-4 border-start border-danger border-5 shadow-sm">
                <h6 class="fw-bold text-danger"><i class="fas fa-exclamation-triangle me-2"></i>දඩ මුදල් (Penalties)</h6>
                <div class="bg-light p-3 rounded mt-2">
                    <span class="small">ගෙවීමට ඇති මුදල:</span>
                    <h4 class="fw-bold text-danger mb-0">රු. <?= number_format($total_penalty, 2) ?></h4>
                </div>
            </div>

            <div class="card p-4 mb-4 text-center">
                <div class="mb-3"><i class="fas fa-id-card fa-3x text-primary"></i></div>
                <h6 class="fw-bold">මගේ ගොවි හැඳුනුම්පත</h6>
                <a href="generate_id.php?id=<?= $main_data['id'] ?>" class="btn btn-primary btn-sm w-100 rounded-pill mt-2">Download ID Card</a>
            </div>

            <div class="card p-4 mb-4 border-start border-warning border-5 shadow-sm">
                <h6 class="fw-bold"><i class="fas fa-calculator me-2 text-warning"></i>පොහොර සහනාධාරය</h6>
                <div class="bg-light p-3 rounded mt-3">
                    <div class="d-flex justify-content-between small"><span>බිම් ප්‍රමාණය:</span><span class="fw-bold"><?= $total_ha ?> Ha</span></div>
                    <div class="d-flex justify-content-between"><span>ලැබිය යුතු මිටි:</span><span class="h5 fw-bold text-success"><?= $total_ha * 4 ?> Bags</span></div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card p-4 mb-4 shadow-sm">
                <h6 class="fw-bold mb-3"><i class="fas fa-paper-plane me-2 text-success"></i>නව ඉල්ලීමක් යොමු කරන්න</h6>
                <form method="POST"><div class="row g-2">
                <div class="col-md-4"><select name="category" class="form-select border-0 bg-light rounded-pill px-3 shadow-sm">
                <option>වතුර සම්බන්ධ</option><option>පොහොර සම්බන්ධ</option><option>බීජ සම්බන්ධ</option><option>වෙනත්</option></select></div>
                <div class="col-md-8"><input type="text" name="request_msg" class="form-control border-0 bg-light rounded-pill px-3 shadow-sm" placeholder="පණිවිඩය..." required></div>
                <div class="col-12 mt-3 text-end"><button type="submit" name="send_request" class="btn btn-agro px-5 shadow">ඉල්ලීම යවන්න</button></div>
                </div></form>
            </div>

            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card p-4 h-100"><h6 class="fw-bold mb-3 text-primary">ඉල්ලීම් තත්ත්වය</h6>
                    <table class="table table-sm small align-middle"><tbody>
                    <?php $my_reqs = $pdo->prepare("SELECT * FROM messages WHERE sender_id = ? AND type='request' ORDER BY id DESC LIMIT 4");
                    $my_reqs->execute([$farmer_id]); foreach($my_reqs->fetchAll() as $mr): ?>
                    <tr><td><?= $mr['category'] ?></td><td class="text-end"><span class="status-badge <?= $mr['status'] == 'Pending' ? 'bg-warning text-dark' : 'bg-success text-white' ?>"><?= $mr['status'] ?></span></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                </div>
                <div class="col-md-6">
                    <div class="card p-4 h-100 border-top border-warning border-4"><h6 class="fw-bold mb-3">දැනුම්දීම් (Notifs)</h6>
                    <?php foreach($all_notifs as $an): ?><div class="bg-light p-2 rounded mb-2" style="font-size: 11px;"><strong><?= $an['title'] ?></strong><br><?= $an['message'] ?></div><?php endforeach; ?></div>
                </div>
            </div>

            <div class="card p-4 mt-4"><h6 class="fw-bold mb-3 text-success">වගා බිම් විස්තර</h6>
            <div class="table-responsive"><table class="table table-sm text-center small"><thead class="table-light"><tr><th>PLR No</th><th>Area (Ha)</th><th>Location</th></tr></thead>
            <tbody><?php foreach($lands as $land): ?><tr><td class="fw-bold"><?= $land['plr_no'] ?></td><td><?= $land['land_area_hectare'] ?></td><td><?= $land['location'] ?></td></tr><?php endforeach; ?></tbody>
            </table></div></div>
        </div>
    </div>
</div>
<script>
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'sent') { Swal.fire({ icon: 'success', title: 'සාර්ථකයි!', text: 'ඉල්ලීම යොමු කළා.', timer: 2000, showConfirmButton: false }); }
</script>
</body>
</html>