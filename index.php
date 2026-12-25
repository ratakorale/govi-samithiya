<?php 
session_start();
include 'db.php'; 

// 1. පණිවිඩ පද්ධතිය (Notification Banner)
$farmer_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
$notif_sql = "SELECT * FROM messages WHERE receiver_id IS NULL";
if ($farmer_id) { $notif_sql .= " OR receiver_id = :fid"; }
$notif_sql .= " ORDER BY created_at DESC LIMIT 1";
$notif_stmt = $pdo->prepare($notif_sql);
if ($farmer_id) { $notif_stmt->execute(['fid' => $farmer_id]); } else { $notif_stmt->execute(); }
$notif_msg = $notif_stmt->fetch();

// 2. සංඛ්‍යාලේඛන
$total_m_count = $pdo->query("SELECT COUNT(DISTINCT nic) FROM farmers WHERE nic != ''")->fetchColumn();
$total_l_count = $pdo->query("SELECT COUNT(*) FROM farmers")->fetchColumn();

// 3. Login Button Logic
$login_url = "login.php";
$login_text = "Login";
if(isset($_SESSION['user_role'])){
    $login_text = "Dashboard";
    $login_url = ($_SESSION['user_role'] == 'admin') ? "admin_dashboard.php" : "farmer_profile.php";
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <link rel="icon" type="image/png" href="assets/logo.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>මීගසවැව ගොවි පද්ධතිය</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary-green: #1b4332; --accent-green: #40916c; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #f8f9fa; }
        .navbar { background-color: var(--primary-green) !important; }
        .hero-section { background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1350&q=80'); 
                        background-size: cover; padding: 80px 0; text-align: center; color: white; }
        .nav-tabs .nav-link { color: var(--primary-green); font-weight: bold; }
        .nav-tabs .nav-link.active { background-color: var(--primary-green) !important; color: white !important; border: none; }
        .leader-card { border: none; border-radius: 15px; transition: 0.3s; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .leader-card:hover { transform: translateY(-5px); }
    </style>
</head>
<body>

<?php if ($notif_msg): ?>
    <div style="background: <?= ($notif_msg['type'] == 'warning') ? '#d9534f' : '#0275d8' ?>; color: white; padding: 10px; text-align: center;">
        <marquee scrollamount="6">📢 <?= $notif_msg['message'] ?></marquee>
    </div>
<?php endif; ?>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#"><i class="fas fa-seedling text-warning"></i> ගොවි පද්ධතිය</a>
        <a href="<?= $login_url ?>" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold shadow-sm ms-auto">
            <i class="fas fa-user-circle"></i> <?= $login_text ?>
        </a>
    </div>
</nav>

<section class="hero-section">
    <div class="container">
        <h1 class="display-5 fw-bold">මීගසවැව ඒකාබද්ධ ගොවි සංවිධානය</h1>
        <div class="d-flex justify-content-center gap-3 mt-3">
            <div class="badge bg-light text-dark p-2 px-3 rounded-pill">සාමාජිකයින්: <?= $total_m_count ?></div>
            <div class="badge bg-light text-dark p-2 px-3 rounded-pill">ඉඩම් කොටස්: <?= $total_l_count ?></div>
        </div>
    </div>
</section>

<div class="container mt-5">
    <ul class="nav nav-tabs nav-justified mb-4 shadow-sm rounded" id="mainTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="search-tab" data-bs-toggle="tab" data-bs-target="#search-content" type="button"><i class="fas fa-search"></i> දත්ත සෙවීම</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="leaders-tab" data-bs-toggle="tab" data-bs-target="#leaders-content" type="button"><i class="fas fa-users"></i> නායකත්ව මණ්ඩලය</button>
        </li>
    </ul>

    <div class="tab-content" id="mainTabsContent">
        <div class="tab-pane fade show active" id="search-content">
            <div class="card shadow-sm border-0 p-4 rounded-4">
                <form action="index.php" method="GET" class="row g-2 mb-4">
                    <div class="col-md-10">
                        <input type="text" name="q" class="form-control rounded-pill px-4" placeholder="නම හෝ හැඳුනුම්පත් අංකය ඇතුළත් කරන්න..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-success w-100 rounded-pill fw-bold">සොයන්න</button>
                    </div>
                </form>

                <?php if(isset($_GET['q']) && !empty($_GET['q'])): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr><th>SN</th><th>නම</th><th>හැඳුනුම්පත</th><th>ප්‍රමාණය (හෙක්)</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $q = $_GET['q'];
                            // Limit 20 එකතු කර ඇත
                            $stmt = $pdo->prepare("SELECT * FROM farmers WHERE name LIKE ? OR nic LIKE ? LIMIT 20");
                            $stmt->execute(["%$q%", "%$q%"]);
                            $results = $stmt->fetchAll();
                            
                            if($results):
                                foreach($results as $row): ?>
                                    <tr>
                                        <td><?= $row['sn'] ?></td>
                                        <td class="fw-bold"><?= $row['name'] ?></td>
                                        <td><?= $row['nic'] ?></td>
                                        <td><?= $row['land_area_hectare'] ?></td>
                                    </tr>
                                <?php endforeach;
                            else:
                                echo "<tr><td colspan='4' class='text-center text-danger'>කිසිදු දත්තයක් හමු නොවීය.</td></tr>";
                            endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="leaders-content">
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="card leader-card p-4">
                        <i class="fas fa-user-tie fa-3x text-success mb-3"></i>
                        <h5 class="fw-bold">සභාපති</h5>
                        <p class="text-muted">එස්. තිලකරත්න මහතා</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card leader-card p-4">
                        <i class="fas fa-user-edit fa-3x text-success mb-3"></i>
                        <h5 class="fw-bold">ලේකම්</h5>
                        <p class="text-muted">යූ.බී. හේමමාණිකේ මහත්මිය</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card leader-card p-4">
                        <i class="fas fa-coins fa-3x text-success mb-3"></i>
                        <h5 class="fw-bold">භාණ්ඩාගාරික</h5>
                        <p class="text-muted">ජේ.එම්. ප්‍රේමතිලක මහතා</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-white text-center py-4 mt-5">
    <p class="mb-0 small">© 2026 මීගසවැව ඒකාබද්ධ ගොවි සංවිධානය</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    if(window.location.search.includes('q=')) {
        var searchTab = new bootstrap.Tab(document.querySelector('#search-tab'));
        searchTab.show();
    }
</script>
</body>
</html>