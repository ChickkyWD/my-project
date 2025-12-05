
<?php
include 'connect.php';
header('Content-Type: text/html; charset=utf-8');

date_default_timezone_set('Asia/Bangkok');
$current_time = date('d/m/Y');

try {
    // จำนวนผู้ตอบทั้งหมด
    $stmt = $pdo->query("SELECT COUNT(EntID) as total FROM EntpersonalInfo");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // เพศ
    $allGenders = ['ชาย', 'หญิง', 'เพศทางเลือก'];
    $stmt = $pdo->query("SELECT entGender, COUNT(EntID) as count FROM EntpersonalInfo GROUP BY entGender");
    $gendersData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $genderCounts = array_fill_keys($allGenders, 0);
    foreach ($gendersData as $g) {
        $genderCounts[$g['entGender']] = (int)$g['count'];
    }

    // อายุ
    $stmt = $pdo->query("SELECT entAgeGroup FROM EntpersonalInfo");
    $ages = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $ageRanges = [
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
            if ($age < 21) $ageRanges['ต่ำกว่า 21 ปี']++;
            elseif ($age <= 30) $ageRanges['21-30 ปี']++;
            elseif ($age <= 40) $ageRanges['31-40 ปี']++;
            elseif ($age <= 50) $ageRanges['41-50 ปี']++;
            elseif ($age <= 60) $ageRanges['51-60 ปี']++;
            else $ageRanges['มากกว่า 60 ปี']++;
        }
    }

    // การศึกษา
    $allEducations = ['ต่ำกว่าระดับปริญญาตรี','ปริญญาตรี','ปริญญาโท','ปริญญาเอก'];
    $stmt = $pdo->query("SELECT entEdu, COUNT(EntID) as count FROM EntpersonalInfo GROUP BY entEdu");
    $educations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $eduCounts = array_fill_keys($allEducations, 0);
    foreach($educations as $edu) {
        if(isset($eduCounts[$edu['entEdu']])) $eduCounts[$edu['entEdu']] = (int)$edu['count'];
    }

    // อาชีพ
    $allWorkTypes = [
        'เจ้าของธุรกิจ/ธุรกิจส่วนตัว' => 0,
        'รับราชการ/พนักงานราชการ' => 0,
        'พนักงานบริษัทเอกชน' => 0,
        'พนักงานรัฐวิสาหกิจ' => 0,
        'อาชีพอื่นๆ(โปรดระบุ)' => 0
    ];
    $stmt = $pdo->query("SELECT entWorkType, COUNT(EntID) as count FROM EntpersonalInfo GROUP BY entWorkType");
    $careers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($careers as $c) {
        if (isset($allWorkTypes[$c['entWorkType']])) $allWorkTypes[$c['entWorkType']] = (int)$c['count'];
    }
    $jobLabels = array_keys($allWorkTypes);
    $jobCounts = array_values($allWorkTypes);
    $jobPercents = array_map(fn($c) => $total > 0 ? round(($c / $total) * 100, 2) : 0, $jobCounts);
    $colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'];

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

    // Part 2
    $stmt = $pdo->query("SELECT * FROM parttwo_ent");
    $dataParttwo = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt = $pdo->query("SELECT * FROM parttwo_ent");
    $dataParttwoEnt = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $strengthFields = [
        'P2_11'=>'ทักษะด้านวิชาชีพ','P2_12'=>'ทักษะด้านการปฏิบัติ','P2_13'=>'ทักษะการสื่อสาร',
        'P2_14'=>'ความสามารถในการทำงานร่วมกับผู้อื่น','P2_15'=>'ความสามารถในการพัฒนาตนเอง',
        'P2_16'=>'มีวินัย ตรงต่อเวลา และความรับผิดชอบ','P2_17'=>'ความรู้ทางทฤษฎี',
        'P2_18'=>'ทักษะด้านเทคโนโลยีสารสนเทศ','P2_19'=>'ความสามารถในการคิดวิเคราะห์',
        'P2_110'=>'ความสามารถในการบริหารจัดการ','P2_111'=>'มีคุณธรรม จริยธรรม ซื่อสัตย์สุจริต',
        'P2_112'=>'ขยัน อดทน'
    ];
    $weakFields = [
        'P2_21'=>'ทักษะด้านวิชาชีพ','P2_22'=>'ทักษะด้านการปฏิบัติ','P2_23'=>'ทักษะการสื่อสาร',
        'P2_24'=>'ความสามารถในการทำงานร่วมกับผู้อื่น','P2_25'=>'ความสามารถในการพัฒนาตนเอง',
        'P2_26'=>'มีวินัย ตรงต่อเวลา และความรับผิดชอบ','P2_27'=>'ความรู้ทางทฤษฎี',
        'P2_28'=>'ทักษะด้านเทคโนโลยีสารสนเทศ','P2_29'=>'ความสามารถในการคิดวิเคราะห์',
        'P2_210'=>'ความสามารถในการบริหารจัดการ','P2_211'=>'มีคุณธรรม จริยธรรม ซื่อสัตย์สุจริต',
        'P2_212'=>'ขยัน อดทน'
    ];

