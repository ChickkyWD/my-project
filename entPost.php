<?php
include 'connect.php';

// ตั้งค่า header สำหรับ JSON response
header('Content-Type: application/json; charset=utf-8');

// อนุญาต CORS หากจำเป็น
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// ตรวจสอบ method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'อนุญาตเฉพาะ method POST'
    ]);
    exit;
}


try {
    $pdo->beginTransaction();

    // 1. บันทึกข้อมูลส่วนตัว (ตอนที่ 1)
    $sql1 = "INSERT INTO EntpersonalInfo 
             (entGender, entAgeGroup, entEdu, entWorkType, entWorkStatus_Other, entWposition) 
             VALUES (?, ?, ?, ?, ?, ?)";
    
$entWposition = $_POST['entWposition'] ?? '';
$entWposition = preg_replace('/^็+/', '', $entWposition);

// debug ดูค่าก่อน insert
//var_dump($entWposition);

$stmt1 = $pdo->prepare($sql1);
$stmt1->execute([
    $_POST['entGender'] ?? '',
    $_POST['entAgeGroup'] ?? '',
    $_POST['entEdu'] ?? '',
    $_POST['entWorkType'] ?? '',
    $_POST['entWorkStatus_Other'] ?? '',
    $entWposition
]);

    
    $entID = $pdo->lastInsertId();

    // 2. บันทึกข้อมูลตอนที่ 2
    $sql2 = "INSERT INTO parttwo_ent 
             (EntID, P2_11, P2_12, P2_13, P2_14, P2_15, P2_16, P2_17, P2_18, P2_19, P2_110, P2_111, P2_112, P2_113, P2_114, P2_21, P2_22, P2_23, P2_24, P2_25, P2_26, P2_27, P2_28, P2_29, P2_210, P2_211, P2_212, P2_213, P2_214) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute([
        $entID,
    isset($_POST['P2_11']) ? '1' : '0',
    isset($_POST['P2_12']) ? '1' : '0',
    isset($_POST['P2_13']) ? '1' : '0',
    isset($_POST['P2_14']) ? '1' : '0',
    isset($_POST['P2_15']) ? '1' : '0',
    isset($_POST['P2_16']) ? '1' : '0',
    isset($_POST['P2_17']) ? '1' : '0',
    isset($_POST['P2_18']) ? '1' : '0',
    isset($_POST['P2_19']) ? '1' : '0',
    isset($_POST['P2_110']) ? '1' : '0',
    isset($_POST['P2_111']) ? '1' : '0',
    isset($_POST['P2_112']) ? '1' : '0',
    isset($_POST['P2_113']) ? '1' : '0',
    $_POST['P2_114'] ?? '',

    isset($_POST['P2_21']) ? '1' : '0',
    isset($_POST['P2_22']) ? '1' : '0',
    isset($_POST['P2_23']) ? '1' : '0',
    isset($_POST['P2_24']) ? '1' : '0',
    isset($_POST['P2_25']) ? '1' : '0',
    isset($_POST['P2_26']) ? '1' : '0',
    isset($_POST['P2_27']) ? '1' : '0',
    isset($_POST['P2_28']) ? '1' : '0',
    isset($_POST['P2_29']) ? '1' : '0',
    isset($_POST['P2_210']) ? '1' : '0',
    isset($_POST['P2_211']) ? '1' : '0',
    isset($_POST['P2_212']) ? '1' : '0',
    isset($_POST['P2_213']) ? '1' : '0',
    $_POST['P2_214'] ?? ''
    ]);

    // 3. บันทึกข้อมูลตอนที่ 3 (แปลงระดับความคิดเห็นเป็นตัวเลข)
    function convertRatingToNumber($rating) {
        $ratingMap = [
            'น้อยที่สุด' => 1,
            'น้อย' => 2,
            'ปานกลาง' => 3,
            'มาก' => 4,
            'มากที่สุด' => 5
        ];
        return $ratingMap[$rating] ?? 0;
    }

    $sql3 = "INSERT INTO partthree_ent 
             (EntID, P3_11, P3_12, P3_13, P3_14, P3_21, P3_22) 
             VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $stmt3 = $pdo->prepare($sql3);
    $stmt3->execute([
        $entID,
        convertRatingToNumber($_POST['P3_11'] ?? ''),
        convertRatingToNumber($_POST['P3_12'] ?? ''),
        convertRatingToNumber($_POST['P3_13'] ?? ''),
        convertRatingToNumber($_POST['P3_14'] ?? ''),
        convertRatingToNumber($_POST['P3_21'] ?? ''),
        convertRatingToNumber($_POST['P3_22'] ?? '')
    ]);

    // 4. บันทึกข้อมูลตอนที่ 4
    $sql4 = "INSERT INTO partfour_ent 
             (EntID, P4_11, P4_12, P4_13, P4_14, P4_15, P4_16, P4_17, P4_18, P4_19, P4_110,
              P4_21, P4_22, P4_23, P4_24, P4_25, P4_26, P4_27, P4_28, P4_29, P4_210, P4_211, P4_212, P4_213, P4_214) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt4 = $pdo->prepare($sql4);
    $stmt4->execute([
        $entID,
        isset($_POST['P4_11']) ? '1' : '0',
        isset($_POST['P4_12']) ? '1' : '0',
        isset($_POST['P4_13']) ? '1' : '0',
        isset($_POST['P4_14']) ? '1' : '0',
        isset($_POST['P4_15']) ? '1' : '0',
        isset($_POST['P4_16']) ? '1' : '0',
        isset($_POST['P4_17']) ? '1' : '0',
        isset($_POST['P4_18']) ? '1' : '0',
        isset($_POST['P4_19']) ? '1' : '0',
        $_POST['P4_110'] ?? '',
        isset($_POST['P4_21']) ? '1' : '0',
        isset($_POST['P4_22']) ? '1' : '0',
        isset($_POST['P4_23']) ? '1' : '0',
        isset($_POST['P4_24']) ? '1' : '0',
        isset($_POST['P4_25']) ? '1' : '0',
        isset($_POST['P4_26']) ? '1' : '0',
        isset($_POST['P4_27']) ? '1' : '0',
        isset($_POST['P4_28']) ? '1' : '0',
        isset($_POST['P4_29'] ) ? '1' : '0',
        isset($_POST['P4_210'] ) ? '1' : '0',
        isset($_POST['P4_211'] ) ? '1' : '0',
        isset($_POST['P4_212']) ? '1' : '0',
        isset($_POST['P4_213']) ? '1' : '0',
        $_POST['P4_214'] ?? ''
    ]);

    // 5. บันทึกข้อเสนอแนะ
    if (!empty($_POST['ent_suggestion'])) {
        $sql5 = "INSERT INTO ent_suggestions (EntID, ent_suggestion) VALUES (?, ?)";
        $stmt5 = $pdo->prepare($sql5);
        $stmt5->execute([$entID, $_POST['ent_suggestion']]);
    }

    $pdo->commit();
    
    // **Redirect ไปหน้า window.html**
    header("Location: window.html");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    echo "เกิดข้อผิดพลาด: " . $e->getMessage();
}

?>