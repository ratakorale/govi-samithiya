<?php
session_start();
include 'db.php';

// 1. ආරක්ෂාව: Admin පමණක් ඇතුල් කර ගැනීම
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php"); 
    exit();
}

// 2. AUTO-MAINTENANCE: දවස් 30කට වඩා පරණ පණිවිඩ ස්වයංක්‍රීයව මැකීම
$pdo->query("DELETE FROM messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");

// 3. ACTIONS (RESOLVE / DELETE / SEND)

// ඉල්ලීමක් විසඳූ බව (Resolved) සටහන් කිරීම
if (isset($_GET['resolve_id'])) {
    $pdo->prepare("UPDATE messages SET status = 'Resolved' WHERE id = ?")->execute([$_GET['resolve_id']]);
    header("Location: admin_messages.php?status=resolved"); exit();
}

// පණිවිඩයක් මැකීම
if (isset($_GET['delete_id'])) {
    $pdo->prepare("DELETE FROM messages WHERE id = ?")->execute([$_GET['delete_id']]);
    header("Location: admin_messages.php?status=deleted"); exit();
}

// නව පණිවිඩයක් හෝ නිවේදනයක් යැවීම
if (isset($_POST['send_msg'])) {
    $title = $_POST['title'];
    $msg = $_POST['message'];
    $type = $_POST['msg_type']; 
    $receiver = ($type == 'announcement') ? null : $_POST['farmer_id'];

    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, title, message, type, category) VALUES (1, ?, ?, ?, ?, 'Admin Message')");
    $stmt->execute([$receiver, $title, $msg, $type]);
    header("Location: admin_messages.php?status=sent"); exit();
}

