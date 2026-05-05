<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_FACULTY);

$db  = getDB();
$uid = $_SESSION['user_id'];

// Create course
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='create_course') {
    if (!verifyCsrf($_POST['csrf_token']??'')) { setFlash('danger','Invalid request.'); redirect(BASE_URL.'/faculty/courses.php'); }
    $stmt=$db->prepare("INSERT INTO courses(name,code,faculty_id,department,semester,description) VALUES(?,?,?,?,?,?)");
    try {
        $stmt->execute([trim($_POST['name']),strtoupper(trim($_POST['code'])),$uid,trim($_POST['department']),trim($_POST['semester']),trim($_POST['description']??'')]);
        setFlash('success','Course created successfully!');
    } catch(PDOException $e) { setFlash('danger','Course code already exists.'); }
    redirect(BASE_URL.'/faculty/courses.php');
}

// Enrol/remove student
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && in_array($_POST['action'],['enrol','remove'])) {
    if (!verifyCsrf($_POST['csrf_token']??'')) { setFlash('danger','Invalid request.'); redirect(BASE_URL.'/faculty/courses.php'); }
    $cid=(int)$_POST['course_id']; $sid=(int)$_POST['student_id'];
    if ($_POST['action']==='enrol') {
        $db->prepare("INSERT IGNORE INTO enrollments(student_id,course_id) VALUES(?,?)")->execute([$sid,$cid]);
        setFlash('success','Student enrolled.');
    } else {
        $db->prepare("DELETE FROM enrollments WHERE student_id=? AND course_id=?")->execute([$sid,$cid]);
        setFlash('success','Student removed.');
    }
    redirect(BASE_URL.'/faculty/courses.php?view='.$cid);
}

$courses=$db->prepare("SELECT c.*,(SELECT COUNT(*) FROM enrollments WHERE course_id=c.id) AS enrolled FROM courses c WHERE c.faculty_id=? ORDER BY c.created_at DESC");
$courses->execute([$uid]); $list=$courses->fetchAll();

// View single course students
$viewCourse=null; $enrolled=[]; $allStudents=[];
if (isset($_GET['view'])) {
    $cid=(int)$_GET['view'];
    $vcStmt=$db->prepare("SELECT * FROM courses WHERE id=? AND faculty_id=?");
    $vcStmt->execute([$cid,$uid]); $viewCourse=$vcStmt->fetch();
    if ($viewCourse) {
        $enrolled=$db->prepare("SELECT u.id,u.name,u.email FROM enrollments e JOIN users u ON u.id=e.student_id WHERE e.course_id=? ORDER BY u.name");
        $enrolled->execute([$cid]); $enrolled=$enrolled->fetchAll();
        $enrolledIds=array_column($enrolled,'id');
        $allStudents=$db->query("SELECT id,name,email FROM users WHERE role='student' AND is_active=1 ORDER BY name")->fetchAll();
    }
}

$pageTitle='My Courses'; $activeNav='courses';
include '../includes/header.php';
?>

<?php if ($viewCourse): ?>
<!-- Single Course View -->
<div class="ec-section-header mb-4">
  <div>
    <a href="courses.php" style="color:var(--muted);font-size:.85rem"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="ec-section-title" style="font-size:1.3rem;margin-top:4px"><?= sanitize($viewCourse['name']) ?></div>
    <div class="ec-section-sub"><?= sanitize($viewCourse['code']) ?> · <?= sanitize($viewCourse['department']) ?> · <?= sanitize($viewCourse['semester']) ?></div>
  </div>
