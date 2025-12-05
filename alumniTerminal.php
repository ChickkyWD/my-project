<?php
include 'connect.php';
header('Content-Type: text/html; charset=utf-8');

// ตั้งค่า timezone
date_default_timezone_set('Asia/Bangkok');
$current_time = date('d/m/Y');

try {
    // จำนวนผู้ตอบทั้งหมด
    $stmt = $pdo->query("SELECT COUNT(AluID) as total FROM AlupersonalInfo");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    $allGenders = ['ชาย', 'หญิง', 'เพศทางเลือก'];

    // ดึงจำนวนผู้ตอบรวม
    $stmt = $pdo->query("SELECT COUNT(AluID) as total FROM AlupersonalInfo");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $total = isset($row['total']) ? (int)$row['total'] : 0;

    // ดึงจำนวนผู้ตอบตามเพศ
    $stmt = $pdo->query("SELECT gender, COUNT(AluID) as count FROM AlupersonalInfo GROUP BY gender");
    $gendersData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // จัดเป็น array สะดวกต่อการใช้งาน
    $genderCounts = [];
    foreach ($allGenders as $gender) {
        $genderCounts[$gender] = 0; // ค่าเริ่มต้นเป็น 0
    }

    // แทนค่าจากฐานข้อมูล
    foreach ($gendersData as $g) {
        $genderCounts[$g['gender']] = (int)$g['count'];
    }

    // เพศ
    $stmt = $pdo->query("SELECT gender, COUNT(AluID) as count FROM AlupersonalInfo GROUP BY gender");
    $genders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ดึงข้อมูลอายุทั้งหมด
$stmt = $pdo->query("SELECT age_range FROM AlupersonalInfo");
$ages = $stmt->fetchAll(PDO::FETCH_COLUMN);

// ตั้งค่าช่วงอายุ
$ageRanges = [
    'ต่ำกว่า 20 ปี' => 0,
    '21-25 ปี' => 0,
    '26-30 ปี' => 0,
    '31-35 ปี' => 0,
    'มากกว่า 35 ปี' => 0
];

// นับจำนวนคนในแต่ละช่วง
foreach ($ages as $age) {
    if ($age !== null && $age !== '') {
        $age = (int)$age;
        if ($age < 20) {
            $ageRanges['ต่ำกว่า 20 ปี']++;
        } elseif ($age >= 21 && $age <= 25) {
            $ageRanges['21-25 ปี']++;
        } elseif ($age >= 26 && $age <= 30) {
            $ageRanges['26-30 ปี']++;
        } elseif ($age >= 31 && $age <= 35) {
            $ageRanges['31-35 ปี']++;
        } else {
            $ageRanges['มากกว่า 35 ปี']++;
        }
    }
}

$allWorkStatus = ['ว่างงาน','ทำงาน','ศึกษาต่อในระดับที่สูงขึ้น'];
$workStatusCounts = [];
foreach($allWorkStatus as $status){
    $workStatusCounts[$status] = 0; // ค่าเริ่มต้น
}

// ดึงจากฐานข้อมูล
$stmt = $pdo->query("SELECT employment_status, COUNT(AluID) as count FROM AlupersonalInfo GROUP BY employment_status");
$workData = $stmt->fetchAll(PDO::FETCH_ASSOC);


foreach($workData as $w){
    if(isset($workStatusCounts[$w['employment_status']])){
        $workStatusCounts[$w['employment_status']] = (int)$w['count'];
    }
}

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


$jobLabels = array_keys($allWorkTypes);
$jobCounts = array_values($allWorkTypes);
$jobPercents = array_map(function($c) use ($total) {
    return $total > 0 ? round(($c / $total) * 100, 2) : 0;
}, $jobCounts);

$colors = ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'];


$stmt = $pdo->query("SELECT * FROM parttwo_alu");
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

//ด้านหลักสูตร
$strengthFields = [
    'curriculum1'=>'ความทันสมัยของเนื้อหารายวิชา',
    'curriculum2'=>'เนื้อหารายวิชาที่เรียนตรงกับความต้องการของตลาดแรงงาน',
    'curriculum3'=>'โครงสร้างหลักสูตรสามารถศึกษาให้จบได้ภายในระยะเวลาที่กำหนด',
    'curriculum4'=>'ความทันสมัยของเทคโนโลยีที่ใช้ในการเรียนการสอน',
    'curriculum5'=>'เมื่อสำเร็จการศึกษาสามารถบูรณาการความรู้ทางทฤษฎีและปฏิบัติ',
    'curriculum6'=>'หลักสูตรมีส่วนช่วยพํฒนา/ขัดเกลาให้ท่านเป็นคนดี มีคุณธรรม มีวินัย และมีความรับผิดชอบ',
    'curriculum7'=>'หลักสูตรยังเป็นที่ต้องการของตลาดแรงงาน'
];

// 2. ด้านอาจารย์ผู้สอน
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

$stmt = $pdo->query("SELECT * FROM partthree_alu");
$data3 = $stmt->fetchAll(PDO::FETCH_ASSOC);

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


$skillFields = [
    'skill1' => 'ทักษะภาษาต่างประเทศ',
    'skill2' => 'ความเป็นผู้นำ',
    'skill3' => 'ทักษะการวิเคราะห์และแก้ปัญหา',
    'skill4' => 'การมีมนุษยสัมพันธ์/ทำงานเป็นทีม',
    'skill5' => 'อื่นๆ',
];

$skillCounts = countSelections3($data3, $skillFields);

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

} catch (Exception $e) {
    die("เกิดข้อผิดพลาด: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>สรุปผลแบบสอบถามศิษย์เก่า</title>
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
    line-height: 0.5; 
    margin-bottom: 5px; 
   
}
h3 {
    text-align: center;
    color: #924808;
}

.date .content p {
    margin: 0;
    font-weight: bold;
    font-size: 16px;
    text-align: center;  
}

.date-container {
  display: flex;
  justify-content: center; 
  gap: 20px; 
  margin-bottom: 15px;
}

.date-box {
  background: #fff7ed;
  border: 1px solid #b45f06;
  border-radius: 5px;
  padding: 10px 20px;
  text-align: center;
  min-width: 150px; 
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
   border-bottom: 2px solid #b45f06; 

  }

.date{
    background: none; 
   padding:6px; 
   border:1px solid #b45f06; 
   border-radius:5px; 
   box-shadow:0 1px 5px rgba(246, 0, 0, 0.1); 
   margin-bottom:12px; 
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
    box-shadow: 2px 2px 10px rgba(0,0,0,0.1); 

}

table {
    width: 80%;
    margin-bottom: 20px;
    border-collapse: collapse; 
    text-align: center; 
}

th, td {
    padding: 4px;
    text-align: center; 
    vertical-align: middle; 
}


th.name-col, td.name-col {
    font-size: 12px;
    width: 125px;
    text-align: right; 
}

th.count-col, td.count-col {
    font-size: 12px;
    width: 74px;
    text-align: left;
}
th.name-col1, td.name-col1 {
    font-size: 12px;
    width: 170px;
    text-align: right; 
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
    flex-wrap: wrap; 
}

.chart-box {
    background: #fff7ed;
    border: 1px solid #b45f06;
    border-radius: 10px;
    padding: 10px;
    width: 400px;
    text-align: center;
}
.chart-box1 {
    background: #fff7ed;
    border: 1px solid #b45f06;
    border-radius: 10px;
    padding: 15px;
    text-align: center;
    max-width: 1280px; 
    margin: 20px auto; 
    box-shadow: 2px 2px 10px rgba(0,0,0,0.1);
}

.title1 {
    font-weight: bold;
    font-size: 20px;
    color: #4b2e1f;
    margin-bottom: 20px;
    border-bottom: 2px solid #b45f06;
    padding-bottom: 5px;
}

.main-container1 {
    display: flex;
    justify-content: center; 
    gap: 25px; 
    flex-wrap: wrap; 
}

/* แต่ละคอลัมน์ */
.column1 {
    flex: 1 1 32%; 
    max-width: 400px;
    min-width: 280px;
    background: #fff7ed;
    border-radius: 14px;
    padding: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    box-sizing: border-box;
    transition: transform 0.2s, box-shadow 0.2s;
}

.column1:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.15);
}

