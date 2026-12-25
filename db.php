<?php
$host = 'localhost';
$db   = 'govi_db';
$user = 'root';
$pass = '7210'; 
$charset = 'utf8mb4';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=$charset", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("සම්බන්ධතාවය අසාර්ථකයි: " . $e->getMessage());
}
function logAction($pdo, $action, $farmer_id, $details) {
    $admin_id = $_SESSION['user_id'] ?? 0;
    $admin_name = $_SESSION['admin_name'] ?? 'System';
    
    $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_id, admin_name, action, target_farmer_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$admin_id, $admin_name, $action, $farmer_id, $details]);
}
?>