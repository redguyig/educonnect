<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_STUDENT);

$db  = getDB();
$uid = $_SESSION['user_id'];

// Submit new query
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) { setFlash('danger','Invalid request.'); redirect(BASE_URL.'/student/queries.php'); }
    $subject   = trim($_POST['subject'] ?? '');
    $body      = trim($_POST['body']    ?? '');
    $courseId  = (int)($_POST['course_id'] ?? 0);
    $facultyId = (int)($_POST['faculty_id'] ?? 0) ?: null;
    if (!$subject || !$body) { setFlash('danger','Subject and message are required.'); }
    else {
        $threadId = bin2hex(random_bytes(16));
        $stmt = $db->prepare("INSERT INTO queries (thread_id,student_id,faculty_id,course_id,subject,body) VALUES(?,?,?,?,?,?)");
        $stmt->execute([$threadId,$uid,$facultyId,$courseId?:null,$subject,$body]);
        if ($facultyId) createNotification($db,$facultyId,$_SESSION['name'].' raised a query: '.$subject,BASE_URL.'/faculty/courses.php');
        setFlash('success','Query submitted successfully!');
    }
    redirect(BASE_URL.'/student/queries.php');
}

// Fetch my queries
$queries = $db->prepare("
    SELECT q.*,c.name AS course,u.name AS faculty_name
    FROM queries q
    LEFT JOIN courses c ON c.id=q.course_id
    LEFT JOIN users u ON u.id=q.faculty_id
    WHERE q.student_id=? ORDER BY q.created_at DESC
");
$queries->execute([$uid]); $list = $queries->fetchAll();

// Courses for dropdown
$courses = $db->prepare("SELECT c.id,c.name,c.code,c.faculty_id FROM courses c JOIN enrollments e ON e.course_id=c.id AND e.student_id=?");
$courses->execute([$uid]); $courseList = $courses->fetchAll();

$pageTitle='My Queries'; $activeNav='queries';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div>
    <div class="ec-section-title" style="font-size:1.3rem">Ask a Query</div>
    <div class="ec-section-sub">Raise questions to your faculty and track replies</div>
  </div>
  <button class="ec-btn ec-btn-primary" data-bs-toggle="modal" data-bs-target="#newQueryModal">
    <i class="fa-solid fa-plus"></i> New Query
  </button>
</div>

<?php if (empty($list)): ?>
<div class="ec-card text-center" style="padding:60px">
  <i class="fa-solid fa-comments" style="font-size:3rem;color:var(--muted);margin-bottom:16px;display:block"></i>
  <p style="color:var(--muted)">No queries yet. Ask your first question!</p>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:14px">
  <?php foreach ($list as $q): ?>
  <div class="ec-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:10px">
      <div>
        <div style="font-weight:700;font-size:.95rem"><?= sanitize($q['subject']) ?></div>
        <div style="color:var(--muted);font-size:.78rem;margin-top:3px">
          <?= $q['course'] ? '📚 '.sanitize($q['course']).' · ' : '' ?>
          <?= $q['faculty_name'] ? '👤 '.sanitize($q['faculty_name']).' · ' : '' ?>
          <?= timeAgo($q['created_at']) ?>
        </div>
      </div>
      <span class="status-pill <?= $q['status'] ?>"><?= ucfirst($q['status']) ?></span>
    </div>
    <div style="background:var(--bg3);border-radius:8px;padding:12px;font-size:.875rem;color:var(--text2);margin-bottom:10px">
      <?= nl2br(sanitize($q['body'])) ?>
    </div>
    <?php if ($q['reply']): ?>
    <div style="background:rgba(99,102,241,.08);border:1px solid rgba(99,102,241,.2);border-radius:8px;padding:12px">
      <div style="font-size:.75rem;font-weight:600;color:var(--indigo-l);margin-bottom:6px">
        <i class="fa-solid fa-reply"></i> Faculty Reply · <?= formatDate($q['replied_at']) ?>
      </div>
      <div style="font-size:.875rem;color:var(--text)"><?= nl2br(sanitize($q['reply'])) ?></div>
    </div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- New Query Modal -->
<div class="modal fade ec-modal" id="newQueryModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header">
      <h5 class="modal-title">New Query</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
    </div>
    <form action="queries.php" method="POST" class="ec-validate">
      <div class="modal-body" style="display:flex;flex-direction:column;gap:16px">
        <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
        <div>
          <label class="ec-form-label">Course</label>
          <select name="course_id" id="courseSelect" class="ec-select">
            <option value="">— Select Course —</option>
            <?php foreach ($courseList as $c): ?>
              <option value="<?= $c['id'] ?>" data-faculty="<?= $c['faculty_id'] ?>"><?= sanitize($c['name']) ?> (<?= sanitize($c['code']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <input type="hidden" name="faculty_id" id="facultyIdInput" value="">
        <div>
          <label class="ec-form-label">Subject <span style="color:var(--danger)">*</span></label>
          <input type="text" name="subject" class="ec-input" placeholder="Brief subject of your query" required>
        </div>
        <div>
          <label class="ec-form-label">Message <span style="color:var(--danger)">*</span></label>
          <textarea name="body" class="ec-textarea" placeholder="Describe your question in detail..." required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-paper-plane"></i> Submit Query</button>
      </div>
    </form>
  </div></div>
</div>
<script>
document.getElementById('courseSelect').addEventListener('change',function(){
  const opt=this.options[this.selectedIndex];
  document.getElementById('facultyIdInput').value=opt.dataset.faculty||'';
});
</script>

<?php include '../includes/footer.php'; ?>
