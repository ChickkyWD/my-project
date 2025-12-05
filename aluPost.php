<?php
include "connect.php";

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
    // เริ่ม transaction
    $pdo->beginTransaction();

    // รับข้อมูลจาก POST และทำความสะอาด
    $gender = trim($_POST['gender'] ?? '');
    $age_range = trim($_POST['age_range'] ?? '');
    $employment_status = trim($_POST['employment_status'] ?? '');
    $job_type = trim($_POST['job_type'] ?? '');
    $job_type_other = trim($_POST['job_type_other'] ?? '');

    $employment_status_mapping = [
        'ว่างงาน' => 'ว่างงาน',
        'ทำงาน' => 'ทำงาน',
        'ศึกษาต่อในระดับที่สูงขึ้น' => 'ศึกษาต่อในระดับที่สูงขึ้น'
    ];

if (isset($employment_status_mapping[$employment_status])) {
    $employment_status = $employment_status_mapping[$employment_status];
}
else {
    $employment_status = 'ทำงาน'; // ค่า default กันพลาด
}

    // แก้ไขค่า job_type ให้ตรงกับ ENUM ในฐานข้อมูล
    $job_type_mapping = [
        'เจ้าของกิจการ/ธุรกิจส่วนตัว' => 'เจ้าของกิจการ/ธุรกิจส่วนตัว',
        'รับราชการ/พนักงานราชการ' => 'รับราชการ/พนักงานราชการ',
        'พนักงานบริษัทเอกชน' => 'พนักงานบริษัทเอกชน',
        'พนักงานรัฐวิสาหกิจ' => 'พนักงานรัฐวิสาหกิจ',
        'อาชีพอื่นๆ(โปรดระบุ)' => 'อาชีพอื่นๆ(โปรดระบุ)'
    ];
    
    if (isset($job_type_mapping[$job_type])) {
        $job_type = $job_type_mapping[$job_type];
    }

    // ตรวจสอบข้อมูลที่จำเป็น
    if (empty($gender) || empty($age_range)) {
        throw new Exception('กรุณากรอกข้อมูลในตอนที่ 1 ให้ครบถ้วน');
    }

    // 1. บันทึกข้อมูลส่วนตัว (Part 1)
    $sql1 = "INSERT INTO AlupersonalInfo 
            (gender, age_range, employment_status, job_type, job_type_other) 
            VALUES (?, ?, ?, ?, ?)";
    
    $stmt1 = $pdo->prepare($sql1);
    $stmt1->execute([
        $gender, 
        $age_range, 
        $employment_status, 
        $job_type, 
        $job_type_other
    ]);
    
    $lastAluID = $pdo->lastInsertId();

    // 2. บันทึกข้อมูล Part 2 (แบบประเมิน)
    // ตรวจสอบว่ามีข้อมูล Part 2 หรือไม่
    if (isset($_POST['curriculum1'])) {
        $sql2 = "INSERT INTO parttwo_alu 
                (AluID, curriculum1, curriculum2, curriculum3, curriculum4, curriculum5, 
                 curriculum6, curriculum7, teacher1, teacher2, teacher3, teacher4, 
                 env1, env2, env3) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([
            $lastAluID,
            $_POST['curriculum1'] ?? '1',
            $_POST['curriculum2'] ?? '1',
            $_POST['curriculum3'] ?? '1',
            $_POST['curriculum4'] ?? '1',
            $_POST['curriculum5'] ?? '1',
            $_POST['curriculum6'] ?? '1',
            $_POST['curriculum7'] ?? '1',
            $_POST['teacher1'] ?? '1',
            $_POST['teacher2'] ?? '1',
            $_POST['teacher3'] ?? '1',
            $_POST['teacher4'] ?? '1',
            $_POST['env1'] ?? '1',
            $_POST['env2'] ?? '1',
            $_POST['env3'] ?? '1'
        ]);
    }

    // 3. บันทึกข้อมูล Part 3 (ทักษะและความรู้)
    // แปลง checkbox เป็นค่า integer (1 = เลือก, 0 = ไม่เลือก)
    $skill1 = isset($_POST['skills1']) ? 1 : 0;
    $skill2 = isset($_POST['skills2']) ? 1 : 0;
    $skill3 = isset($_POST['skills3']) ? 1 : 0;
    $skill4 = isset($_POST['skills4']) ? 1 : 0;
    $skill5 = isset($_POST['skills5']) ? 1 : 0;
    $skill6 = trim($_POST['skills6'] ?? '');
    
    $knowledge1 = isset($_POST['knowledge1']) ? 1 : 0;
    $knowledge2 = isset($_POST['knowledge2']) ? 1 : 0;
    $knowledge3 = isset($_POST['knowledge3']) ? 1 : 0;
    $knowledge4 = isset($_POST['knowledge4']) ? 1 : 0;
    $knowledge5 = isset($_POST['knowledge5']) ? 1 : 0;
    $knowledge6 = isset($_POST['knowledge6']) ? 1 : 0;
    $knowledge7 = isset($_POST['knowledge7']) ? 1 : 0;
    $knowledge8 = isset($_POST['knowledge8']) ? 1 : 0;
    $knowledge9 = isset($_POST['knowledge9']) ? 1 : 0;
    $knowledge10 = isset($_POST['knowledge10']) ? 1 : 0;
    $knowledge11 = isset($_POST['knowledge11']) ? 1 : 0;
    $knowledge12 = isset($_POST['knowledge12']) ? 1 : 0;
    $knowledge13 = isset($_POST['knowledge13']) ? 1 : 0;
    $knowledge14 = trim($_POST['knowledge14'] ?? '');

    $sql3 = "INSERT INTO partthree_alu 
            (AluID, skill1, skill2, skill3, skill4, skill5, skill6,
             knowledge1, knowledge2, knowledge3, knowledge4, knowledge5,
             knowledge6, knowledge7, knowledge8, knowledge9, knowledge10,
             knowledge11, knowledge12, knowledge13, knowledge14) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt3 = $pdo->prepare($sql3);
    $stmt3->execute([
        $lastAluID,
        $skill1, $skill2, $skill3, $skill4, $skill5, $skill6,
        $knowledge1, $knowledge2, $knowledge3, $knowledge4, $knowledge5,
        $knowledge6, $knowledge7, $knowledge8, $knowledge9, $knowledge10,
        $knowledge11, $knowledge12, $knowledge13, $knowledge14
    ]);

    // 4. บันทึกข้อเสนอแนะ (Part 4)
    $suggestion = trim($_POST['comments'] ?? '');
    if (!empty($suggestion)) {
        $sql4 = "INSERT INTO alu_suggestion (AluID, suggestion) VALUES (?, ?)";
        $stmt4 = $pdo->prepare($sql4);
        $stmt4->execute([$lastAluID, $suggestion]);
    }

    // commit transaction
    $pdo->commit();

 // **Redirect ไปหน้า window.html**
    header("Location:window.html");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    echo "เกิดข้อผิดพลาด: " . $e->getMessage();
}

?>