/* หัวข้อแต่ละคอลัมน์ */
.section1-title {
    font-weight: bold;
    font-size: 18px;
    margin-bottom: 12px;
    color: #4b2e1f;
    text-decoration: underline;
    text-align: center;
}

.topic-row1 {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 3px 0;
    text-align: right;
}
.topic-row {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 3px 0;
}

/* ชื่อหัวข้อ */
.topic-label {
    width: 45%;
    font-size: 13px;
    color: #333;
}

/* แถบกราฟ */
.bar {
    flex: 1;
    background: #fdf7f0;
    border-radius: 3px;
    height: 18px;
    overflow: hidden;
    position: relative;
}

/* แถบสีเติมเต็ม */
.fill {
    height: 100%;
    background: linear-gradient(90deg, #b45f06, #743712, #572005, #3d2103);
    text-align: right;
    color: white;
    font-size: 9px;
    font-weight: bold;
    line-height: 18px;
    padding-right: 3px;
    border-radius: 3px;
}

@media (max-width: 992px) {
    .column1 {
        flex: 1 1 45%;
    }
}

@media (max-width: 600px) {
    .column1 {
        flex: 1 1 100%;
    }
    .topic-row { 
        flex-direction: column; 
        align-items: flex-start; 
    }
    .topic-label { width: 100%; font-size: 12px; }
    .bar { width: 100%; }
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

.chart-box {
  margin-top: 20px;
}

.title {
  font-size: 20px;
  font-weight: bold;
  color: #4b2e1f;
  margin-bottom: 15px;
}

.main-container {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 20px;
  flex-wrap: wrap;
}

.column {
  flex: 1 1 calc(33.333% - 20px);
  background: #fff7ed;
  border-radius: 12px;
  padding: 15px;
  box-shadow: 0 0 10px rgba(0,0,0,0.1);
}
.column2 {
  flex: 1 1 calc(40% - 20px);
  background: #fff7ed;
  border-radius: 12px;
  padding: 15px;
  box-shadow: 0 0 10px rgba(0,0,0,0.1);
}

.section-title {
  font-weight: bold;
  font-size: 16px;
  margin-bottom: 8px;
  color: #4b2e1f;
  text-decoration: underline;
}

.topic-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 5px 0;
}

.topic-label {
  width: 45%;
  font-size: 13px;
  color: #333;
}

.bar {
  flex: 1;
  background: #f3e7da;
  border-radius: 5px;
  height: 18px;
  overflow: hidden;
  position: relative;
}

.fill {
  height: 100%;
  background: linear-gradient(90deg, #b45f06, #743712);
  text-align: right;
  color: #fff;
  font-size: 11px;
  font-weight: bold;
  line-height: 18px;
  padding-right: 4px;
  border-radius: 5px;
}

@media (max-width: 992px) {
  .column {
    flex: 1 1 45%;
  }
     h2 {
        font-size: 28px;
    } 
}
@media (max-width: 600px) {
  .column {
    flex: 1 1 100%;
  }
      h2 {
        font-size: 22px;
    }
}

</style>

</head>
<body>
<div class="contentone">

<h2>ALUMNI SURVEY RESOULT</h2>
<h3>สรุปผลแบบสอบถามศิษย์เก่า เพื่อการพัฒนาหลักสูตร วศ.บ.วิศวกรรมคอมพิวเตอร์ มทร.ล้านนา ตาก</h3>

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
    <canvas id="ageChart" width="400" height="230"></canvas>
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
    <canvas id="jobChart" width="400" height="230"></canvas>
  </div>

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
                labels: { font: { size: 9 } } 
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
        labels: ['อาชีพ'],
        datasets: jobLabels.map((label, i) => ({
            label: label,
            data: [jobPercents[i]],
            backgroundColor: colors[i]
        }))
    },
    options: {
        indexAxis: 'y', 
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



<div class="chart-box1">
  <div class="title1">ตอนที่ 2 : ความพึงพอใจของศิษย์เก่าที่มีต่อหลักสูตร</div>

  <div class="main-container1">

    <!-- คอลัมน์ที่ 1 -->
    <div class="column1">
      <div class="section1-title">ด้านหลักสูตร</div>
      <?php
      foreach ($strengthFields as $col => $label) {
          $stmt = $pdo->query("SELECT AVG($col) as avg_score FROM parttwo_alu");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? number_format($avg, 2) : 0;
          $percent = ($avg / 5) * 100;

          echo "
          <div class='topic-row1'>
            <div class='topic-label'>$label</div>
            <div class='bar'><div class='fill' style='width: {$percent}%;'>{$avg}</div></div>
          </div>";
      }
      ?>
    </div>

    <!-- คอลัมน์ที่ 2 -->
    <div class="column1">
      <div class="section1-title">ด้านอาจารย์ผู้สอน</div>
      <?php
      foreach ($weakFields as $col => $label) {
          $stmt = $pdo->query("SELECT AVG($col) as avg_score FROM parttwo_alu");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? number_format($avg, 2) : 0;
          $percent = ($avg / 5) * 100;

          echo "
          <div class='topic-row1'>
            <div class='topic-label'>$label</div>
            <div class='bar'><div class='fill' style='width: {$percent}%;'>{$avg}</div></div>
          </div>";
      }
      ?>
    </div>

    <!--คอลัมน์ที่ 3 -->
    <div class="column1">
      <div class="section1-title">ด้านสิ่งแวดล้อมและการเรียนรู้</div>
      <?php
      foreach ($environment as $col => $label) {
          $stmt = $pdo->query("SELECT AVG($col) as avg_score FROM parttwo_alu");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? number_format($avg, 2) : 0;
          $percent = ($avg / 5) * 100;

          echo "
          <div class='topic-row1'>
            <div class='topic-label'>$label</div>
            <div class='bar'><div class='fill' style='width: {$percent}%;'>{$avg}</div></div>
          </div>";
      }
      ?>
    </div>

  </div> <!-- ปิด main-container -->
</div>


<div class="chart-box1">
  <div class="title1">ตอนที่ 3 : ทักษะและความรู้ที่ศิษย์เก่าควรมี</div>

  <div class="main-container1" style="justify-content:center; gap: 25px;">
    
    <!-- คอลัมน์ 1: ทักษะ -->
    <div class="column2">
      <div class="section1-title">ทักษะ (Skills)</div>
      <?php
      foreach ($skillFields as $col => $label) {
          $stmt = $pdo->query("SELECT AVG($col) as avg_score FROM partthree_alu");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? number_format($avg, 2) : 0;
          $percent = ($avg / 5) * 100;

          echo "
          <div class='topic-row1'>
            <div class='topic-label'>$label</div>
            <div class='bar'><div class='fill' style='width: {$percent}%;'>{$avg}</div></div>
          </div>";
      }
      ?>
    </div>

    <!-- คอลัมน์ 2: ความรู้ -->
    <div class="column2">
      <div class="section1-title">ความรู้ (Knowledge)</div>
      <?php
      foreach ($knowledgeFields as $col => $label) {
          $stmt = $pdo->query("SELECT AVG($col) as avg_score FROM partthree_alu");
          $avg = $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
          $avg = $avg ? number_format($avg, 2) : 0;
          $percent = ($avg / 5) * 100;

          echo "
          <div class='topic-row1'>
            <div class='topic-label'>$label</div>
            <div class='bar'><div class='fill' style='width: {$percent}%;'>{$avg}</div></div>
          </div>";
      }
      ?>
    </div>

  </div> 
</div>
</body>
</html>
