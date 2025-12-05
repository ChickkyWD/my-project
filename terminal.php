<?php
// ไฟล์: combined_survey_report.php
include 'connect.php';
header('Content-Type: text/html; charset=utf-8');
date_default_timezone_set('Asia/Bangkok');
$current_time = date('d/m/Y');

// ฟังก์ชันนับจำนวน checkbox ที่ติ๊ก
function countSelections($data, $fields) {
    $counts = [];
    foreach ($fields as $field => $label) {
        $count = 0;
        foreach ($data as $row) {
            if (isset($row[$field]) && $row[$field] == '1') {
                $count++;
            }
        }
        $counts[$field] = ['label'=>$label, 'count'=>$count];
    }
    return $counts;
}

// ฟังก์ชันนับจำนวนคนที่เลือกแต่ละข้อ (ที่มีค่า = 1)
function countSelections3($data, $fields) {
    $counts = [];
    foreach ($fields as $field => $label) {
        $count = 0;
        foreach ($data as $row) {
            if (isset($row[$field]) && $row[$field] == 1) {
                $count++;
            }
        }
        $counts[$field] = ['label' => $label, 'count' => $count];
    }
    return $counts;
}

// ฟังก์ชันนับจำนวน checkbox และคำนวณ %
function countSelectionsPercent($data, $fields, $total) {
    $counts = [];
    foreach ($fields as $field => $label) {
        if (strpos(strtolower($label), 'อื่น') !== false) continue;
        $count = 0;
        foreach ($data as $row) {
            if (isset($row[$field]) && $row[$field] == '1') $count++;
        }
        $counts[$field] = ['label'=>$label, 'percent'=>$total > 0 ? round($count / $total * 100, 2) : 0];
    }
    return $counts;
}

