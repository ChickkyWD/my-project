<?php
include 'connect.php';

// ตั้งค่า timezone
date_default_timezone_set('Asia/Bangkok');
$current_time = date('d/m/Y');

// กำหนดกลุ่มและหัวข้อ
$groups = [
    'ปัจจัยที่มีผลต่อการเลือกเรียนหลักสูตร' => ['reputation'=>'ชื่อเสียงของมหาวิทยาลัย','locationU'=>'ที่ตั้งของมหาวิทยาลัย','promotion'=>'การประชาสัมพันธ์จากมหาวิทยาลัย/คณะ/หลักสูตร','modern'=>'หลักสูตรมีความทันสมัย','teaching_quality'=>'การจัดการเรียนการสอนได้มาตรฐาน','employment_rate'=>'จำนวนผู้สำเร็จการศึกษาได้งานทำสูง','cost'=>'ค่าใช้จ่ายในการศึกษามีความเหมาะสม','quota'=>'การให้โควต้า','idol'=>'มีบุคคลที่ประทับใจ(Idol) เป็นศิษย์เก่า','advice'=>'ได้รับคำแนะนำจากผู้อื่น'],
    'ความคาดหวังต่อหลักสูตร' => ['job_market'=>'สอดคล้องกับตลาดแรงงาน','extra_activities'=>'มีกิจกรรมเสริมหลักสูตรฯ ที่เป็นประโยชน์','ethics'=>'มีกิจกรรมส่งเสริมคุณธรรม จริยธรรม และทักษะ'],
    'ความคาดหวังที่มีต่ออาจารย์ผู้สอน' => ['teacher_experience'=>'อาจารย์มีประสบการณ์และความรู้','teaching_tools'=>'ถ่ายทอดความรู้และใช้สื่อการสอนได้เหมาะสม','hands_on'=>'เน้นการเรียนการสอนเชิงปฏิบัติจริง'],
    'ความคาดหวังต่อการให้บริการทางการศึกษา' => ['facility'=>'มีอาคารเรียน/ห้องเรียน/ห้องปฏิบัติการเพียงพอ','environment'=>'สิ่งแวดล้อมเหมาะสมต่อการเรียนรู้','computers'=>'มีเครื่องคอมพิวเตอร์เพียงพอและมีประสิทธิภาพ','internet'=>'ระบบเครือข่ายอินเทอร์เน็ต/WiFi เพียงพอ','lab_equipment'=>'ความทันสมัยของอุปกรณ์ห้องปฏิบัติการ'],
    'ความคาดหวังด้านทักษะที่จะได้รับ' => ['programming'=>'การเขียนโปรแกรม','ai'=>'ปัญญาประดิษฐ์และการเรียนรู้ของเครื่อง (AI/ML)','data_science'=>'วิทยาการข้อมูลและการวิเคราะห์ข้อมูล','network'=>'การสร้างและดูแลระบบเครือข่ายคอมพิวเตอร์','iot'=>'การพัฒนาและควบคุมอุปกรณ์','problem_solving'=>'การแก้ปัญหาอย่างเป็นระบบ','teamwork'=>'การทำงานเป็นทีม','communication'=>'การสื่อสารและการนำเสนอ'],
    'ความคาดหวังด้านการศึกษาต่อ/ได้งานทำ' => ['higher_study'=>'ต้องการศึกษาต่อในระดับที่สูงขึ้น','government'=>'ต้องการทำงานในหน่วยงานของรัฐ','private_sector'=>'ต้องการทำงานในหน่วยงานของเอกชน']
];

$table = "parttwo_stu";

// นับจำนวนคนทั้งหมด, ชาย/หญิง, การศึกษา
$male = $female = 0;
$edu_counts = ['ปวช.'=>0,'ปวส.'=>0,'ม.6'=>0];

try {
    // จำนวนทั้งหมด
    $stmt_total = $pdo->query("SELECT COUNT(DISTINCT StuID) as total FROM StupersonalInfo");
    $total_students = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];

    // จำนวนชาย/หญิง
    $stmt_gender = $pdo->query("SELECT gender, COUNT(DISTINCT StuID) as count FROM StupersonalInfo GROUP BY gender");
    foreach($stmt_gender->fetchAll(PDO::FETCH_ASSOC) as $g){
        $gender = strtolower(trim($g['gender']));
        if($gender == 'ชาย') $male = $g['count'];
        if($gender == 'หญิง') $female = $g['count'];
    }

    // จำนวนการศึกษา
    $stmt_edu = $pdo->query("SELECT education, COUNT(DISTINCT StuID) as count FROM StupersonalInfo WHERE education IN ('ปวช.','ปวส.','ม.6') GROUP BY education");
    foreach($stmt_edu->fetchAll(PDO::FETCH_ASSOC) as $e){
        $edu = trim($e['education']);
        if(isset($edu_counts[$edu])) $edu_counts[$edu] = $e['count'];
    }

    $total_edu = array_sum($edu_counts);
    $edu_percent = [];
    if($total_edu>0){
        foreach($edu_counts as $c) $edu_percent[] = round(($c/$total_edu)*100,1);
    } else $edu_percent=[0,0,0];

    $edu_labels = array_keys($edu_counts);

} catch(PDOException $e){
    die("เกิดข้อผิดพลาด: ".$e->getMessage());
}

