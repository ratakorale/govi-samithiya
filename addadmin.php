<?php
// add_admin.php

// 1. Password එක Hash කිරීම (Plain text ලෙස සුරැකීම ඉතා අන්තරාදායකයි)
$new_username = "Roy_Nova_Admin"; 
$new_password = "SecurePassword123@"; // අලුත් මුරපදය
$hashed_password = password_hash($new_password, PASSWORD_BCRYPT);

try {
    $db = new PDO("mysql:host=localhost;dbname=your_database_name", "username", "password");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Transaction එකක් ආරම්භ කිරීම (දත්ත දෙකම නිවැරදිව සිදු වීමට)
    $db->beginTransaction();

    // පියවර 1: දැනට සිටින සියලුම Active Admin ලා 'ex_admin' කිරීම
    $updateStmt = $db->prepare("UPDATE admins SET role = 'ex_admin' WHERE role = 'active'");
    $updateStmt->execute();

    // පියවර 2: අලුත් Admin ව ඇතුළත් කිරීම
    $insertStmt = $db->prepare("INSERT INTO admins (username, password, role) VALUES (?, ?, 'active')");
    $insertStmt->execute([$new_username, $hashed_password]);

    // සියල්ල සාර්ථක නම් දත්ත සුරැකීම
    $db->commit();
    echo "අලුත් Admin සාර්ථකව ඇතුළත් කළා. පැරණි අය දැන් Ex-Admins ලා වේ.";

} catch (Exception $e) {
    $db->rollBack();
    echo "දෝෂයක් සිදු විය: " . $e->getMessage();
}
?>