// 4. ANALYTICS DATA: Chart එක සඳහා දත්ත ලබා ගැනීම
$p_count = $pdo->query("SELECT COUNT(*) FROM messages WHERE type='request' AND status='Pending'")->fetchColumn() ?: 0;
$r_count = $pdo->query("SELECT COUNT(*) FROM messages WHERE type='request' AND status='Resolved'")->fetchColumn() ?: 0;
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Messages | Govi System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body { background-color: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
        .card { border-radius: 15px; border: none; box-shadow: 0 4px 15px rgba(0,0,0,0.05); transition: 0.3s; }
        .card:hover { box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .table-container { max-height: 450px; overflow-y: auto; }
        .status-badge { font-size: 10px; padding: 5px 12px; border-radius: 20px; font-weight: bold; }
        .btn-rounded { border-radius: 50px; }
        .sticky-top { background: white; z-index: 10; }
    </style>
</head>
<body>

<div class="container mt-4 pb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold text-success mb-0"><i class="fas fa-tasks me-2"></i>පණිවිඩ සහ ඉල්ලීම් පාලනය</h4>
            <p class="text-muted small mb-0">ගොවීන්ගේ ගැටලු නිරීක්ෂණය සහ විසඳීම මෙතැනින් සිදුකරන්න.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="print_reports.php" target="_blank" class="btn btn-dark btn-rounded px-4 shadow-sm">
                <i class="fas fa-file-pdf me-2"></i>වාර්තාව (Report)
            </a>
            <a href="admin_dashboard.php" class="btn btn-outline-secondary btn-rounded"><i class="fas fa-home"></i></a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card p-4 h-100 text-center">
                <h6 class="fw-bold mb-4 text-muted">අද දින ප්‍රගතිය (Requests)</h6>
                <div style="max-width: 250px; margin: auto;">
                    <canvas id="statusChart"></canvas>
                </div>
                <div class="mt-4 d-flex justify-content-around small">
                    <span class="text-warning"><i class="fas fa-circle me-1"></i>Pending: <?= $p_count ?></span>
                    <span class="text-success"><i class="fas fa-circle me-1"></i>Resolved: <?= $r_count ?></span>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card p-4 h-100">
                <h6 class="fw-bold text-success mb-3"><i class="fas fa-paper-plane me-2"></i>නව පණිවිඩයක් යවන්න</h6>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="small fw-bold">පණිවිඩ වර්ගය</label>
                            <select name="msg_type" class="form-select rounded-pill" id="msgType" onchange="toggleFarmerSelect()">
                                <option value="announcement">📢 පොදු නිවේදනයක් (සියල්ලටම)</option>
                                <option value="private">📩 පෞද්ගලික පණිවිඩයක්</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="farmerSelectDiv" style="display:none;">
                            <label class="small fw-bold">ගොවියා තෝරන්න</label>
                            <select name="farmer_id" class="form-control select2-search">
                                <?php
                                $farmers = $pdo->query("SELECT id, name, nic FROM farmers WHERE is_active = 1")->fetchAll();
                                foreach($farmers as $f) echo "<option value='{$f['id']}'>{$f['name']} ({$f['nic']})</option>";
                                ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <input type="text" name="title" class="form-control rounded-pill" placeholder="මාතෘකාව (Title)" required>
                        </div>
                        <div class="col-12">
                            <textarea name="message" class="form-control rounded-4" rows="2" placeholder="පණිවිඩය මෙතැන ලියන්න..." required></textarea>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" name="send_msg" class="btn btn-success btn-rounded px-5 shadow-sm">යවන්න</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12">
            <div class="card p-4">
                <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-inbox me-2"></i>ලැබී ඇති ඉල්ලීම් (Farmer Requests)</h6>
                <div class="table-responsive table-container">
                    <table class="table table-hover align-middle">
                        <thead class="table-light sticky-top">
                            <tr class="small text-muted">
                                <th>ගොවියා / දිනය</th>
                                <th>වර්ගය</th>
                                <th style="width: 40%;">පණිවිඩය</th>
                                <th>තත්ත්වය</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $req_sql = "SELECT m.*, f.name, f.nic FROM messages m JOIN farmers f ON m.sender_id = f.id WHERE m.type='request' ORDER BY m.created_at DESC";
                            $all_reqs = $pdo->query($req_sql)->fetchAll();
                            
                            foreach($all_reqs as $r): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold small"><?= htmlspecialchars($r['name']) ?></div>
                                    <div class="text-muted" style="font-size: 10px;"><?= date('M d, H:i', strtotime($r['created_at'])) ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border small"><?= $r['category'] ?></span></td>
                                <td class="small text-muted"><?= htmlspecialchars($r['message']) ?></td>
                                <td>
                                    <?php if($r['status'] == 'Pending'): ?>
                                        <span class="status-badge bg-warning text-dark border border-warning shadow-sm">Pending</span>
                                    <?php else: ?>
                                        <span class="status-badge bg-success text-white border border-success shadow-sm">Resolved</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="btn-group">
                                        <?php if($r['status'] == 'Pending'): ?>
                                            <a href="?resolve_id=<?= $r['id'] ?>" class="btn btn-sm btn-success rounded-pill px-3 me-2" style="font-size: 10px;" onclick="return confirm('මෙය විසඳූ බව සටහන් කරන්නද?')">
                                                <i class="fas fa-check me-1"></i> Resolve
                                            </a>
                                        <?php endif; ?>
                                        <a href="?delete_id=<?= $r['id'] ?>" class="text-danger p-2" onclick="return confirm('මකන්නද?')"><i class="fas fa-trash-alt"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if(!$all_reqs) echo "<tr><td colspan='5' class='text-center py-4 text-muted small'>ලැබුණු ඉල්ලීම් කිසිවක් නැත.</td></tr>"; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // ගොවීන් සෙවීම (Select2)
    $('.select2-search').select2({ width: '100%', placeholder: "ගොවියා සොයන්න..." });

    // Doughnut Chart Analytics
    const ctx = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Resolved'],
            datasets: [{
                data: [<?= $p_count ?>, <?= $r_count ?>],
                backgroundColor: ['#f1c40f', '#2ecc71'],
                hoverOffset: 4,
                borderWidth: 0
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            cutout: '75%'
        }
    });

    // Notifications Handling
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('status')) {
        const s = urlParams.get('status');
        if (s === 'resolved') Swal.fire('සාර්ථකයි!', 'ඉල්ලීම විසඳූ බව සටහන් කළා.', 'success');
        if (s === 'sent') Swal.fire('යැවුණා!', 'පණිවිඩය සාර්ථකව නිකුත් කළා.', 'success');
        if (s === 'deleted') Swal.fire('මැකුවා!', 'දත්තය සාර්ථකව මකා දැමුවා.', 'info');
        window.history.replaceState({}, document.title, "admin_messages.php");
    }
});

function toggleFarmerSelect() {
    var type = document.getElementById('msgType').value;
    document.getElementById('farmerSelectDiv').style.display = (type === 'private') ? 'block' : 'none';
}
</script>
</body>
</html>