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
    
    $sql1 = "INSERT INTO StupersonalInfo 
             (gender, education, school, province) 
             VALUES (?, ?, ?, ?)";
    
    // ทำความสะอาดข้อมูลก่อนบันทึก
    $school = $_POST['school'] ?? '';
    $province = $_POST['province'] ?? '';
    
    // ลบอักขระพิเศษที่อาจทำให้เกิดปัญหา

    $stmt1 = $pdo->prepare($sql1);
    $stmt1->execute([
        $_POST['gender'] ?? '',
        $_POST['education'] ?? '',
        $school,
        $province
    ]);
    
    $StuID = $pdo->lastInsertId();

    // 2. บันทึกข้อมูลตอนที่ 2 - ปัจจัยที่มีผลต่อการเลือกเรียน

    $sql2 = "INSERT INTO parttwo_stu 
             (StuID, reputation, locationU, promotion, modern, teaching_quality, 
              employment_rate, cost, quota, idol, advice, job_market, extra_activities, 
              ethics, teacher_experience, teaching_tools, hands_on, facility, 
              environment, computers, internet, lab_equipment, programming, ai, 
              data_science, network, iot, problem_solving, teamwork, communication, 
              higher_study, government, private_sector) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    

    // ฟังก์ชันแปลงค่ารายการเลือกเป็นตัวเลข
    function getRadioValue($fieldName) {
        return isset($_POST[$fieldName]) ? intval($_POST[$fieldName]) : 0;
    }

    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute([
        $StuID,
        getRadioValue('reputation'),
        getRadioValue('locationU'),
        getRadioValue('promotion'),
        getRadioValue('modern'),
        getRadioValue('teaching_quality'),
        getRadioValue('employment_rate'),
        getRadioValue('cost'),
        getRadioValue('quota'),
        getRadioValue('idol'),
        getRadioValue('advice'),
        getRadioValue('job_market'),
        getRadioValue('extra_activities'),
        getRadioValue('ethics'),
        getRadioValue('teacher_experience'),
        getRadioValue('teaching_tools'),
        getRadioValue('hands_on'),
        getRadioValue('facility'),
        getRadioValue('environment'),
        getRadioValue('computers'),
        getRadioValue('internet'),
        getRadioValue('lab_equipment'),
        getRadioValue('programming'),
        getRadioValue('ai'),
        getRadioValue('data_science'),
        getRadioValue('network'),
        getRadioValue('iot'),
        getRadioValue('problem_solving'),
        getRadioValue('teamwork'),
        getRadioValue('communication'),
        getRadioValue('higher_study'),
        getRadioValue('government'),
        getRadioValue('private_sector')
    ]);

    // 3. บันทึกข้อเสนอแนะ (ตอนที่ 3)
    if (!empty($_POST['suggestions'])) {
        $suggestions = $_POST['suggestions'] ?? '';
        
        $sql3 = "INSERT INTO stu_suggestion (StuID, stu_suggestion) VALUES (?, ?)";
        $stmt3 = $pdo->prepare($sql3);
        $stmt3->execute([$StuID, $suggestions]);
    }


    $pdo->commit();
    
    // **Redirect ไปหน้า window.html**
    header("Location: window.html");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    echo "เกิดข้อผิดพลาด: " . $e->getMessage();
}
 /*   
    echo json_encode([
        'success' => true, 
        'message' => 'บันทึกข้อมูลสำเร็จ! ขอบคุณสำหรับการตอบแบบสอบถาม', 
        'StuID' => $StuID
    ]);


} catch (Exception $e) {
    $pdo->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
    ]);
}*/
?>