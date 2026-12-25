<?php
session_start();
include 'db.php';

// Admin ආරක්ෂාව තහවුරු කිරීම
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// දත්ත ලැබී ඇත්දැයි පරීක්ෂා කිරීම
if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status']; // 1 = Active/Approve, 0 = Deactivate

    try {
        // Database එකේ status එක Update කිරීම
        $stmt = $pdo->prepare("UPDATE farmers SET is_active = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        // සාර්ථක නම් නැවත ලැයිස්තුවට යොමු කිරීම
        header("Location: manage_farmers.php?update=success");
        exit();
    } catch (PDOException $e) {
        // දෝෂයක් ආවොත් පෙන්වීම
        die("Error updating status: " . $e->getMessage());
    }
} else {
    // දත්ත නැතිනම් ආපහු යැවීම
    header("Location: manage_farmers.php");
    exit();
}