// คำนวณคะแนนเฉลี่ยรวม
$total_avg = 0;
$count_columns = 0;
foreach($groups as $group){
    foreach($group as $column => $label){
        $stmt = $pdo->query("SELECT AVG($column) as avg_score FROM $table");
        $total_avg += $stmt->fetch(PDO::FETCH_ASSOC)['avg_score'];
        $count_columns++;
    }
}
$overall_avg = round($total_avg / $count_columns, 2);
?>

<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>

<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>สรุปผลแบบสอบถามนักเรียน/นักศึกษา</title>
<style>
body { 
  font-family: Tahoma,sans-serif;
  background: #fdf7f0 ; 
  margin:0;
  padding:10px; 
  display:flex; 
  justify-content:center; 
}
.page-wrapper { 
  max-width:1200px; 
  width:100%; 
}
h2 { 
  text-align:center; 
  margin-bottom:10px; 
}
.main-container {
    display: flex;
    gap: 15px;
    align-items: flex-start;
    justify-content: center; /* จัดแนวนอนกลาง */
    max-width: 1200px;       /* ไม่ให้เกินจอ */
    margin: 0 auto;          /* จัดกลางหน้าจอ */
}
/* Sidebar */
.left-sidebar {
  flex: 1;
  max-width: 200px;
}
.sidebar-box { 
  background:white; 
  padding:12px; 
  border:1px solid #b45f06; 
  border-radius:6px; 
  box-shadow:0 2px 4px rgba(175, 17, 17, 0.1);
}
.sidebar-title { 
  font-weight:bold; 
  font-size:15px; 
  margin-bottom:6px; 
   color:#924808; 
   padding-bottom:3px;
   text-align: center;
   border-bottom: 2px solid #b45f06; /* เพิ่มเส้นใต้หัวข้อ */

  }

.sidebar-box,
.group-box {
  background: none; 
  padding:6px; 
  border:1px solid #b45f06; 
  border-radius:5px; 
  box-shadow:0 1px 5px rgba(246, 0, 0, 0.1); 
  margin-bottom:12px; /* เพิ่มระยะห่างระหว่างกล่อง */

}

.sidebar-content p { font-size:12px; 
  color:#3d2103; 
  margin:4px 0;
 }
.sidebar-content strong { 
  color:#b45f06; 
}
/* Content กราฟแถบ */
.content-container { 
  flex:1; 
  display:flex; 
  gap:12px; 
  align-items:flex-start; 
  width:100%; 
}
.column { 
  flex:1; 
  display:flex; 
  flex-direction:column; 
  gap:12px; 
}
.group-box { 
  background:white; 
  padding:6px; 
  /*border:1px solid #b45f06; 
  border-radius:5px; */
  box-shadow:0 1px 2px rgba(242, 4, 4, 0.1); 
}
.group-title { 
  font-size:15px; 
  font-weight:bold; 
  margin-bottom:4px; 
  color:#924808; 
  padding-bottom:2px;
}
.topic-row { 
  display:flex; 
  align-items:center; 
  gap:7px; 
  margin:3px 0;
 }
