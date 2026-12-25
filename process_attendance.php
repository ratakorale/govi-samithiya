<?php
// කිසිම හිස්තැනක් මෙතනට උඩින් තියන්න එපා
ob_start(); 
header('Content-Type: application/json');
include 'db.php';

$response = ['success' => false, 'message' => 'නොදන්නා දෝෂයකි.'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['farmer_qr'])) {
        
        $qr_raw = trim($_POST['farmer_qr']);
        
        // QR දත්ත වෙන් කිරීම (Format: ID-NIC)
        $parts = explode('-', $qr_raw);
        
        if (count($parts) >= 2) {
            $farmer_id = trim($parts[0]);
            $farmer_nic = trim($parts[1]);

            // 1. ගොවියා පද්ධතියේ සිටීදැයි බැලීම
            $stmt = $pdo->prepare("SELECT id, name FROM farmers WHERE id = ? AND nic = ?");
            $stmt->execute([$farmer_id, $farmer_nic]);
            $farmer = $stmt->fetch();

            if ($farmer) {
                $today = date('Y-m-d');
                $now_time = date('H:i:s');

                // 2. අද දිනට දැනටමත් පැමිණීම සටහන් කර ඇත්දැයි බැලීම
                $check = $pdo->prepare("SELECT id FROM attendance WHERE farmer_id = ? AND date = ?");
                $check->execute([$farmer['id'], $today]);
                
                if ($check->fetch()) {
                    $response = [
                        'success' => false, 
                        'message' => 'අද දින සඳහා දැනටමත් පැමිණීම සටහන් කර ඇත.'
                    ];
                } else {
                    // 3. පැමිණීම සටහන් කිරීම (meeting_date එකත් සමඟ)
                    // ඔයාගේ Database එකේ meeting_date column එක අනිවාර්ය නිසා මෙතනටත් $today යවනවා
                    $insert = $pdo->prepare("INSERT INTO attendance (farmer_id, date, time, meeting_date) VALUES (?, ?, ?, ?)");
                    
                    if ($insert->execute([$farmer['id'], $today, $now_time, $today])) {
                        $response = [
                            'success' => true, 
                            'message' => htmlspecialchars($farmer['name']) . ' ගේ පැමිණීම සාර්ථකව සටහන් කළා!'
                        ];
                    } else {
                        $response = ['success' => false, 'message' => 'දත්ත ඇතුළත් කිරීමේදී ගැටලුවක් ඇති විය.'];
                    }
                }
            } else {
                $response = ['success' => false, 'message' => 'ගොවියා හඳුනාගත නොහැක.'];
            }
        } else {
            $response = ['success' => false, 'message' => 'අවලංගු QR දත්ත ආකෘතියකි.'];
        }
    }
} catch (PDOException $e) {
    // Database error එකක් ආවොත් ඒක විස්තරාත්මකව පෙන්වයි
    $response = [
        'success' => false, 
        'message' => 'සර්වර් දෝෂයකි: ' . $e->getMessage()
    ];
}

ob_end_clean();
echo json_encode($response);
exit;