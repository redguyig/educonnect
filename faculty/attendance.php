<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_FACULTY);
$db=getDB(); $uid=$_SESSION['user_id'];

// Save attendance batch
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['action'])&&$_POST['action']==='save'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/faculty/attendance.php');}
    $cid=(int)$_POST['course_id']; $date=$_POST['date'];
    $statuses=$_POST['status']??[];
    $stmt=$db->prepare("INSERT INTO attendance(student_id,course_id,date,status,marked_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)");
    foreach($statuses as $sid=>$status){
        $stmt->execute([(int)$sid,$cid,$date,$status,$uid]);
    }
    setFlash('success','Attendance saved for '.formatDate($date));
    redirect(BASE_URL.'/faculty/attendance.php?course='.$cid.'&date='.$date);
}

$courses=$db->prepare("SELECT id,name,code FROM courses WHERE faculty_id=? AND is_active=1 ORDER BY name");
$courses->execute([$uid]); $courseList=$courses->fetchAll();

$selCourse=isset($_GET['course'])?(int)$_GET['course']:($courseList[0]['id']??0);
$selDate=$_GET['date']??date('Y-m-d');

$students=[]; $attMap=[];
if($selCourse){
    $stmtS=$db->prepare("SELECT u.id,u.name,u.email FROM enrollments e JOIN users u ON u.id=e.student_id WHERE e.course_id=? ORDER BY u.name");
    $stmtS->execute([$selCourse]); $students=$stmtS->fetchAll();
    $stmtA=$db->prepare("SELECT student_id,status FROM attendance WHERE course_id=? AND date=?");
    $stmtA->execute([$selCourse,$selDate]); foreach($stmtA->fetchAll() as $a) $attMap[$a['student_id']]=$a['status'];
}

// Attendance summary per student
$summary=[];
if($selCourse){
    $stmtSum=$db->prepare("SELECT student_id,status,COUNT(*) AS cnt FROM attendance WHERE course_id=? GROUP BY student_id,status");
    $stmtSum->execute([$selCourse]); foreach($stmtSum->fetchAll() as $r) $summary[$r['student_id']][$r['status']]=$r['cnt'];
}

$pageTitle='Attendance';$activeNav='attendance';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">Mark Attendance</div>
</div>

<!-- Controls -->
<div class="ec-card mb-4" style="padding:16px 20px">
  <form method="GET" style="display:flex;gap:14px;flex-wrap:wrap;align-items:center">
    <div style="flex:1;min-width:180px">
      <label class="ec-form-label">Course</label>
      <select name="course" class="ec-select" onchange="this.form.submit()">
        <?php foreach($courseList as $c): ?>
          <option value="<?=$c['id']?>" <?=$selCourse==$c['id']?'selected':''?>><?=sanitize($c['name'])?> (<?=sanitize($c['code'])?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="ec-form-label">Date</label>
      <input type="date" name="date" class="ec-input" value="<?=$selDate?>" max="<?=date('Y-m-d')?>" onchange="this.form.submit()">
    </div>
  </form>
</div>

<?php if($students): ?>
<form method="POST">
  <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="course_id" value="<?=$selCourse?>">
  <input type="hidden" name="date" value="<?=$selDate?>">

  <div class="ec-card mb-3">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
      <div class="ec-section-title">Students — <?=formatDate($selDate,'d M Y')?></div>
      <div style="display:flex;gap:8px;align-items:center">
        <span style="color:var(--muted);font-size:.8rem">Mark all:</span>
        <select id="selectAllAttendance" class="ec-select" style="width:auto">
          <option value="present">Present</option>
          <option value="absent">Absent</option>
          <option value="late">Late</option>
        </select>
      </div>
    </div>
    <div class="ec-table-wrap">
      <table class="ec-table">
        <thead><tr><th>#</th><th>Student</th><th>Today</th><th>Present</th><th>Absent</th><th>Late</th></tr></thead>
        <tbody>
        <?php foreach($students as $i=>$s):
          $cur=$attMap[$s['id']]??'present';
          $p=$summary[$s['id']]['present']??0;
          $ab=$summary[$s['id']]['absent']??0;
          $lt=$summary[$s['id']]['late']??0;
          $total=$p+$ab+$lt; $pct=$total?round($p/$total*100):100;
        ?>
        <tr>
          <td style="color:var(--muted)"><?=$i+1?></td>
          <td>
            <div style="font-weight:600"><?=sanitize($s['name'])?></div>
            <div style="font-size:.75rem;color:var(--muted)"><?=sanitize($s['email'])?></div>
          </td>
          <td>
            <select name="status[<?=$s['id']?>]" class="ec-select att-status" style="width:auto">
              <option value="present" <?=$cur==='present'?'selected':''?>>Present</option>
              <option value="absent"  <?=$cur==='absent'?'selected':''?>>Absent</option>
              <option value="late"    <?=$cur==='late'?'selected':''?>>Late</option>
            </select>
          </td>
          <td><span style="color:var(--success);font-weight:600"><?=$p?></span></td>
          <td><span style="color:var(--danger);font-weight:600"><?=$ab?></span></td>
          <td><span style="color:var(--warning);font-weight:600"><?=$lt?></span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-save"></i> Save Attendance</button>
</form>
<?php else: ?>
<div class="ec-card text-center" style="padding:60px"><p style="color:var(--muted)">No students enrolled in this course.</p></div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
