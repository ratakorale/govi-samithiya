<?php
session_start();
include 'db.php';

// Admin ආරක්ෂාව
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// 1. Password හෝ Username වෙනස් කිරීමේ Logic එක
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_username = $_POST['username'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!empty($new_password)) {
        if ($new_password === $confirm_password) {
            // Password එක Hash කරලා Save කිරීම (Security වැඩි කිරීමට)
            // $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // ඔයා දැනට පාවිච්චි කරන්නේ Plain Text නම් මෙය පාවිච්චි කරන්න:
            $stmt = $pdo->prepare("UPDATE users SET username = ?, password = ? WHERE id = ?");
            if ($stmt->execute([$new_username, $new_password, $admin_id])) {
                $success_msg = "Profile updated successfully!";
                logAction($pdo, 'SETTINGS_UPDATE', 0, "Admin changed security settings.");
            }
        } else {
            $error_msg = "Passwords do not match!";
        }
    } else {
        // Password එක වෙනස් කරන්නේ නැතිව Username විතරක් වෙනස් කිරීම
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        $stmt->execute([$new_username, $admin_id]);
        $success_msg = "Username updated!";
    }
}

// 2. Audit Logs ලබා ගැනීම (අන්තිම 10)
$logs = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 10")->fetchAll();
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f6; }
        .settings-card { background: white; border-radius: 15px; padding: 30px; border: none; }
        .log-table { font-size: 0.9rem; }
        .btn-agro { background-color: #1a5928; color: white; border-radius: 8px; }
        .btn-agro:hover { background-color: #14451f; color: white; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row">
        <div class="col-md-5 mb-4">
            <div class="settings-card shadow-sm">
                <h4 class="fw-bold mb-4 text-success"><i class="fas fa-user-shield me-2"></i> Admin Security</h4>
                
                <?php if($success_msg): ?>
                    <div class="alert alert-success"><?php echo $success_msg; ?></div>
                <?php endif; ?>
                <?php if($error_msg): ?>
                    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label text-muted">Username</label>
                        <input type="text" name="username" class="form-control" value="<?php echo $_SESSION['admin_name'] ?? 'admin'; ?>" required>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label text-muted">New Password</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current">
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-muted">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control">
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-agro w-100">Save Changes</button>
                    <a href="admin_dashboard.php" class="btn btn-light w-100 mt-2 border">Back to Dashboard</a>
                </form>
            </div>
        </div>

        <div class="col-md-7">
            <div class="settings-card shadow-sm">
                <h4 class="fw-bold mb-4 text-dark"><i class="fas fa-history me-2"></i> Recent Activity Logs</h4>
                <div class="table-responsive">
                    <table class="table table-hover log-table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date/Time</th>
                                <th>Action</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($logs as $log): ?>
                            <tr>
                                <td class="text-muted" style="width: 150px;"><?php echo date('M d, H:i', strtotime($log['created_at'])); ?></td>
                                <td><span class="badge bg-secondary"><?php echo $log['action']; ?></span></td>
                                <td><?php echo $log['details']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <small class="text-muted">* Only showing the last 10 activities.</small>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>