<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_FACULTY);
$db=getDB(); $uid=$_SESSION['user_id'];

// Save grade
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['action'])&&$_POST['action']==='grade'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/faculty/grades.php');}
    $sid=(int)$_POST['submission_id']; $marks=(float)$_POST['marks']; $feedback=trim($_POST['feedback']??'');
    $stmt=$db->prepare("INSERT INTO grades(submission_id,marks,feedback,graded_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE marks=VALUES(marks),feedback=VALUES(feedback),graded_at=NOW()");
    $stmt->execute([$sid,$marks,$feedback,$uid]);
    // Notify student
    $srow=$db->prepare("SELECT s.student_id,a.title FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.id=?");
    $srow->execute([$sid]); $sdata=$srow->fetch();
    if($sdata) createNotification($db,$sdata['student_id'],'Your assignment "'.$sdata['title'].'" has been graded!',BASE_URL.'/student/grades.php');
    setFlash('success','Grade saved!');
    redirect(BASE_URL.'/faculty/grades.php'.($filterAssign=isset($_GET['assignment'])?'?assignment='.$_GET['assignment']:''));
}

$filterAssign=isset($_GET['assignment'])?(int)$_GET['assignment']:0;
$sql="SELECT s.id AS sub_id,s.file_path,s.original_filename,s.submitted_at,
             u.name AS student,a.id AS aid,a.title,a.max_marks,c.code,
             g.marks,g.feedback
      FROM submissions s
      JOIN users u ON u.id=s.student_id
      JOIN assignments a ON a.id=s.assignment_id
      JOIN courses c ON c.id=a.course_id AND c.faculty_id=?
      LEFT JOIN grades g ON g.submission_id=s.id
      WHERE 1=1";
$params=[$uid];
if($filterAssign){$sql.=" AND a.id=?";$params[]=$filterAssign;}
$sql.=" ORDER BY g.marks IS NOT NULL ASC, s.submitted_at DESC";
$stmt=$db->prepare($sql);$stmt->execute($params);$list=$stmt->fetchAll();

$assignments=$db->prepare("SELECT a.id,a.title,c.code FROM assignments a JOIN courses c ON c.id=a.course_id WHERE c.faculty_id=? ORDER BY a.created_at DESC");
$assignments->execute([$uid]); $assignList=$assignments->fetchAll();

$pageTitle='Grade Submissions';$activeNav='grades';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">Grade Submissions</div>
  <select class="ec-select" style="width:auto;min-width:220px" onchange="location='grades.php?assignment='+this.value">
    <option value="0">All Assignments</option>
    <?php foreach($assignList as $a): ?>
      <option value="<?=$a['id']?>" <?=$filterAssign==$a['id']?'selected':''?>><?=sanitize($a['title'])?> (<?=sanitize($a['code'])?>)</option>
    <?php endforeach; ?>
  </select>
</div>

<div class="ec-card">
  <div class="ec-table-wrap">
    <table class="ec-table">
      <thead><tr><th>Student</th><th>Assignment</th><th>File</th><th>Submitted</th><th>Grade</th><th>Action</th></tr></thead>
      <tbody>
      <?php if(empty($list)): ?>
        <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted)">No submissions found.</td></tr>
      <?php else: foreach($list as $s): $graded=!is_null($s['marks']); ?>
        <tr>
          <td style="font-weight:600"><?=sanitize($s['student'])?></td>
          <td style="color:var(--text2);font-size:.85rem"><?=sanitize($s['title'])?></td>
          <td>
            <?php if($s['file_path']): ?>
              <a href="<?=BASE_URL?>/assets/uploads/submissions/<?=urlencode($s['file_path'])?>" target="_blank" class="ec-btn ec-btn-ghost ec-btn-sm"><i class="fa-solid fa-download"></i></a>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted);font-size:.8rem"><?=timeAgo($s['submitted_at'])?></td>
          <td>
            <?php if($graded): $pct=round($s['marks']/$s['max_marks']*100,1); ?>
              <span style="font-weight:700;color:var(--indigo-l)"><?=$s['marks']?>/<?=$s['max_marks']?></span>
              <?=gradeBadge($pct)?>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.8rem">Not graded</span>
            <?php endif; ?>
          </td>
          <td>
            <button class="ec-btn ec-btn-primary ec-btn-sm" data-bs-toggle="modal" data-bs-target="#gradeModal<?=$s['sub_id']?>">
              <i class="fa-solid fa-<?=$graded?'edit':'star'?>"></i> <?=$graded?'Edit':'Grade'?>
            </button>
          </td>
        </tr>

        <!-- Grade Modal -->
        <div class="modal fade ec-modal" id="gradeModal<?=$s['sub_id']?>" tabindex="-1">
          <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Grade: <?=sanitize($s['title'])?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form action="grades.php<?=$filterAssign?'?assignment='.$filterAssign:''?>" method="POST" class="ec-validate">
              <div class="modal-body" style="display:flex;flex-direction:column;gap:14px">
                <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
                <input type="hidden" name="action" value="grade">
                <input type="hidden" name="submission_id" value="<?=$s['sub_id']?>">
                <div style="background:var(--bg3);padding:10px 14px;border-radius:8px;font-size:.85rem;color:var(--text2)">
                  Student: <strong style="color:var(--text)"><?=sanitize($s['student'])?></strong>
                </div>
                <div><label class="ec-form-label">Marks (out of <?=$s['max_marks']?>) *</label>
                  <input type="number" name="marks" class="ec-input" value="<?=$s['marks']??''?>" min="0" max="<?=$s['max_marks']?>" step="0.5" required></div>
                <div><label class="ec-form-label">Feedback</label>
                  <textarea name="feedback" class="ec-textarea"><?=sanitize($s['feedback']??'')?></textarea></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-save"></i> Save Grade</button>
              </div>
            </form>
          </div></div>
        </div>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
