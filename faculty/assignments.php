<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_FACULTY);
$db=$db??getDB(); $db=getDB(); $uid=$_SESSION['user_id'];

// Create assignment
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['action'])&&$_POST['action']==='create'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid request.');redirect(BASE_URL.'/faculty/assignments.php');}
    $filePath=null;
    if(isset($_FILES['file'])&&$_FILES['file']['error']!==UPLOAD_ERR_NO_FILE){
        $r=handleFileUpload($_FILES['file'],'assignments');
        if(!$r['success']){setFlash('danger',$r['error']);redirect(BASE_URL.'/faculty/assignments.php');}
        $filePath=$r['filename'];
    }
    $stmt=$db->prepare("INSERT INTO assignments(title,description,deadline,max_marks,file_path,course_id,created_by) VALUES(?,?,?,?,?,?,?)");
    $stmt->execute([trim($_POST['title']),trim($_POST['description']??''),$_POST['deadline'],(int)$_POST['max_marks'],$filePath,(int)$_POST['course_id'],$uid]);
    $aid=$db->lastInsertId();
    // Notify enrolled students
    $sids=$db->prepare("SELECT student_id FROM enrollments WHERE course_id=?");
    $sids->execute([(int)$_POST['course_id']]);
    foreach($sids->fetchAll(PDO::FETCH_COLUMN) as $sid)
        createNotification($db,$sid,'New assignment: '.trim($_POST['title']),BASE_URL.'/student/assignments.php');
    setFlash('success','Assignment created and students notified!');
    redirect(BASE_URL.'/faculty/assignments.php');
}

$courses=$db->prepare("SELECT id,name,code FROM courses WHERE faculty_id=? AND is_active=1 ORDER BY name");
$courses->execute([$uid]); $courseList=$courses->fetchAll();

$filterCourse=isset($_GET['course'])?(int)$_GET['course']:0;
$sql="SELECT a.*,c.name AS course,c.code,(SELECT COUNT(*) FROM submissions WHERE assignment_id=a.id) AS sub_count FROM assignments a JOIN courses c ON c.id=a.course_id WHERE c.faculty_id=?";
$params=[$uid];
if($filterCourse){$sql.=" AND c.id=?";$params[]=$filterCourse;}
$sql.=" ORDER BY a.deadline ASC";
$stmt=$db->prepare($sql);$stmt->execute($params);$list=$stmt->fetchAll();

$pageTitle='Assignments';$activeNav='assignments';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">Assignments</div>
  <button class="ec-btn ec-btn-primary" data-bs-toggle="modal" data-bs-target="#newAssignModal"><i class="fa-solid fa-plus"></i> New Assignment</button>
</div>

<!-- Filter -->
<div class="ec-card mb-4" style="padding:14px 18px">
  <form method="GET" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <label class="ec-form-label mb-0">Filter by course:</label>
    <select name="course" class="ec-select" style="width:auto;min-width:200px" onchange="this.form.submit()">
      <option value="0">All Courses</option>
      <?php foreach($courseList as $c): ?>
        <option value="<?=$c['id']?>" <?=$filterCourse==$c['id']?'selected':''?>><?=sanitize($c['name'])?> (<?=sanitize($c['code'])?>)</option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="ec-card">
  <div class="ec-table-wrap">
    <table class="ec-table">
      <thead><tr><th>Title</th><th>Course</th><th>Deadline</th><th>Max Marks</th><th>Submissions</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if(empty($list)): ?>
        <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No assignments yet.</td></tr>
      <?php else: foreach($list as $a): $past=strtotime($a['deadline'])<time(); ?>
        <tr>
          <td style="font-weight:600;max-width:200px"><?=sanitize($a['title'])?></td>
          <td><span class="status-pill open"><?=sanitize($a['code'])?></span></td>
          <td style="font-size:.85rem"><?=formatDate($a['deadline'],'d M Y')?><br><span style="color:var(--muted);font-size:.75rem"><?=(new DateTime($a['deadline']))->format('h:i A')?></span></td>
          <td><?=$a['max_marks']?></td>
          <td><span style="font-weight:700;color:var(--indigo-l)"><?=$a['sub_count']?></span></td>
          <td><?=$past?'<span class="status-pill closed">Closed</span>':'<span class="status-pill submitted">Open</span>'?></td>
          <td><a href="grades.php?assignment=<?=$a['id']?>" class="ec-btn ec-btn-ghost ec-btn-sm"><i class="fa-solid fa-star"></i> Grade</a></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New Assignment Modal -->
<div class="modal fade ec-modal" id="newAssignModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Create Assignment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form action="assignments.php" method="POST" enctype="multipart/form-data" class="ec-validate">
      <div class="modal-body" style="display:flex;flex-direction:column;gap:14px">
        <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
        <input type="hidden" name="action" value="create">
        <div><label class="ec-form-label">Course *</label>
          <select name="course_id" class="ec-select" required>
            <option value="">— Select Course —</option>
            <?php foreach($courseList as $c): ?><option value="<?=$c['id']?>"><?=sanitize($c['name'])?> (<?=sanitize($c['code'])?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div><label class="ec-form-label">Title *</label><input type="text" name="title" class="ec-input" placeholder="Assignment title" required></div>
        <div><label class="ec-form-label">Description</label><textarea name="description" class="ec-textarea" placeholder="Detailed instructions..."></textarea></div>
        <div class="row g-3">
          <div class="col"><label class="ec-form-label">Deadline *</label><input type="datetime-local" name="deadline" class="ec-input" required></div>
          <div class="col"><label class="ec-form-label">Max Marks</label><input type="number" name="max_marks" class="ec-input" value="100" min="1"></div>
        </div>
        <div><label class="ec-form-label">Attach File (optional)</label>
          <div class="ec-dropzone" data-input="assignFile"><i class="fa-solid fa-paperclip"></i><div class="ec-dropzone-label">Click to attach rubric or brief</div><input type="file" id="assignFile" name="file" style="display:none" accept=".pdf,.doc,.docx,.ppt,.pptx"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-plus"></i> Create & Notify</button>
      </div>
    </form>
  </div></div>
</div>

<?php include '../includes/footer.php'; ?>