// ฟังก์ชันดึงคะแนนเฉลี่ย
function getAvgScores($pdo, $fields, $table) {
    $results = [];
    foreach($fields as $field => $label){
        $stmt = $pdo->query("SELECT AVG($field) as avg_score FROM $table");
        $avg = floatval($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'] ?? 0);
        $results[$label] = $avg;
    }
    arsort($results);
    return $results;
}

// ดึงข้อมูลสำหรับส่วนต่างๆ
try {
    // ส่วน Alumni
    $stmt = $pdo->query("SELECT COUNT(AluID) as total FROM AlupersonalInfo");
    $alumni_total = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    $allGenders = ['ชาย', 'หญิง', 'เพศทางเลือก'];
    $stmt = $pdo->query("SELECT gender, COUNT(AluID) as count FROM AlupersonalInfo GROUP BY gender");
    $gendersData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $alumni_genderCounts = array_fill_keys($allGenders, 0);
    foreach ($gendersData as $g) {
        $alumni_genderCounts[$g['gender']] = (int)$g['count'];
    }

    // ดึงข้อมูลอายุทั้งหมด
    $stmt = $pdo->query("SELECT age_range FROM AlupersonalInfo");
    $ages = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $alumni_ageRanges = [
        'ต่ำกว่า 20 ปี' => 0,
        '21-25 ปี' => 0,
        '26-30 ปี' => 0,
        '31-35 ปี' => 0,
        'มากกว่า 35 ปี' => 0
    ];
    foreach ($ages as $age) {
        if ($age !== null && $age !== '') {
            $age = (int)$age;
            if ($age < 20) {
                $alumni_ageRanges['ต่ำกว่า 20 ปี']++;
            } elseif ($age >= 21 && $age <= 25) {
                $alumni_ageRanges['21-25 ปี']++;
            } elseif ($age >= 26 && $age <= 30) {
                $alumni_ageRanges['26-30 ปี']++;
            } elseif ($age >= 31 && $age <= 35) {
                $alumni_ageRanges['31-35 ปี']++;
            } else {
                $alumni_ageRanges['มากกว่า 35 ปี']++;
            }
        }
    }

    // อาชีพ
    $allWorkTypes = [
        'เจ้าของธุรกิจ/ธุรกิจส่วนตัว' => 0,
        'รับราชการ/พนักงานราชการ' => 0,
        'พนักงานบริษัทเอกชน' => 0,
        'พนักงานรัฐวิสาหกิจ' => 0,
        'อาชีพอื่นๆ(โปรดระบุ)' => 0
    ];
    $stmt = $pdo->query("SELECT job_type, COUNT(AluID) as count FROM AlupersonalInfo GROUP BY job_type");
    $careers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($careers as $c) {
        $workType = $c['job_type'];
        if (isset($allWorkTypes[$workType])) {
            $allWorkTypes[$workType] = $c['count'];
        }
    }
    $alumni_jobLabels = array_keys($allWorkTypes);
    $alumni_jobCounts = array_values($allWorkTypes);
    $alumni_jobPercents = array_map(function($c) use ($alumni_total) {
        return $alumni_total > 0 ? round(($c / $alumni_total) * 100, 2) : 0;
    }, $alumni_jobCounts);

    // ด้านหลักสูตร
    $strengthFields = [
        'curriculum1'=>'ความทันสมัยของเนื้อหารายวิชา',
        'curriculum2'=>'เนื้อหารายวิชาที่เรียนตรงกับความต้องการของตลาดแรงงาน',
        'curriculum3'=>'โครงสร้างหลักสูตรสามารถศึกษาให้จบได้ภายในระยะเวลาที่กำหนด',
        'curriculum4'=>'ความทันสมัยของเทคโนโลยีที่ใช้ในการเรียนการสอน',
        'curriculum5'=>'เมื่อสำเร็จการศึกษาสามารถบูรณาการความรู้ทางทฤษฎีและปฏิบัติ',
        'curriculum6'=>'หลักสูตรมีส่วนช่วยพํฒนา/ขัดเกลาให้ท่านเป็นคนดี มีคุณธรรม มีวินัย และมีความรับผิดชอบ',
        'curriculum7'=>'หลักสูตรยังเป็นที่ต้องการของตลาดแรงงาน'
    ];

    // ด้านอาจารย์ผู้สอน
    $weakFields = [
        'teacher1'=>'อาจารย์เน้นการเรียนการสอนที่ให้นักศีกษาได้ฝึกปฏิบัติงานจริง',
        'teacher2'=>'อาจารย์มีประสบการ ความรู้ในเนื้อหารายวิชาที่สอนเป็นอย่างดี สามารถถ่ายทอดความรู้ให้แก่ผู้เรียน',
        'teacher3'=>'มีจรรยาบรรณในวิชาชีพ และการมีบุคลิกภาพเป็นแบบอย่างแก่นักศึกษา',
        'teacher4'=>'อาจารย์ให้คำปรีกษาด้านวิชาการและการพัฒนาบัณฑิตศึกษาได้อย่างเหมาะสม'
    ];
    
    $environment = [
        'env1'=>'ห้องเรียนมีอุปกรณ์เหมาะสม เอื้อต่อการเรียนรู้และเพียงพอต่อการเรียน',
        'env2'=>'มีวินัย ตรงต่อเวลา และความรับผิดชอบ',
        'env3'=>'ห้องปฏิบัติการมีอุปกรณ์เหมาะสม เอื้อต่อการเรียนรู้ และเพียงพอต่อการเรียน',
    ];

    // ดึงข้อมูลทั้งหมดจากตาราง partthree_alu
    $stmt = $pdo->query("SELECT * FROM partthree_alu");
    $data3 = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ส่วนของทักษะ (skill1 - skill5)
    $skillFields = [
        'skill1' => 'ทักษะภาษาต่างประเทศ',
        'skill2' => 'ความเป็นผู้นำ',
        'skill3' => 'ทักษะการวิเคราะห์และแก้ปัญหา',
        'skill4' => 'การมีมนุษยสัมพันธ์/ทำงานเป็นทีม',
        'skill5' => 'อื่นๆ',
    ];

    $skillCounts = countSelections3($data3, $skillFields);

    // ส่วนของความรู้ (knowledge1 - knowledge13)
    $knowledgeFields = [
        'knowledge1' => 'สถาปัตยกรรมคอมพิวเตอร์ (Computer Architecture)',
        'knowledge2' => 'ระบบปฏิบัติการ (Operating Systems)',
        'knowledge3' => 'การพัฒนาซอฟต์แวร์ (Software Development) (IoT)',
        'knowledge4' => 'ระบบฐานข้อมูล (Database Systems)',
        'knowledge5' => 'เครือข่ายคอมพิวเตอร์ (Computer Networks)',
        'knowledge6' => 'ความมั่นคงปลอดภัยทางไซเบอร์ (Cyber Security)',
        'knowledge7' => 'การเรียนรู้ของเครื่องและปัญญาประดิษฐ์ (Machine Learning and Artificial Intelligence)',
        'knowledge8' => 'ระบบฝังตัว (Embedded Systems)',
        'knowledge9' => 'ทฤษฎีข้อมูลและการประมวลผลสัญญาณ (Information Theory and Signal Processing)',
        'knowledge10' => 'คณิตศาสตร์และสถิติ (Mathematics and Statistics)',
        'knowledge11' => 'หลักการวิศวกรรม (Engineering Principles)',
        'knowledge12' => 'การประมวลผลบนระบบคลาวด์ (Cloud Computing)',
        'knowledge13' => 'ความรู้ด้านอื่น ๆ'
    ];

    $knowledgeCounts = countSelections3($data3, $knowledgeFields);

    // ส่วน Entrepreneur
    $stmt = $pdo->query("SELECT COUNT(EntID) as total FROM EntpersonalInfo");
    $entrepreneur_total = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // เพศ
    $allGenders = ['ชาย', 'หญิง', 'เพศทางเลือก'];
    $stmt = $pdo->query("SELECT entGender, COUNT(EntID) as count FROM EntpersonalInfo GROUP BY entGender");
    $gendersData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $entrepreneur_genderCounts = array_fill_keys($allGenders, 0);
    foreach ($gendersData as $g) {
        $entrepreneur_genderCounts[$g['entGender']] = (int)$g['count'];
    }

    // อายุ
    $stmt = $pdo->query("SELECT entAgeGroup FROM EntpersonalInfo");
    $ages = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $entrepreneur_ageRanges = [
        'ต่ำกว่า 21 ปี' => 0,
        '21-30 ปี' => 0,
        '31-40 ปี' => 0,
        '41-50 ปี' => 0,
        '51-60 ปี' => 0,
        'มากกว่า 60 ปี' => 0
    ];
    foreach ($ages as $age) {
        if ($age !== null && $age !== '') {
            $age = (int)$age;
            if ($age < 21) $entrepreneur_ageRanges['ต่ำกว่า 21 ปี']++;
            elseif ($age <= 30) $entrepreneur_ageRanges['21-30 ปี']++;
            elseif ($age <= 40) $entrepreneur_ageRanges['31-40 ปี']++;
            elseif ($age <= 50) $entrepreneur_ageRanges['41-50 ปี']++;
            elseif ($age <= 60) $entrepreneur_ageRanges['51-60 ปี']++;
            else $entrepreneur_ageRanges['มากกว่า 60 ปี']++;
        }
    }

    // อาชีพ
    $allWorkTypesEnt = [
        'เจ้าของธุรกิจ/ธุรกิจส่วนตัว' => 0,
        'รับราชการ/พนักงานราชการ' => 0,
        'พนักงานบริษัทเอกชน' => 0,
        'พนักงานรัฐวิสาหกิจ' => 0,
        'อาชีพอื่นๆ(โปรดระบุ)' => 0
    ];
    $stmt = $pdo->query("SELECT entWorkType, COUNT(EntID) as count FROM EntpersonalInfo GROUP BY entWorkType");
    $careers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($careers as $c) {
        if (isset($allWorkTypesEnt[$c['entWorkType']])) $allWorkTypesEnt[$c['entWorkType']] = (int)$c['count'];
    }
    $entrepreneur_jobLabels = array_keys($allWorkTypesEnt);
    $entrepreneur_jobCounts = array_values($allWorkTypesEnt);
    $entrepreneur_jobPercents = array_map(fn($c) => $entrepreneur_total > 0 ? round(($c / $entrepreneur_total) * 100, 2) : 0, $entrepreneur_jobCounts);

// ดึงค่าเฉลี่ยศิษย์เก่าตามกลุ่ม
$stmt = $pdo->query("
    SELECT 
        AVG(curriculum1) AS avgCurr1,
        AVG(curriculum2) AS avgCurr2,
        AVG(curriculum3) AS avgCurr3,
        AVG(curriculum4) AS avgCurr4,
        AVG(curriculum5) AS avgCurr5,
        AVG(curriculum6) AS avgCurr6,
        AVG(curriculum7) AS avgCurr7,
        AVG(teacher1) AS avgTeacher1,
        AVG(teacher2) AS avgTeacher2,
        AVG(teacher3) AS avgTeacher3,
        AVG(teacher4) AS avgTeacher4,
        AVG(env1) AS avgEnv1,
        AVG(env2) AS avgEnv2,
        AVG(env3) AS avgEnv3
    FROM parttwo_alu
");
$avg = $stmt->fetch(PDO::FETCH_ASSOC);

// คำนวณค่าเฉลี่ยแต่ละด้าน
$courseAvg = (
    $avg['avgCurr1'] + $avg['avgCurr2'] + $avg['avgCurr3'] + $avg['avgCurr4'] + $avg['avgCurr5']+ $avg['avgCurr6']+ $avg['avgCurr7']
) / 7;

$teacherAvg = (
    $avg['avgTeacher1'] + $avg['avgTeacher2'] + $avg['avgTeacher3'] + $avg['avgTeacher4']
) / 4;

$envAvg = (
    $avg['avgEnv1'] + $avg['avgEnv2'] + $avg['avgEnv3']
) / 3;

$stmt = $pdo->query("
    SELECT 
        AVG(P2_11) AS avgP2_11,
        AVG(P2_12) AS avgP2_12,
        AVG(P2_13) AS avgP2_13,
        AVG(P2_14) AS avgP2_14,
        AVG(P2_15) AS avgP2_15,
        AVG(P2_16) AS avgP2_16,
        AVG(P2_17) AS avgP2_17,
        AVG(P2_18) AS avgP2_18,
        AVG(P2_19) AS avgP2_19,
        AVG(P2_110) AS avgP2_110,
        AVG(P2_111) AS avgP2_111,
        AVG(P2_112) AS avgP2_112
    FROM parttwo_ent
");
$avg = $stmt->fetch(PDO::FETCH_ASSOC);

// แปลงค่าเป็น % ของ 100 (สมมติเต็ม 5)
$skillsData = [];
foreach ($avg as $value) {
    $skillsData[] = round($value / 2 * 100, 1); // ตัวเลขเป็นเปอร์เซ็นต์เต็ม 100
}

// ชื่อทักษะ
$skillsLabels = [
    'ทักษะด้านวิชาชีพ',
    'ทักษะด้านการปฏิบัติ',
    'ทักษะการสื่อสาร',
    'การทำงานร่วมกับผู้อื่น',
    'การพัฒนาตนเอง',
    'วินัยและความรับผิดชอบ',
    'ความรู้ทางทฤษฎี',
    'ทักษะด้านเทคโนโลยีสารสนเทศ',
    'การคิดวิเคราะห์',
    'การบริหารจัดการ',
    'คุณธรรม จริยธรรม',
    'ขยัน อดทน'
];

    // Part 3 คะแนนความคิดเห็น
    $stmt = $pdo->query("
        SELECT AVG(P3_11) as avg_P3_11, AVG(P3_12) as avg_P3_12,
               AVG(P3_13) as avg_P3_13, AVG(P3_14) as avg_P3_14,
               AVG(P3_21) as avg_P3_21, AVG(P3_22) as avg_P3_22
        FROM partthree_ent
        WHERE EntID IN (SELECT EntID FROM EntpersonalInfo)
    ");
    $entrepreneur_avgRatings = $stmt->fetch(PDO::FETCH_ASSOC);

    // Part 4
    $entrepreneur_strengthFieldsP4 = [
        'P4_11'=>'ทักษะด้านวิชาชีพ','P4_12'=>'ทักษะด้านการปฏิบัติ','P4_13'=>'ทักษะการสื่อสาร',
        'P4_14'=>'ความสามารถในการทำงานร่วมกับผู้อื่น','P4_15'=>'ความสามารถในการพัฒนาตนเอง',
        'P4_16'=>'มีวินัย ตรงต่อเวลา และความรับผิดชอบ','P4_17'=>'ความรู้ทางทฤษฎี',
        'P4_18'=>'ทักษะด้านเทคโนโลยีสารสนเทศ','P4_19'=>'ความสามารถในการคิดวิเคราะห์'
    ];
    $entrepreneur_weakFieldsP4 = [
        'P4_21'=>'สถาปัตยกรรมคอมพิวเตอร์ (Computer Architecture)',
        'P4_22'=>'ระบบปฏิบัติการ (Operating Systems)',
        'P4_23'=>'การพัฒนาซอฟต์แวร์ (Software Development)',
        'P4_24'=>'ระบบฐานข้อมูล (Database Systems)',
        'P4_25'=>'เครือข่ายคอมพิวเตอร์ (Computer Networks)',
        'P4_26'=>'ความปลอดภัยทางไซเบอร์ (Cybersecurity)',
        'P4_27'=>'Machine Learning and Artificial Intelligence',
        'P4_28'=>'ระบบฝังตัว (Embedded Systems)',
        'P4_29'=>'Information Theory and Signal Processing',
        'P4_210'=>'คณิตศาสตร์และสถิติ (Mathematics and Statistics)',
        'P4_211'=>'หลักการวิศวกรรม (Engineering Principles)',
        'P4_212'=>'การประมวลผลบนระบบคลาวด์ (Cloud Computing)'
    ];
function getAvgBinaryScores($pdo, $fields, $table) {
    $avgScores = [];
    foreach ($fields as $field => $label) {
        // SUM / COUNT เพื่อให้ค่าเฉลี่ยเป็น 0-1
        $stmt = $pdo->query("SELECT AVG(CASE WHEN `$field`=1 THEN 1 ELSE 0 END) as avg_score FROM `$table`");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        // คูณ 5 เพื่อเอาไปแสดงกราฟเต็ม 5
        $avgScores[] = round($row['avg_score'] * 5, 2);
    }
    return $avgScores;
}


$entrepreneur_weakDataP4 = getAvgBinaryScores($pdo, $entrepreneur_weakFieldsP4, 'partfour_ent');

// แปลงเป็น JSON สำหรับ JS
$labels = json_encode(array_values($entrepreneur_weakFieldsP4));
$data   = json_encode($entrepreneur_weakDataP4);


    // ส่วน Student
    $groups = [
        'ปัจจัยที่มีผลต่อการเลือกเรียนหลักสูตร' => ['reputation','locationU','promotion','modern','teaching_quality','employment_rate','cost','quota','idol','advice'],
        'ความคาดหวังต่อหลักสูตร' => ['job_market','extra_activities','ethics'],
        'ความคาดหวังที่มีต่ออาจารย์ผู้สอน' => ['teacher_experience','teaching_tools','hands_on'],
        'ความคาดหวังต่อการให้บริการทางการศึกษา' => ['facility','environment','computers','internet','lab_equipment'],
        'ความคาดหวังด้านทักษะที่จะได้รับ' => ['programming','ai','data_science','network','iot','problem_solving','teamwork','communication'],
        'ความคาดหวังด้านการศึกษาต่อ/ได้งานทำ' => ['higher_study','government','private_sector']
    ];

  
    $groupAverages = [];

    foreach ($groups as $groupName => $fields) {
        // สร้างสูตร AVG ของแต่ละกลุ่ม
        $avgFormula = "(" . implode("+", $fields) . ")/" . count($fields);
        $stmt = $pdo->query("SELECT AVG($avgFormula) as avg_value FROM parttwo_stu");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $groupAverages[$groupName] = round($row['avg_value'], 2); // ค่าเฉลี่ยเต็ม 5
    }

    // ส่งค่าไป JS
    $labels = json_encode(array_keys($groupAverages));
    $averages = json_encode(array_values($groupAverages));

    // นับจำนวนคนทั้งหมด, ชาย/หญิง, การศึกษา
    $student_male = $student_female = 0;
    $student_edu_counts = ['ปวช.'=>0,'ปวส.'=>0,'ม.6'=>0];

    // จำนวนทั้งหมด
    $stmt_total = $pdo->query("SELECT COUNT(DISTINCT StuID) as total FROM StupersonalInfo");
    $student_total = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];

    // จำนวนชาย/หญิง
    $stmt_gender = $pdo->query("SELECT gender, COUNT(DISTINCT StuID) as count FROM StupersonalInfo GROUP BY gender");
    foreach($stmt_gender->fetchAll(PDO::FETCH_ASSOC) as $g){
        $gender = strtolower(trim($g['gender']));
        if($gender == 'ชาย') $student_male = $g['count'];
        if($gender == 'หญิง') $student_female = $g['count'];
    }

    // จำนวนการศึกษา
    $stmt_edu = $pdo->query("SELECT education, COUNT(DISTINCT StuID) as count FROM StupersonalInfo WHERE education IN ('ปวช.','ปวส.','ม.6') GROUP BY education");
    foreach($stmt_edu->fetchAll(PDO::FETCH_ASSOC) as $e){
        $edu = trim($e['education']);
        if(isset($student_edu_counts[$edu])) $student_edu_counts[$edu] = $e['count'];
    }

    $student_total_edu = array_sum($student_edu_counts);
    $student_edu_percent = [];
    if($student_total_edu>0){
        foreach($student_edu_counts as $c) $student_edu_percent[] = round(($c/$student_total_edu)*100,1);
    } else $student_edu_percent=[0,0,0];

    $student_edu_labels = array_keys($student_edu_counts);

    $stmt = $pdo->query("
        SELECT province, COUNT(*) as count
        FROM StupersonalInfo 
        GROUP BY province
        ORDER BY count DESC
        LIMIT 5
    ");

    $provinceData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $provinceLabels = array_column($provinceData, 'province');
    $provinceCounts = array_column($provinceData, 'count');

} catch (Exception $e) {
    die("เกิดข้อผิดพลาด: " . $e->getMessage());
}
?>


<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานสรุปผลแบบสอบถามทั้งหมด</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #8B4513;
            --secondary: #D2691E;
            --accent: #F4A460;
            --light: #FAEBD7;
            --dark: #3E2723;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Tahoma', 'Sukhumvit Set', sans-serif;
        }
        
        body {
            background-color: #f8f5f2;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        header {
            background: linear-gradient(135deg, #8B4513, #D2691E); /* ไล่สีสีน้ำตาลเข้ม -> น้ำตาลอ่อน */
            color: #fff;
            padding: 20px 40px;
            border-radius: 0 0 20px 20px; /* ปรับขอบล่างโค้งสวย */
            box-shadow: 0 4px 15px rgba(0,0,0,0.2); /* เงาให้มีมิติ */
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px; /* ปรับค่าได้ตามต้องการ */

        }
                
        h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
                
        h2 {
            font-size: 1.8rem;
            text-align: center;
            color: #8B4513;
            border-bottom: 3px solid #F4A460;
            padding-bottom: 6px;
            margin-bottom: 20px;
        }
        h3 {
            font-size: 1.4rem;
            color: var(--secondary);
            margin: 20px 0 10px;
        }
        
        .summary-cards {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }
        
.card {
    background: rgba(255,255,255,0.9);
    backdrop-filter: blur(6px);
    border-radius: 15px;
    padding: 25px;
    flex: 1;
    min-width: 220px;
    text-align: center;
    border: 3px solid transparent; /* ขอบทั่วไป */
    box-shadow: 0 8px 18px rgba(0,0,0,0.1);
    transition: 0.3s ease;
}
        
.card:hover {
    transform: translateY(-8px) scale(1.03);
    box-shadow: 0 15px 25px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}
        
        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .card-title {
            font-size: 1.2rem;
            color: var(--dark);
            margin-bottom: 10px;
        }
        
        .card-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary);
        }
        
        .total-card {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .total-card .card-title,
        .total-card .card-value {
            color: white;
        }
        
.charts-container {
    display: flex;
    flex-wrap: wrap;
    justify-content: center; /* จัดกลางแนวนอน */
    align-items: flex-start; /* ปรับเป็น center ถ้าต้องการกลางแนวตั้งด้วย */
    gap: 25px;
}

        
.chart-box {
    justify-content: center; /* จัดกลางแนวตั้ง */
    align-items: center; /* จัดกลางแนวนอน */
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(6px);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    transition: 0.3s ease;
    width: 500px;
    height: 550px;
}

.chart-box1 {
    justify-content: center; /* จัดกลางแนวตั้ง */
    align-items: center; /* จัดกลางแนวนอน */
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(6px);
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    transition: 0.3s ease;
    width: 360px;
    height: 450px;
}

 .chart-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}       

.chart-title {
    font-family: 'Poppins', 'Segoe UI', sans-serif;
    font-weight: 600;
    font-size: 1.4rem;
    color: var(--secondary);
    text-align: center;
    margin-bottom: 20px;
    letter-spacing: 0.5px;
    text-shadow: 0 1px 2px rgba(0,0,0,0.1);
}
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .data-table th {
            background-color: var(--light);
            color: var(--dark);
            font-weight: bold;
        }
        
        .data-table tr:hover {
            background-color: #f5f5f5;
        }
        
        .section {
            margin-bottom: 40px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
/* ===== Progress Bar Modern ===== */
.progress-bar {
    height: 12px;
    border-radius: 10px;
    background: #e0e0e0;
    overflow: hidden;
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
}
.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--accent), var(--secondary));
    border-radius: 10px;
    animation: fillBar 1s ease-out forwards;
}