</div>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="ec-card">
      <div class="ec-section-header"><div class="ec-section-title">Enrolled Students (<?= count($enrolled) ?>)</div></div>
      <div class="ec-table-wrap">
        <table class="ec-table">
          <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Action</th></tr></thead>
          <tbody>
          <?php if(empty($enrolled)): ?>
            <tr><td colspan="4" style="text-align:center;padding:30px;color:var(--muted)">No students enrolled yet.</td></tr>
          <?php else: ?>
            <?php foreach($enrolled as $i=>$s): ?>
            <tr>
              <td style="color:var(--muted)"><?=$i+1?></td>
              <td style="font-weight:600"><?=sanitize($s['name'])?></td>
              <td style="color:var(--text2);font-size:.85rem"><?=sanitize($s['email'])?></td>
              <td>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="course_id" value="<?=$viewCourse['id']?>">
                  <input type="hidden" name="student_id" value="<?=$s['id']?>">
                  <button type="submit" class="ec-btn ec-btn-danger ec-btn-sm" data-confirm="Remove this student?"><i class="fa-solid fa-user-minus"></i></button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="ec-card">
      <div class="ec-section-title mb-3">Enrol a Student</div>
      <form method="POST" class="ec-validate">
        <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
        <input type="hidden" name="action" value="enrol">
        <input type="hidden" name="course_id" value="<?=$viewCourse['id']?>">
        <label class="ec-form-label">Select Student</label>
        <select name="student_id" class="ec-select mb-3" required>
          <option value="">— Choose —</option>
          <?php foreach($allStudents as $s): if(in_array($s['id'],$enrolledIds)) continue; ?>
            <option value="<?=$s['id']?>"><?=sanitize($s['name'])?> (<?=sanitize($s['email'])?>)</option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-user-plus"></i> Enrol</button>
      </form>
    </div>
  </div>
</div>

<?php else: ?>
<!-- Course List -->
<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">My Courses</div>
  <button class="ec-btn ec-btn-primary" data-bs-toggle="modal" data-bs-target="#newCourseModal">
    <i class="fa-solid fa-plus"></i> New Course
  </button>
</div>
<?php if(empty($list)): ?>
<div class="ec-card text-center" style="padding:60px">
  <i class="fa-solid fa-book-open" style="font-size:3rem;color:var(--muted);margin-bottom:16px;display:block"></i>
  <p style="color:var(--muted)">No courses yet. Create your first course!</p>
</div>
<?php else: ?>
<div class="row g-3">
<?php foreach($list as $c): ?>
  <div class="col-md-6 col-xl-4">
    <div class="ec-card h-100" style="display:flex;flex-direction:column;gap:10px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div style="font-weight:700;font-size:.95rem"><?=sanitize($c['name'])?></div>
        <span class="status-pill open"><?=sanitize($c['code'])?></span>
      </div>
      <div style="color:var(--muted);font-size:.8rem">🏛 <?=sanitize($c['department'])?> · <?=sanitize($c['semester'])?></div>
      <?php if($c['description']): ?><div style="color:var(--text2);font-size:.82rem"><?=sanitize(substr($c['description'],0,90))?></div><?php endif; ?>
      <div style="margin-top:auto;display:flex;justify-content:space-between;align-items:center">
        <span style="color:var(--text2);font-size:.8rem"><i class="fa-solid fa-users"></i> <?=$c['enrolled']?> students</span>
        <a href="courses.php?view=<?=$c['id']?>" class="ec-btn ec-btn-ghost ec-btn-sm">Manage</a>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- New Course Modal -->
<div class="modal fade ec-modal" id="newCourseModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Create New Course</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form action="courses.php" method="POST" class="ec-validate">
      <div class="modal-body" style="display:flex;flex-direction:column;gap:14px">
        <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
        <input type="hidden" name="action" value="create_course">
        <div><label class="ec-form-label">Course Name *</label><input type="text" name="name" class="ec-input" placeholder="e.g. Data Structures" required></div>
        <div><label class="ec-form-label">Course Code *</label><input type="text" name="code" class="ec-input" placeholder="e.g. CS301" required></div>
        <div class="row g-3">
          <div class="col"><label class="ec-form-label">Department</label><input type="text" name="department" class="ec-input" placeholder="Computer Science"></div>
          <div class="col"><label class="ec-form-label">Semester</label><input type="text" name="semester" class="ec-input" placeholder="Semester 3"></div>
        </div>
        <div><label class="ec-form-label">Description</label><textarea name="description" class="ec-textarea" placeholder="Course overview..." style="min-height:80px"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-plus"></i> Create</button>
      </div>
    </form>
  </div></div>
</div>

<?php include '../includes/footer.php'; ?>