function getAvgScores($pdo, $fields) {
    $results = [];
    foreach($fields as $field => $label){
        $stmt = $pdo->query("SELECT AVG($field) as avg_score FROM parttwo_ent");
        $avg = floatval($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'] ?? 0);
        $results[$label] = $avg;
    }
    // เรียงจากมากไปน้อย
    arsort($results);
    return $results;
}

$strengthData = getAvgScores($pdo, $strengthFields);
$weakData = getAvgScores($pdo, $weakFields);

$strengthLabels = array_keys($strengthData);
$strengthValues = array_values($strengthData);

$weakLabels = array_keys($weakData);
$weakValues = array_values($weakData);

    // Part 3 คะแนนความคิดเห็น
    $stmt = $pdo->query("
        SELECT AVG(P3_11) as avg_P3_11, AVG(P3_12) as avg_P3_12,
               AVG(P3_13) as avg_P3_13, AVG(P3_14) as avg_P3_14,
               AVG(P3_21) as avg_P3_21, AVG(P3_22) as avg_P3_22
        FROM partthree_ent
        WHERE EntID IN (SELECT EntID FROM EntpersonalInfo)
    ");
    $avgRatings = $stmt->fetch(PDO::FETCH_ASSOC);

    // Part 4
    $stmt = $pdo->query("SELECT * FROM partfour_ent");
    $dataP4 = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $strengthFieldsP4 = [
        'P4_11'=>'ทักษะด้านวิชาชีพ','P4_12'=>'ทักษะด้านการปฏิบัติ','P4_13'=>'ทักษะการสื่อสาร',
        'P4_14'=>'ความสามารถในการทำงานร่วมกับผู้อื่น','P4_15'=>'ความสามารถในการพัฒนาตนเอง',
        'P4_16'=>'มีวินัย ตรงต่อเวลา และความรับผิดชอบ','P4_17'=>'ความรู้ทางทฤษฎี',
        'P4_18'=>'ทักษะด้านเทคโนโลยีสารสนเทศ','P4_19'=>'ความสามารถในการคิดวิเคราะห์'
    ];
    $weakFieldsP4 = [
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

function getAvgScoresP4($pdo, $fields) {
    $results = [];
    foreach($fields as $field => $label){
        // ดึงข้อมูลจาก partfour_ent
        $stmt = $pdo->query("SELECT AVG($field) as avg_score FROM partfour_ent");
        $avg = floatval($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'] ?? 0);
        $results[$label] = $avg;
    }
    arsort($results); // เรียงจากมากไปน้อย
    return $results;
}

// ดึงข้อมูลแยกกัน
$strengthDataP4 = getAvgScoresP4($pdo, $strengthFieldsP4);
$weakDataP4     = getAvgScoresP4($pdo, $weakFieldsP4);

$strengthLabelsP4 = array_keys($strengthDataP4);
$strengthValuesP4 = array_values($strengthDataP4);

$weakLabelsP4 = array_keys($weakDataP4);
$weakValuesP4 = array_values($weakDataP4);



} catch (Exception $e) {
    die("เกิดข้อผิดพลาด: " . $e->getMessage());
}
?>



<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>สรุปผลแบบสอบผู้ประกอบการ</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<style>
:root {
    --brown-dark: #4b2e1f;
    --brown: #6f482f;
    --orange: #b45f06;
    --gold: #d6a756;
    --bg: #fdf7f0;
    --card: #fff7ed;
}
body { 
  font-family: Tahoma,sans-serif;
  background: #fdf7f0 ; 
  margin:0;
  padding:10px; 
}
h2 {
    font-size: 30px;
    font-weight: bold;
    color: #3d1e02ff;
    text-align: center;
    line-height: 0.5; /* เพิ่มระยะบรรทัด */
    margin-bottom: 5px; /* ระยะห่างด้านล่าง */
   
}
h3 {
    text-align: center;
    color: #924808;
}

.date .content p {
    margin: 0;
    font-weight: bold;
    font-size: 16px;
    text-align: center;  /* จัดข้อความกลาง */
}

.date-container {
  display: flex;
  justify-content: center; /* จัดกลางหน้า */
  gap: 20px; /* ระยะห่างระหว่างสองคอลัมน์ */
  margin-bottom: 15px;
}

.date-box {
  background: #fff7ed;
  border: 1px solid #b45f06;
  border-radius: 5px;
  padding: 10px 20px;
  text-align: center;
  min-width: 150px; /* กำหนดความกว้างขั้นต่ำ */
}

.date-box .title {
  font-weight: bold;
  color: #924808;
  margin-bottom: 5px;
  border-bottom: 1px solid #b45f06;
  padding-bottom: 3px;
}

.date-box .content {
  font-size: 16px;
  color: #3d2103;
  margin-top: 5px;
}


.title { 
  font-weight:bold; 
  text-align: center;
  font-size:18px; 
  margin-bottom:6px; 
   color:#924808; 
   padding-bottom:3px;
   text-align: center;
   border-bottom: 2px solid #b45f06; /* เพิ่มเส้นใต้หัวข้อ */

  }

.date{
    background: none; 
   padding:6px; 
   border:1px solid #b45f06; 
   border-radius:5px; 
   box-shadow:0 1px 5px rgba(246, 0, 0, 0.1); 
   margin-bottom:12px; /* เพิ่มระยะห่างระหว่างกล่อง */
    justify-self: left;
    text-align: center;
  }

.content { 
  font-size: 15px; 
  color:#3d2103; 
  margin:4px 0;
  text-align: center;
}
.content p { 
  font-size: 15px; 
  color:#3d2103; 
  margin:4px 0;
  text-align: center;
 }


.container {
    display: flex;
    gap: 50px;
}
.chart-box {
    background: #fdf7f0ff;
    padding: 10px;
    width: 400px;
    text-align: center;
    box-shadow: 2px 2px 10px rgba(0,0,0,0.1); /* เงาเล็กน้อย */

}

/* ตารางแสดงเพศ*/
/* ตารางแสดงเพศและช่วงอายุ */
table {
    width: 80%;
    margin-bottom: 20px;
    border-collapse: collapse; /* ทำให้เส้นขอบเรียบ */
    text-align: center; /* จัดข้อความแนวนอนกลาง */
}

th, td {
    padding: 4px;
    text-align: center; /* จัดข้อความแนวนอนกลาง */
    vertical-align: middle; /* จัดข้อความแนวตั้งกลาง */
}


th.name-col, td.name-col {
    font-size: 12px;
    width: 125px;
    text-align: right; /* จัดข้อความกลาง */
}

th.count-col, td.count-col {
    font-size: 12px;
    width: 74px;
    text-align: left;
}
th.name-col1, td.name-col1 {
    font-size: 12px;
    width: 170px;
    text-align: right; /* จัดข้อความกลาง */
}

th.count-col1, td.count-col1 {
    font-size: 12px;
    width: 50px;
    text-align: left;
}
.charts-container {
    display: flex;
    gap: 20px;
    justify-content: center;
    flex-wrap: wrap; /* responsive */
}

.chart-box {
    background: #fff7ed;
    border: 1px solid #b45f06;
    border-radius: 10px;
    padding: 10px;
    width: 400px;
    text-align: center;
}

.contentone {
    border: #3d2103;
}

.topic-row { display:flex; align-items:center; gap:7px; margin:3px 0; }
.bar { flex:1; background: #fdf7f0; border-radius:3px; 
    height:18px; overflow:hidden; position:relative; }
.fill { height:100%; background: linear-gradient(90deg,#b45f06,#743712,#572005,#3d2103); 
    text-align:right; color:white; font-size:9px; font-weight:bold; line-height:18px; 
    padding-right:3px; }
.topic-label { min-width:140px; font-size:12px; color:#3d2103; flex:1; }
.main-container {
    display: flex;
    gap: 20px;
    justify-content: center;
    margin: 20px auto;
    max-width: 1200px;
    flex-wrap: wrap; /* อนุญาตให้ wrap แต่ไม่บังคับ */
    max-width: 1300px; /* container กว้างพอ */
    margin: 0 auto;
}

.column {
    flex: 0 0 400px;  /* 3 คอลัมน์ = 30% x3 + gap */
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.group-box {
    background: #ffe7c0;
    padding: 15px;
    border-radius: 8px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.left-column .group-box { background: #ffe7c0; }
.right-column .group-box { background: #ffd1d1; }

.topic-row { display:flex; align-items:center; gap:10px; margin:5px 0; }
.bar { flex:1; height:20px; background:#fff4e6; border-radius:5px; overflow:hidden; }
.fill { height:100%; background:linear-gradient(90deg,#b45f06,#743712,#572005,#3d2103); color:#fff; text-align:right; padding-right:5px; font-size:10px; font-weight:bold; line-height:20px; border-radius:5px 0 0 5px; }
.topic-label { min-width:100px; font-size:12px; color:#3d2103; flex:1; }
.group-title {font-size: 18px; font-size:center; font-weight:bold; margin-bottom:10px; color:#572005; }


.p4-column {
    flex: 1;           /* กว้างเต็มคอลัมน์ */
    min-width: 600px;  /* กำหนดความกว้างเฉพาะ Part 4 */
}

.p4-column .chart-box {
    width: 100%;       /* ให้ chart-box ครอบคอลัมน์เต็ม */
}



/* ทำให้ responsive */
  /* Responsive */
  @media (max-width: 768px) {
    .title {
      font-size: 18px;
      text-align: center;
    }
    .chart-box {
      padding: 15px;
    }
  }
@media (max-width:768px){
    .main-container .column {
        flex: 1 1 100%; /* ครอบเต็ม container */
    }
    .topic-label { font-size:11px; }
    .fill { font-size:9px; line-height:18px; padding-right:3px; }
}

@media (max-width:480px){
    .topic-label { font-size:10px; }
    .fill { font-size:8px; line-height:16px; }
}
</style>

</head>
<body>

<h2>ENTREPRENEUR SURVEY RESOULT</h2>
<h3>สรุปผลแบบสอบถามผู้ประกอบการ เพื่อการพัฒนาหลักสูตร วศ.บ.วิศวกรรมคอมพิวเตอร์ มทร.ล้านนา ตาก</h3>

<div class ="main">
<div class="date-container">
  <div class="date-box">
    <div class="title">🕒 วันที่รายงานผล</div>
    <div class="content"><strong><?php echo $current_time; ?></strong></div>
  </div>
  
  <div class="date-box">
    <div class="title">👤 จำนวนผู้ตอบทั้งหมด</div>
    <div class="content"><strong><?php echo $total; ?> คน</strong></div>
  </div>
</div>
<h3 style="text-align:center; color:#6f482f; margin-top:20px;">
  สรุปข้อมูลทั่วไปผู้ตอบแบบสอบถาม เพื่อพัฒนาหลักสูตรวิศวกรรมคอมพิวเตอร์
</h3>
<div class="charts-container">
  <!-- คอลัมน์ 1: เพศ -->
  <div class="chart-box">
    <div class="title">👥 เพศ</div>
    <table>
      <?php foreach ($genderCounts as $gender => $count): ?>
      <tr>
        <td class="name-col"><?php echo $gender; ?>:</td>
        <td class="count-col"><?php echo $count; ?> คน</td>
      </tr>
      <?php endforeach; ?>
    </table>
    <canvas id="genderChart" width="400" height="250"></canvas>
  </div>

  <!-- คอลัมน์ 2: ช่วงอายุ -->
  <div class="chart-box">
    <div class="title">🗓️ ช่วงอายุ</div>
    <table>
      <?php foreach ($ageRanges as $range => $count): ?>
      <tr>
        <td class="name-col"><?php echo $range; ?>:</td>
        <td class="count-col"><?php echo $count; ?> คน</td>
      </tr>
      <?php endforeach; ?>
    </table>
    <canvas id="ageChart" width="400" height="200"></canvas>
  </div>


  <!-- คอลัมน์ 3: อาชีพ -->
  <div class="chart-box">
    <div class="title">💼 อาชีพ</div>
    <table>
      <?php foreach ($allWorkTypes as $job => $count): ?>
      <tr>
        <td class="name-col1"><?php echo $job; ?>: </td>
        <td class="count-col1"><?php echo $count; ?> คน</td>  
      </tr>
      <?php endforeach; ?>
    </table>
    <canvas id="jobChart" width="400" height="200"></canvas>
  </div>

</div>


<script>
// ข้อมูลเพศ
const genderLabels = <?php echo json_encode(array_keys($genderCounts)); ?>;
const genderCountsArr = <?php echo json_encode(array_values($genderCounts)); ?>;
const genderTotal = <?php echo $total; ?>;
const genderPercents = genderCountsArr.map(c => genderTotal ? (c / genderTotal * 100).toFixed(2) : 0);

const ctxGender = document.getElementById('genderChart').getContext('2d');
new Chart(document.getElementById('genderChart'), {
    type: 'doughnut',
    data: {
        labels: genderLabels,
        datasets: [{
            data: genderPercents,
            backgroundColor: ['#ff6517ff', '#6e1c13ff', '#794e15ff'],
            cutout: '50%'
        }]
    },
    options: {
        responsive: false,
        plugins: {
            legend: { position: 'bottom', labels: { font: { size: 12 } } },
            tooltip: { callbacks: { label: ctx => ctx.label + ': ' + ctx.raw + '%' } },
            datalabels: {
                color: '#fff',
                font: { weight: 'bold', size: 14 },
                formatter: val => val + '%'
            }
        }
    },
    plugins: [ChartDataLabels]
});
</script>

<script>
// ข้อมูลช่วงอายุ
const ageLabels = <?php echo json_encode(array_keys($ageRanges)); ?>;
const ageCountsArr = <?php echo json_encode(array_values($ageRanges)); ?>;
const ageTotal = <?php echo $total; ?>;
const agePercents = ageCountsArr.map(c => ageTotal ? (c / ageTotal * 100).toFixed(2) : 0);

// สร้างข้อมูล scatter/line สำหรับเปอร์เซ็นต์
const ageData = agePercents.map((p, index) => ({ x: index+1, y: parseFloat(p) }));
const ctxAge = document.getElementById('ageChart').getContext('2d');
new Chart(ctxAge, {
    type: 'line',
    data: {
        datasets: [{
            label: 'กราฟแสดงช่วงอายุ',
            data: ageData,
            borderColor: '#ab5300ff',
            backgroundColor: '#88330fff',
            fill: false,
            tension: 0.2,
            pointRadius: 4,
            pointHoverRadius: 12,
            borderWidth: 3
        }]
    },
    options: {
        responsive: false,
        plugins: {
            legend: { 
                labels: { font: { size: 9 } } // ขนาด legend ใหญ่
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const index = context.raw.x - 1;
                        return ageLabels[index] + ': ' + context.raw.y.toFixed(2) + '%';
                    }
                }
            }
        },
        scales: {
            x: {
                type: 'linear',
                ticks: {
                    font: { size: 8 },  // ขนาดตัวเลขแกน X
                    callback: function(value) {
                        return ageLabels[value-1] || '';
                    }
                },
                title: { 
                    display: true, 
                    text: 'ช่วงอายุ',
                    font: { size: 9 }  // ขนาดชื่อแกน X
                }
            },
            y: {
                beginAtZero: true,
                max: 100,
                ticks: { font: { size: 8 } }, // ขนาดตัวเลขแกน Y
                title: { 
                    display: true, 
                    text: 'เปอร์เซ็นต์ (%)',
                    font: { size: 9 }  // ขนาดชื่อแกน Y
                }
            }
        }
    }
});

</script>


<script>
    //อาชีพ
const jobLabels = <?php echo json_encode($jobLabels); ?>;
const jobPercents = <?php echo json_encode($jobPercents); ?>;
const colors = <?php echo json_encode($colors); ?>;

const ctx = document.getElementById('jobChart').getContext('2d');

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['อาชีพ'], // แท่งเดียว
        datasets: jobLabels.map((label, i) => ({
            label: label,
            data: [jobPercents[i]],
            backgroundColor: colors[i]
        }))
    },
    options: {
        indexAxis: 'y', // แท่งแนวนอน
        responsive: false,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ' + context.raw + '%';
                    }
                }
            }
        },
        scales: {
            x: {
                stacked: true,
                beginAtZero: true,
                max: 100,
                title: { display: true, text: 'เปอร์เซ็น (%)' }
            },
            y: { stacked: true }
        }
    }
});
</script>
</div>

<h3 style="text-align:center; color:#6f482f; margin-top:20px;">
  ลักษณะนักศึกษา และความคิดเห็นเกี่ยวกับหลักสูตรวิศวกรรมคอมพิวเตอร์
</h3>
<div class="main-container">


  <!-- Column 1: Strength Part 2 -->
  <div class="column left-column">
    <div class="group-box">
      <div class="group-title">จุดเด่นของนักศึกษา</div>
      <?php
      foreach($strengthFields as $field => $label){
          $stmt = $pdo->query("SELECT AVG($field) as avg_score FROM parttwo_ent");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? round($avg,2) : 0;
          $percent = ($avg/5)*100;
          echo "<div class='topic-row'>
                  <div class='bar'><div class='fill' style='width:{$percent}%'>{$avg}</div></div>
                  <div class='topic-label'>{$label}</div>
                </div>";
      }
      ?>
    </div>
  </div>

  <!-- Column 2: Weakness Part 2 -->
  <div class="column right-column">
    <div class="group-box">
      <div class="group-title">จุดที่ควรปรับปรุงของนักศึกษา</div>
      <?php
      foreach($weakFields as $field => $label){
          $stmt = $pdo->query("SELECT AVG($field) as avg_score FROM parttwo_ent");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? round($avg,2) : 0;
          $percent = ($avg/5)*100;
          echo "<div class='topic-row'>
                  <div class='bar'><div class='fill' style='width:{$percent}%'>{$avg}</div></div>
                  <div class='topic-label'>{$label}</div>
                </div>";
      }
      ?>
    </div>
  </div>

  <!-- Column 3: Part 3 -->
  <div class="column">
    <!-- กล่องย่อย 3 กล่อง สำหรับ Part3 -->
    <?php
    // ดึงค่าเฉลี่ย Part3
    $stmt = $pdo->query("
      SELECT AVG(P3_11) as P3_11, AVG(P3_12) as P3_12,
             AVG(P3_13) as P3_13, AVG(P3_14) as P3_14,
             AVG(P3_21) as P3_21, AVG(P3_22) as P3_22
      FROM partthree_ent
      WHERE EntID IN (SELECT EntID FROM EntpersonalInfo)
    ");
    $avgPart3 = $stmt->fetch(PDO::FETCH_ASSOC);

    $part3Cols = [
        'ความคิดเห็น เนื้อหาหลักสูตร'=>[
        'P3_11'=>'ความทันสมัยของเนื้อหารายวิชา',
        'P3_12'=>'เนื้อหารายวิชาที่เรียนตรงกับความต้องการของตลาดแรงงาน',
        'P3_13'=>'การบูรณาการความรู้ทางทฤษฎี และปฏิบัติ',
        'P3_14'=>'ความทันสมัยมองเทคโนโลยีและเครื่องมือที่ใช้ในการเรียนการสอน'],
        'ความคิดเห็น ผลลัพธ์หลักสูตร'=>[
        'P3_21'=>'นักศึกษามีความรู้ความสามารถตรวตามมาตรฐานวิชาชีพ',
        'P3_22'=>'นักศึกษาสามารถนำความรู้ไปประยุกต์ใช้ในการทำงานจริง']
    ];

    foreach($part3Cols as $colTitle => $fields){
      echo "<div class='group-box'>
              <div class='group-title'>{$colTitle}</div>";
      foreach($fields as $field => $label){
          $avg = $avgPart3[$field] ? round($avgPart3[$field],2) : 0;
          $percent = ($avg/5)*100;
          echo "<div class='topic-row'>
                  <div class='bar'><div class='fill' style='width:{$percent}%'>{$avg}</div></div>
                  <div class='topic-label'>{$label}</div>
                </div>";
      }
      echo "</div>";
    }
    ?>
  </div>
</div>
<h3 style="text-align:center; color:#6f482f; margin-top:20px;">
  ความต้องการของท่าน ต่อนักศึกษาหลักสูตรวิศวกรรมคอมพิวเตอร์
</h3>

<div class="main-container1">
  <!-- Soft Skills -->
  <div class="chart-box1">
    <div class="title1">สิ่งที่นักศึกษาที่จบหลักสูตรสาขาวิชาวิศวกรรมคอมพิวเตอร์ควรมีทักษะ (Soft Skills)</div>
    <div class="chart-container1">
      <canvas id="strengthP4Pyramid"></canvas>
    </div>
  </div>

  <!-- Knowledge -->
  <div class="chart-box1">
    <div class="title1">สิ่งที่นักศึกษาที่จบหลักสูตรสาขาวิชาวิศวกรรมคอมพิวเตอร์ควรมีความรู้ (Knowledge)</div>
    <div class="chart-container1">
      <canvas id="weakP4Pyramid"></canvas>
    </div>
  </div>
</div>
<style>
/* พื้นหลังและฟอนต์ */
body {
  font-family: "Tahoma", sans-serif;
  background: #fdf7f0;
  margin: 0;
  padding: 0;
}

/* คอนเทนเนอร์หลัก */
.main-container1 {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 15px;
  padding: 15px;
}

/* กล่องกราฟ */
.chart-box1 {
  width: 80%;              /* ✅ กราฟแคบลงจากเต็มจอ */
  max-width: 1200px;
  background: #fad6d6ff;
  border: 1px solid #8B4513; /* ✅ กรอบรอบกล่อง */
  border-radius: 20px  ;
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
  padding: 25px;
}

/* หัวข้อ */
.title1 {
  font-size: 18px;
  font-weight: bold;
  color: #6f482f;
  text-align: center;
  margin-bottom: 10px;
}

/* พื้นที่กราฟ */
.chart-container1 {
  position: relative;
  height: 350px;
  width: 100%;                    /* ✅ ใช้แค่เต็มกล่อง */
  display: flex;                  /* ✅ ใช้ flex ช่วยจัดกลาง */
  justify-content: center;        /* ✅ จัดกลางแนวนอน */
  align-items: center;            /* ✅ จัดกลางแนวตั้ง */
}

/* ทำให้ responsive */
@media (max-width: 768px) {
  .chart-box1 {
    width: 95%;
    padding: 15px;
  }
  .title1 {
    font-size: 16px;
  }
  .chart-container1 {
    height: 280px;
  }
}
</style>



<script>
// Strength Part 4
const strengthLabelsP4 = <?php echo json_encode($strengthLabelsP4); ?>;
const strengthValuesP4 = <?php 
    echo json_encode(array_map(fn($v) => round($v/5*100,2), $strengthValuesP4)); 
?>;

const strengthColorsP4 = strengthValuesP4.map(v=>{
    const ratio = v / Math.max(...strengthValuesP4, 1);
    return `rgba(255, ${180 - ratio*80}, 71, 1)`;
});

new Chart(document.getElementById('strengthP4Pyramid'), {
    type: 'bar',
    data: {
        labels: strengthLabelsP4,
        datasets: [{
            label: 'เปอร์เซ็นต์',
            data: strengthValuesP4,
            backgroundColor: strengthColorsP4,
            borderRadius: 20,
            borderSkipped: false
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        scales: {
            x: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    color: '#4b2e1f', // ✅ สีอักษรแกน X
                    font: { size: 13 }
                },
                grid: { color: 'rgba(0,0,0,0.05)' } // สีเส้นตารางอ่อนๆ
            },
            y: {
                ticks: {
                    color: '#4b2e1f', // ✅ สีอักษรแกน Y
                    font: { size: 13 }
                },
                grid: { color: 'rgba(0,0,0,0.05)' }
            }
        },
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                bodyColor: '#3e2723', // ✅ สีอักษรใน tooltip
                backgroundColor: '#fff8e1', // พื้นหลัง tooltip
                titleColor: '#4b2e1f',
                callbacks: {
                    label: ctx => ctx.raw + ' %'
                }
            },
            title: {
                display: true,
                text: 'สิ่งที่นักศึกษาควรมีทักษะ (Soft Skills)',
                color: '#3e2723', // ✅ สีหัวข้อกราฟ
                font: { size: 16, weight: 'bold' }
            }
        }
    }
});

// Weakness Part 4
const weakLabelsP4 = <?php echo json_encode($weakLabelsP4); ?>;
const weakValuesP4 = <?php 
    echo json_encode(array_map(fn($v) => round($v/5*100,2), $weakValuesP4)); 
?>;

const weakColorsP4 = weakValuesP4.map(v=>{
    const ratio = v / Math.max(...weakValuesP4, 1);
    return `rgba(255, ${107 - ratio*40}, ${107 - ratio*40}, 1)`;
});

new Chart(document.getElementById('weakP4Pyramid'), {
    type: 'bar',
    data: {
        labels: weakLabelsP4,
        datasets: [{
            label: 'เปอร์เซ็นต์',
            data: weakValuesP4,
            backgroundColor: weakColorsP4,
            borderRadius: 20,
            borderSkipped: false
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        scales: {
            x: {
                beginAtZero: true,
                max: 100,
                ticks: {
                    color: '#4b2e1f',
                    font: { size: 13 }
                },
                grid: { color: 'rgba(0,0,0,0.05)' }
            },
            y: {
                ticks: {
                    color: '#4b2e1f',
                    font: { size: 13 }
                },
                grid: { color: 'rgba(0,0,0,0.05)' }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                bodyColor: '#3e2723',
                backgroundColor: '#fff8e1',
                titleColor: '#4b2e1f',
                callbacks: {
                    label: ctx => ctx.raw + ' %'
                }
            },
            title: {
                display: true,
                text: 'จุดที่นักศึกษาควรพัฒนาเพิ่มเติม (Weakness)',
                color: '#3e2723',
                font: { size: 16, weight: 'bold' }
            }
        }
    }
});

</script>

</body>
</html>