.bar { 
  background: #f9bf8dff; 
  border-radius:3px; 
  overflow:hidden; 
  height:18px; 
  width:220px; 
  position:relative; 
}
.fill { 
  height:100%; 
  background: linear-gradient(90deg,#b45f06,#743712,#572005,#3d2103); 
  text-align:right; 
  color:white; 
  font-size:9px; 
  font-weight:bold; 
  line-height:18px; 
  padding-right:3px;
}
.topic-label { 
min-width:140px; 
font-size:12px; 
color:#3d2103; 
flex:1;
}
.date {
    text-align: center;
}
.sidebar-content.two-columns {
  display: flex;
  gap: 12px; /* ระยะห่างระหว่างคอลัมน์ */
}

.sidebar-content.two-columns .col {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px; /* ระยะห่างแนวตั้งระหว่างบรรทัด */
}
.header h2 {
    font-size: 30px;
    font-weight: bold;
    color: #572005;
    text-align: center;
}
.header h3 {
    font-size: 20px;
    font-weight: bold;
    color:#924808;
    text-align: center;
}
.sidebar-box.note-box {
  border: none;      /* เอาขอบออก */
  border-radius: 0;  /* ไม่ให้มุมโค้ง */
  box-shadow: none;  /* เอาเงาออก */
}
/* สำหรับมือถือ */
@media (max-width: 768px) {
  .main-container {
    flex-direction: column; 
    align-items: center;  /* จัดแนวนอนกลาง */
  }

  .left-sidebar,
  .content-container {
    width: 100%;       
    max-width: 600px;  
  }

  .content-container {
    flex-direction: column; 
    gap: 12px;
  }

  .column {
    flex: 1 1 100%;  
    max-width: 100%;
  }
}
</style>
</head>
<body>
<div class="page-wrapper">
<div class="header">
    <h2>STUDENT SURVEY RESULTS</h2>
    <h3>สรุปผลแบบสอบถามความต้องการ และความคาดหวังต่อการเข้าศึกษาหลักสูตร วศ.บ.วิศวกรรมคอมพิวเตอร์ มทร.ล้านนา ตาก</h3>
</div>

<div class="main-container">
<!-- Sidebar -->
<div class="left-sidebar">
<div class="sidebar-box note-box">
<div class="sidebar-title">🕒 วันที่รายงานผล</div>
<div class="sidebar-content"><p class="date"><strong><?php echo $current_time;?></strong></p></div>
</div>

<div class="sidebar-box note-box">
<div class="sidebar-title">👥 จำนวนคน</div>
<div class="sidebar-content two-columns">
  <div class="col">
    <p>TOTAL: <strong><?php echo $total_students;?></strong> คน</p>
    <p>• ชาย: <strong><?php echo $male;?></strong> คน</p>
    <p>• หญิง: <strong><?php echo $female;?></strong> คน</p>
  </div>
  <div class="col">
    <p>• ปวช.: <strong><?php echo $edu_counts['ปวช.'];?></strong> คน</p>
    <p>• ปวส.: <strong><?php echo $edu_counts['ปวส.'];?></strong> คน</p>
    <p>• ม.6: <strong><?php echo $edu_counts['ม.6'];?></strong> คน</p>
  </div>
</div>
</div>

<div class="sidebar-box note-box">
<div class="sidebar-title">🎓 การศึกษา</div>
<div class="sidebar-content">
<canvas id="eduSidebarChart" width="180" height="180"></canvas>
</div>
</div>

<div class="sidebar-box note-box">
<div class="sidebar-title">💡 หมายเหตุ</div>
<div class="sidebar-content">
<p>• คะแนนเฉลี่ยคิดจากระดับความพึงพอใจ 1-5</p>
</div>
</div>

</div> <!-- end left-sidebar -->

<!-- Content กราฟ -->
<div class="content-container">
<div class="column left-column">
<?php
$leftGroups = ['ปัจจัยที่มีผลต่อการเลือกเรียนหลักสูตร','ความคาดหวังต่อหลักสูตร','ความคาดหวังด้านการศึกษาต่อ/ได้งานทำ'];
foreach($leftGroups as $groupName){
    if(isset($groups[$groupName])){
        echo "<div class='group-box'><div class='group-title'>{$groupName}</div>";
        foreach($groups[$groupName] as $column=>$label){
            $stmt=$pdo->query("SELECT AVG($column) as avg_score FROM $table");
            $avg=round($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'],2);
            $percent=($avg/5)*100;
            echo "<div class='topic-row'><div class='bar'><div class='fill' style='width:{$percent}%'>{$avg}</div></div><div class='topic-label'>{$label}</div></div>";
        }
        echo "</div>";
    }
}
?>
</div>

<div class="column right-column">
<?php
$rightGroups = ['ความคาดหวังต่อการให้บริการทางการศึกษา','ความคาดหวังด้านทักษะที่จะได้รับ','ความคาดหวังที่มีต่ออาจารย์ผู้สอน'];
foreach($rightGroups as $groupName){
    if(isset($groups[$groupName])){
        echo "<div class='group-box'><div class='group-title'>{$groupName}</div>";
        foreach($groups[$groupName] as $column=>$label){
            $stmt=$pdo->query("SELECT AVG($column) as avg_score FROM $table");
            $avg=round($stmt->fetch(PDO::FETCH_ASSOC)['avg_score'],2);
            $percent=($avg/5)*100;
            echo "<div class='topic-row'><div class='bar'><div class='fill' style='width:{$percent}%'>{$avg}</div></div><div class='topic-label'>{$label}</div></div>";
        }
        echo "</div>";
    }
}
?>
</div>
</div>
</div>

<script>
Chart.register(ChartDataLabels);
const ctxEdu = document.getElementById('eduSidebarChart').getContext('2d');
new Chart(ctxEdu,{
    type:'pie',
    data:{labels: <?php echo json_encode($edu_labels); ?>, datasets:[{data: <?php echo json_encode($edu_percent); ?>, backgroundColor:['#7c2c18ff','#c95f58ff','#b14626ff']}]},
    options:{
        responsive:false,
        plugins:{
            legend:{position:'bottom', labels:{font:{size:11}}},
            datalabels:{color:'#fff', formatter:function(value){return value+'%';}, font:{weight:'bold', size:12}}
        }
    },
    plugins:[ChartDataLabels]
});
</script>
</body>
</html>