.card, .chart-box {
    border: 2px solid #D2691E; /* สีขอบ */
    padding: 25px;
    border-radius: 15px;
    background: #fdf7f0;
    box-shadow: 0 8px 18px rgba(0,0,0,0.1);
    transition: 0.3s ease;
}
.card:hover, .chart-box:hover {
    border-color: #8B4513;
    transform: translateY(-5px) scale(1.02);
    box-shadow: 0 12px 25px rgba(0,0,0,0.2);
}


 @keyframes fillBar {
    0% { width: 0; }
    100% { width: var(--progress, 50%); } /* ใช้ --progress จาก JS หรือ inline style */
}

footer {
    text-align: center;
    margin-top: 50px;
    padding: 20px;
    color: var(--dark);
    border-top: 1px solid #ddd;
    background: linear-gradient(135deg, var(--light), #f0e6de);
    border-radius: 10px 10px 0 0;
}

     .data-table tr:hover {
    background: linear-gradient(90deg, #fdf5ec, #f9eee1);
}
.data-table th {
    background: linear-gradient(135deg, var(--accent), var(--secondary));
    color: white;
}   

.total-card .card-value {
    color: #fffcfbff; /* สีใหม่สำหรับกล่องยอดรวมทั้งหมด */
}

.total-card {
    background-color: #D2691E; /* เปลี่ยนเป็นสีทอง หรือสีที่คุณต้องการ */
    color: #000; /* สีตัวอักษรให้เด่นขึ้นกับพื้นหลังใหม่ */
    border-radius: 10px; /* กรณีอยากให้มุมโค้ง */
    padding: 20px; /* ระยะห่างภายในกล่อง */
    box-shadow: 0 4px 8px rgba(0,0,0,0.2); /* เงาเล็กน้อยให้เด่นขึ้น */
}

        @media (max-width: 768px) {
            .summary-cards {
                flex-direction: column;
            }
            
            .charts-container {
                grid-template-columns: 1fr;
            }
            
            h1 {
                font-size: 2rem;
            }
        }
        /* ขยาย media query ให้รองรับหน้าจอเล็กกว่า 992px */
@media (max-width: 992px) {
    .chart-box {
        width: 100% !important;
        height: auto !important;
    }

    h1 {
        font-size: 2rem;
    }

    h2 {
        font-size: 1.5rem;
    }

    h3 {
        font-size: 1.2rem;
    }

    .card-value {
        font-size: 2rem;
    }
}

/* สำหรับมือถือเล็ก */
@media (max-width: 576px) {
    .summary-cards {
        flex-direction: column;
        gap: 15px;
    }

    .charts-container {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .card, .chart-box {
        padding: 15px;
        font-size: 0.9rem;
    }

    .data-table th, .data-table td {
        padding: 8px 10px;
        font-size: 0.85rem;
    }

    .chart-title {
        font-size: 1.1rem;
    }

    h1 {
        font-size: 1.6rem;
    }
}

    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>รายงานสรุปผลแบบสอบถามทั้งหมด</h1>
            <p>หลักสูตรวิศวกรรมคอมพิวเตอร์ มทร.ล้านนา ตาก</p>
        </header>
        
        <?php
        // คำนวณยอดรวมทั้งหมด
        $total_respondents = $alumni_total + $entrepreneur_total + $student_total;
        ?>
        
        <div class="summary-cards">
            <div class="card total-card">
                <div class="card-icon">📊</div>
                <div class="card-title">ผู้ตอบแบบสอบถามทั้งหมด</div>
                <div class="card-value"><?php echo number_format($total_respondents); ?> คน</div>
            </div>
            <div class="card">
                <div class="card-icon">🎓</div>
                <div class="card-title">ศิษย์เก่า</div>
                <div class="card-value"><?php echo number_format($alumni_total); ?> คน</div>
            </div>
            <div class="card">
                <div class="card-icon">💼</div>
                <div class="card-title">สถานประกอบการ</div>
                <div class="card-value"><?php echo number_format($entrepreneur_total); ?> คน</div>
            </div>
            <div class="card">
                <div class="card-icon">👨‍🎓</div>
                <div class="card-title">นักศึกษา</div>
                <div class="card-value"><?php echo number_format($student_total); ?> คน</div>
            </div>
        </div>
        
        <div class="section">
            <h2>ภาพรวมผู้ตอบแบบสอบถาม</h2>
            <div class="charts-container">
                <div class="chart-box1">
                    <div class="chart-title">การกระจายตัวของผู้ตอบแบบสอบถาม</div>
                    <canvas id="respondentsChart"></canvas>
                </div>
                <div class="chart-box1">
                    <div class="chart-title">เพศของผู้ตอบแบบสอบถาม</div>
                    <canvas id="genderChart"></canvas>
                </div>
                <div class="chart-box1">
                    <div class="chart-title">ช่วงอายุของผู้ตอบแบบสอบถาม</div>
                    <canvas id="ageChart"  height="300"></canvas>
                </div>
            </div>
            
        </div>
        
        <div class="section">
            <h2>ข้อมูลศิษย์เก่า</h2>
            <div class="charts-container">
                <div class="chart-box">
                    <div class="chart-title">อาชีพของศิษย์เก่า</div>
                    <canvas id="alumniJobChart" width="501" height="400"></canvas>
                </div>
                <div class="chart-box">
                    <div class="chart-title">ความพึงพอใจต่อหลักสูตร</div>
                    <canvas id="alumniSatisfactionChart"></canvas>
                </div>
            </div>
            
        </div>
        
        <div class="section">
            <h2>ข้อมูลสถานประกอบการ</h2>
            <div class="charts-container">
                <div class="chart-box">
                    <div class="chart-title">ทักษะที่สถานประกอบการต้องการ</div>
                    <canvas id="skillsChart" width="501" height="400"></canvas>
                </div>
                <div class="chart-box">
                    <div class="chart-title">ความต้องการความรู้เฉพาะด้าน</div>
                    <canvas id="knowledgeChart" width="501" height="400" style="display : block; box-sizing: border-box; height: 365px; width: 300px;"></canvas>
                </div>
            </div>
            
        </div>
        
        <div class="section">
            <h2>ข้อมูลนักศึกษา</h2>
            <div class="charts-container">
                <div class="chart-box">
                    <div class="chart-title">ปัจจัยในการเลือกเรียน</div>
                    <canvas id="groupChart" width="800" height="400"></canvas>
                </div>
                <div class="chart-box">
                    <div class="chart-title">จังหวัดที่มีนักเรียน/นักศึกษาสนใจมากที่สุด</div>
                    <canvas id="expectationsChart"></canvas>
                </div>
            </div>

        </div>
             
        <footer>
            <p>© 2025 หลักสูตรวิศวกรรมคอมพิวเตอร์ มทร.ล้านนา ตาก</p>
            <p>ข้อมูล ณ วันที่ <?php echo $current_time; ?></p>
        </footer>
    </div>

    <script>
        // ข้อมูลสำหรับแผนภูมิ
        document.addEventListener('DOMContentLoaded', function() {
            // แผนภูมิการกระจายตัวของผู้ตอบแบบสอบถาม
            const respondentsCtx = document.getElementById('respondentsChart').getContext('2d');
            new Chart(respondentsCtx, {
                type: 'doughnut',
                data: {
                    labels: ['ศิษย์เก่า', 'สถานประกอบการ', 'นักศึกษา'],
                    datasets: [{
                        data: [
                            <?php echo $alumni_total; ?>,
                            <?php echo $entrepreneur_total; ?>,
                            <?php echo $student_total; ?>
                        ],
                        backgroundColor: ['#8B4513', '#D2691E', '#F4A460'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} คน (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
            
            // แผนภูมิเพศ
            const genderCtx = document.getElementById('genderChart').getContext('2d');
            new Chart(genderCtx, {
                type: 'pie',
                data: {
                    labels: ['ชาย', 'หญิง', 'เพศทางเลือก'],
                    datasets: [{
                        data: [
                            <?php 
                                $total_male = 0;
                                $total_female = 0;
                                $total_other = 0;
                                
                                // รวมข้อมูลเพศจากศิษย์เก่า
                                foreach($alumni_genderCounts as $gender => $count) {
                                    if($gender == 'ชาย') $total_male += $count;
                                    elseif($gender == 'หญิง') $total_female += $count;
                                    else $total_other += $count;
                                }
                                
                                // รวมข้อมูลเพศจากสถานประกอบการ
                                foreach($entrepreneur_genderCounts as $gender => $count) {
                                    if($gender == 'ชาย') $total_male += $count;
                                    elseif($gender == 'หญิง') $total_female += $count;
                                    else $total_other += $count;
                                }
                                
                                // รวมข้อมูลเพศจากนักศึกษา
                                $total_male += $student_male;
                                $total_female += $student_female;
                                
                                echo "$total_male, $total_female, $total_other";
                            ?>
                        ],
                        backgroundColor: ['#4A90E2', '#E24A8C', '#7E57C2'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
            
            // แผนภูมิช่วงอายุ
            const ageCtx = document.getElementById('ageChart').getContext('2d');
            new Chart(ageCtx, {
                type: 'bar',
                data: {
                    labels: [
                        <?php 
                            $ageLabels = array_unique(array_merge(
                                array_keys($alumni_ageRanges),
                                array_keys($entrepreneur_ageRanges)
                            ));
                            echo "'" . implode("','", $ageLabels) . "'";
                        ?>
                    ],
                    datasets: [{
                        label: 'จำนวนผู้ตอบแบบสอบถาม',
                        data: [
                            <?php
                                $ageData = [];
                                foreach($ageLabels as $label) {
                                    $count = 0;
                                    if(isset($alumni_ageRanges[$label])) $count += $alumni_ageRanges[$label];
                                    if(isset($entrepreneur_ageRanges[$label])) $count += $entrepreneur_ageRanges[$label];
                                    $ageData[] = $count;
                                }
                                echo implode(',', $ageData);
                            ?>
                        ],
                        backgroundColor: '#D2691E',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'จำนวน (คน)'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'ช่วงอายุ'
                            }
                        }
                    }
                }
            });
            
            // แผนภูมิอาชีพศิษย์เก่า
            const alumniJobCtx = document.getElementById('alumniJobChart').getContext('2d');
            new Chart(alumniJobCtx, {
                type: 'bar',
                data: {
                    labels: [
                        <?php echo "'" . implode("','", $alumni_jobLabels) . "'"; ?>
                    ],
                    datasets: [{
                        label: 'จำนวนศิษย์เก่า',
                        data: [
                            <?php echo implode(',', $alumni_jobCounts); ?>
                        ],
                        backgroundColor: '#8B4513',
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    scales: {
                        x: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'จำนวน (คน)'
                            }
                        }
                    }
                }
            });
            
            // แผนภูมิความพึงพอใจศิษย์เก่า
const alumniSatisfactionData = <?php echo json_encode([
    round($courseAvg, 2),
    round($teacherAvg, 2),
    round($envAvg, 2)
]); ?>;

const alumniSatisfactionCtx = document.getElementById('alumniSatisfactionChart').getContext('2d');
new Chart(alumniSatisfactionCtx, {
    type: 'radar',
    data: {
        labels: ['ด้านหลักสูตร', 'ด้านอาจารย์ผู้สอน', 'ด้า่นสภาพแวดล้อมการเรียนรู้'],
        datasets: [{
            label: 'ระดับความพึงพอใจ (เต็ม 5)',
            data: alumniSatisfactionData,
            backgroundColor: 'rgba(139, 69, 19, 0.2)',
            borderColor: '#8B4513',
            pointBackgroundColor: '#8B4513',
            pointBorderColor: '#fff',
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: '#8B4513'
        }]
    },
    options: {
        scales: {
            r: {
                angleLines: { display: true },
                suggestedMin: 0,
                suggestedMax: 5
            }
        }
    }
});
            
            // แผนภูมิทักษะที่สถานประกอบการต้องการ
const skillsData = <?php echo json_encode($skillsData); ?>;
const skillsLabels = <?php echo json_encode($skillsLabels); ?>;

const skillsCtx = document.getElementById('skillsChart').getContext('2d');
new Chart(skillsCtx, {
    type: 'bar',
    data: {
        labels: skillsLabels,
        datasets: [{
            label: '% ของสถานประกอบการที่ต้องการ',
            data: skillsData,
            backgroundColor: '#D2691E',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 100, // กำหนดเต็ม 100%
                title: {
                    display: true,
                    text: 'ร้อยละ'
                }
            }
        }
    }
});
            
            // แผนภูมิความรู้เฉพาะด้าน
 const knowledgeCtx = document.getElementById('knowledgeChart').getContext('2d');
new Chart(knowledgeCtx, {
    type: 'polarArea',
    data: {
        labels: <?= $labels ?>,
        datasets: [{
            data: <?= $data ?>,
            backgroundColor: [
                '#8b4513',
                '#D2691E',
                '#F4A460',
                'rgba(255, 145, 0, 0.7)',
                '#3E2723',
                'rgba(210, 105, 30, 0.5)',
                '#D2691E',
                '#8b4513',
                'rgba(139, 69, 19, 0.3)',
                '#D2691E',
                'rgba(244, 164, 96, 0.3)',
                '#D2691E'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        },
        scales: {
            r: {
                suggestedMin: 0,
                suggestedMax: 5
            }
        }
    }
});
            
            // แผนภูมิปัจจัยในการเลือกเรียน
const labels = <?php echo $labels; ?>;        // ['กลุ่ม1', 'กลุ่ม2', ...]
const averages = <?php echo $averages; ?>;    // [4.2, 3.8, 4.5, ...]

const ctx = document.getElementById('groupChart').getContext('2d');

new Chart(ctx, {
    type: 'radar',
    data: {
        labels: labels,
        datasets: [{
            label: 'ค่าเฉลี่ยเต็ม 5',
            data: averages,
            backgroundColor: 'rgba(210, 105, 30, 0.2)',
            borderColor: '#D2691E',
            pointBackgroundColor: '#D2691E',
            pointBorderColor: '#fff',
            pointHoverBackgroundColor: '#fff',
            pointHoverBorderColor: '#D2691E'
        }]
    },
    options: {
        responsive: true,
        scales: {
            r: {
                min: 0,
                max: 5,
                ticks: {
                    stepSize: 1
                },
                angleLines: {
                    display: true
                },
                suggestedMin: 0,
                suggestedMax: 5
            }
        },
        plugins: {
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.formattedValue; // แสดงค่าเฉลี่ยเต็ม 5
                    }
                }
            }
        }
    }
});

            
            // แผนภูมิความคาดหวังหลังสำเร็จการศึกษา
const provinceLabels = <?php echo json_encode($provinceLabels); ?>;
const provinceCounts = <?php echo json_encode($provinceCounts); ?>;

const ctx1 = document.getElementById('expectationsChart').getContext('2d');

new Chart(ctx1, {
    type: 'doughnut',  // เปลี่ยนจาก pie เป็น doughnut
    data: {
        labels: provinceLabels,
        datasets: [{
            data: provinceCounts,
            backgroundColor: [
                '#8B4513',
                '#D2691E',
                '#F4A460',
                '#FAEBD7',
                '#3E2723'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        let total = context.dataset.data.reduce((a, b) => a + b, 0);
                        let value = context.raw;
                        let percent = ((value / total) * 100).toFixed(1);
                        return `${context.label}: ${value} (${percent}%)`;
                    }
                }
            }
        }
    }
});
        });


        
    </script>
</body>
</html>