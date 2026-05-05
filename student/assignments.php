<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_STUDENT);

$db  = getDB();
$uid = $_SESSION['user_id'];

// Handle file submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assignment_id'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { setFlash('danger','Invalid request.'); redirect(BASE_URL.'/student/assignments.php'); }
    $aid = (int)$_POST['assignment_id'];
    if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        setFlash('danger','Please select a file to upload.');
    } else {
        $result = handleFileUpload($_FILES['file'], 'submissions');
        if (!$result['success']) { setFlash('danger', $result['error']); }
        else {
            $stmt = $db->prepare("INSERT INTO submissions (student_id,assignment_id,file_path,original_filename) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path),original_filename=VALUES(original_filename),submitted_at=NOW()");
            $stmt->execute([$uid,$aid,$result['filename'],$result['original']]);
            // Notify faculty
            $frow = $db->prepare("SELECT c.faculty_id,a.title FROM assignments a JOIN courses c ON c.id=a.course_id WHERE a.id=?");
            $frow->execute([$aid]); $fdata = $frow->fetch();
            if ($fdata && $fdata['faculty_id']) {
                createNotification($db,$fdata['faculty_id'], $_SESSION['name'].' submitted: '.$fdata['title'], BASE_URL.'/faculty/grades.php');
            }
            setFlash('success','Assignment submitted successfully!');
        }
    }
    redirect(BASE_URL.'/student/assignments.php');
}

// Fetch assignments
$assignments = $db->prepare("
    SELECT a.id,a.title,a.description,a.deadline,a.max_marks,c.name AS course,c.code,
           s.id AS sub_id, s.original_filename, s.submitted_at,
           g.marks, g.feedback
    FROM assignments a
    JOIN enrollments e ON e.course_id=a.course_id AND e.student_id=?
    JOIN courses c ON c.id=a.course_id
    LEFT JOIN submissions s ON s.assignment_id=a.id AND s.student_id=?
    LEFT JOIN grades g ON g.submission_id=s.id
    ORDER BY a.deadline ASC
");
$assignments->execute([$uid,$uid]); $list = $assignments->fetchAll();

$pageTitle='Assignments'; $activeNav='assignments';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div>
    <div class="ec-section-title" style="font-size:1.3rem">My Assignments</div>
    <div class="ec-section-sub"><?= count($list) ?> assignment(s) across your courses</div>
  </div>
</div>

<?php if (empty($list)): ?>
<div class="ec-card text-center" style="padding:60px">
  <i class="fa-solid fa-file-circle-check" style="font-size:3rem;color:var(--muted);margin-bottom:16px;display:block"></i>
  <p style="color:var(--muted)">No assignments yet. Check back later.</p>
</div>
<?php else: ?>
<div class="row g-3">
<?php foreach ($list as $a):
  $isSubmitted = !empty($a['sub_id']);
  $isGraded    = !is_null($a['marks']);
  $isOverdue   = strtotime($a['deadline']) < time() && !$isSubmitted;
  $pct = $isGraded ? round($a['marks']/$a['max_marks']*100,1) : null;
?>
  <div class="col-md-6 col-xl-4">
    <div class="ec-card h-100" style="display:flex;flex-direction:column;gap:12px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div style="font-weight:700;font-size:.95rem;flex:1;margin-right:10px"><?= sanitize($a['title']) ?></div>
        <?php if($isGraded): echo gradeBadge($pct); elseif($isSubmitted): echo '<span class="status-pill submitted">Submitted</span>'; elseif($isOverdue): echo '<span class="status-pill overdue">Overdue</span>'; else: echo deadlineBadge($a['deadline']); endif; ?>
      </div>
      <div style="color:var(--muted);font-size:.8rem">📚 <?= sanitize($a['course']) ?> (<?= sanitize($a['code']) ?>)</div>
      <?php if ($a['description']): ?>
        <div style="color:var(--text2);font-size:.83rem"><?= nl2br(sanitize(substr($a['description'],0,120))) ?><?= strlen($a['description'])>120?'…':'' ?></div>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;font-size:.8rem;color:var(--text2)">
        <span>⏰ Due: <?= formatDateTime($a['deadline']) ?></span>
        <span>Max: <?= $a['max_marks'] ?> marks</span>
      </div>

      <?php if ($isGraded): ?>
        <div style="background:var(--bg3);border-radius:8px;padding:12px;border:1px solid var(--border)">
          <div style="display:flex;justify-content:space-between;margin-bottom:8px">
            <span style="font-size:.8rem;color:var(--text2)">Score</span>
            <span style="font-weight:700;color:var(--indigo-l)"><?= $a['marks'] ?>/<?= $a['max_marks'] ?> (<?= $pct ?>%)</span>
          </div>
          <div style="height:6px;background:var(--border);border-radius:3px;overflow:hidden">
            <div class="ec-progress-bar" data-value="<?= $pct ?>" style="height:100%;background:linear-gradient(90deg,var(--indigo),var(--violet));width:0;border-radius:3px;transition:width .8s ease"></div>
          </div>
          <?php if ($a['feedback']): ?>
            <div style="margin-top:10px;font-size:.8rem;color:var(--text2)"><strong>Feedback:</strong> <?= sanitize($a['feedback']) ?></div>
          <?php endif; ?>
        </div>
      <?php elseif (!$isSubmitted && !$isOverdue): ?>
        <button class="ec-btn ec-btn-primary ec-btn-sm" data-bs-toggle="modal" data-bs-target="#submitModal<?= $a['id'] ?>">
          <i class="fa-solid fa-upload"></i> Submit
        </button>
      <?php elseif ($isSubmitted && !$isGraded): ?>
        <div style="font-size:.8rem;color:var(--muted)">📎 <?= sanitize($a['original_filename']) ?> · <?= timeAgo($a['submitted_at']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Submit Modal -->
  <?php if (!$isSubmitted && !$isOverdue): ?>
  <div class="modal fade ec-modal" id="submitModal<?= $a['id'] ?>" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Submit: <?= sanitize($a['title']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="assignments.php" method="POST" enctype="multipart/form-data" class="ec-validate">
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
          <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
          <div class="ec-dropzone" data-input="file<?= $a['id'] ?>">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <div class="ec-dropzone-label">Click or drag file here</div>
            <div style="font-size:.75rem;margin-top:6px;color:var(--muted)">PDF, DOC, DOCX, PPT, PPTX · Max 10MB</div>
            <input type="file" id="file<?= $a['id'] ?>" name="file" required style="display:none" accept=".pdf,.doc,.docx,.ppt,.pptx">
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-upload"></i> Submit</button>
        </div>
      </form>
    </div></div>
  </div>
  <?php endif; ?>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
