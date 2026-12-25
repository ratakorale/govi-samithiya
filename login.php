<?php
session_start();
include 'db.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // 1. Admin පරීක්ෂාව
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $admin = $stmt->fetch();

    if ($admin) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_role'] = 'admin';
        header("Location: admin_dashboard.php");
        exit();
    } else {
        // 2. Farmer පරීක්ෂාව
        $stmt_f = $pdo->prepare("SELECT * FROM farmers WHERE nic = ? AND password = ? AND is_active = 1");
        $stmt_f->execute([$username, $password]);
        $farmer = $stmt_f->fetch();

        if ($farmer) {
            $_SESSION['user_id'] = $farmer['id'];
            $_SESSION['farmer_nic'] = $farmer['nic'];
            $_SESSION['user_role'] = 'farmer';
            header("Location: farmer_profile.php");
            exit();
        } else {
            $error = "පරිශීලක නාමය හෝ මුරපදය වැරදියි.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="si">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ලොගින් වන්න | ගොවි කළමනාකරණ පද්ධතිය</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1523348837708-15d4a09cfac2?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-box {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            padding: 50px 40px;
            width: 100%;
            max-width: 420px;
            text-align: center;
            color: white;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background: #27ae60;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 35px;
            box-shadow: 0 0 25px rgba(39, 174, 96, 0.4);
        }

        .form-control {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            color: white;
            padding: 12px 20px;
            margin-bottom: 20px;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #2ecc71;
            color: white;
            box-shadow: none;
        }

        .btn-submit {
            background: #27ae60;
            border: none;
            border-radius: 15px;
            padding: 12px;
            font-weight: 600;
            width: 100%;
            transition: 0.3s;
        }

        .btn-submit:hover {
            background: #219150;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="login-box">
    <div class="icon-circle">
        <i class="fas fa-leaf text-white"></i>
    </div>
    <h3 class="fw-bold mb-1">ගොවි කළමනාකරණය</h3>
    <p class="small text-white-50 mb-4 text-uppercase">මීගසවැව ඒකාබද්ධ ගොවි සංවිධානය</p>

    <?php if($error): ?>
        <div class="alert alert-danger py-2 small border-0 bg-danger bg-opacity-25 text-white mb-4">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="text-start mb-1 small ms-2 text-white-50">පරිශීලක නාමය / NIC</div>
        <input type="text" name="username" class="form-control" placeholder="Username or NIC" required>
        
        <div class="text-start mb-1 small ms-2 text-white-50">මුරපදය</div>
        <input type="password" name="password" class="form-control" placeholder="Password" required>
        
        <button type="submit" class="btn btn-submit btn-success shadow">ඇතුළු වන්න</button>
    </form>

    <div class="mt-4">
        <a href="index.php" class="text-white-50 text-decoration-none small">
            <i class="fas fa-home me-1"></i> මුල් පිටුවට
        </a>
    </div>
</div>

</body>
</html>