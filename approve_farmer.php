<?php
session_start();
include 'db.php';

// Admin ආරක්ෂාව පරීක්ෂාව
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    die("අනවසර ප්‍රවේශයකි.");
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // 1. ගොවියාගේ නම ලබා ගනිමු
    $get_f = $pdo->prepare("SELECT name FROM farmers WHERE id = ?");
    $get_f->execute([$id]);
    $farmer = $get_f->fetch(PDO::FETCH_ASSOC);

    if ($farmer) {
        $farmer_name = $farmer['name'];

        // 2. අලුත් Strong Password එකක් Generate කිරීම (අකුරු සහ ඉලක්කම් 8ක්)
        $new_password = substr(bin2hex(random_bytes(4)), 0, 8); 
        
        // පද්ධතියේ password hashing (password_hash) භාවිතා කරන්නේ නම් මෙය පාවිච්චි කරන්න:
        // $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        // නමුත් දැනට ඔයා පාවිච්චි කරන්නේ Plain text නම්:
        $db_password = $new_password; 

        // 3. Status එක 1 (Active) කිරීම සහ අලුත් Password එක Update කිරීම
        $stmt = $pdo->prepare("UPDATE farmers SET is_active = 1, password = ? WHERE id = ?");
        
        if ($stmt->execute([$db_password, $id])) {
            
            // --- LOG WRITING ---
            $action = "ACCOUNT_APPROVAL";
            $details = "Admin approved '$farmer_name'. New Password generated: $new_password";
            logAction($pdo, $action, $id, $details);
            // -------------------

            // JavaScript Alert එකක් මගින් Password එක පෙන්වා නැවත Dashboard එකට යැවීම
            echo "<script>
                alert('Account Approved Success!\\n\\nFarmer: " . addslashes($farmer_name) . "\\nNew Password: " . $new_password . "\\n\\nPlease tell this password to the farmer.');
                window.location.href = 'admin_dashboard.php?status=approved';
            </script>";
            exit();
        }
    } else {
        echo "ගොවියා සොයාගත නොහැක.";
    }
}
?>