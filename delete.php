<?php
session_start();
include 'db.php';

if (isset($_GET['id']) && $_SESSION['user_role'] == 'admin') {
    $id = $_GET['id'];

    // 1. මැකීමට පෙර ගොවියාගේ නම ලබා ගනිමු
    $stmt_name = $pdo->prepare("SELECT name FROM farmers WHERE id = ?");
    $stmt_name->execute([$id]);
    $f_name = $stmt_name->fetchColumn();

    // 2. දත්තය මැකීම
    $stmt = $pdo->prepare("DELETE FROM farmers WHERE id = ?");
    
    if ($stmt->execute([$id])) {
        // --- LOG WRITING ---
        $action = "DATA_DELETION";
        $details = "Admin deleted record for farmer: $f_name (Farmer ID: $id)";
        logAction($pdo, $action, $id, $details);
        // -------------------

        header("Location: admin_dashboard.php?status=deleted");
    }
}
?>