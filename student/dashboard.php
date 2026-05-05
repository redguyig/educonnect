<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_STUDENT);

$db  = getDB();
$uid = $_SESSION['user_id'];

// Stats
$enrolled = $db->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id=?");
$enrolled->execute([$uid]); $enrolledCount = $enrolled->fetchColumn();

$pending = $db->prepare("
    SELECT COUNT(*) FROM assignments a
    JOIN enrollments e ON e.course_id=a.course_id AND e.student_id=?
    WHERE a.deadline > NOW()
    AND NOT EXISTS(SELECT 1 FROM submissions s WHERE s.assignment_id=a.id AND s.student_id=?)
");
$pending->execute([$uid,$uid]); $pendingCount = $pending->fetchColumn();

$avgGrade = $db->prepare("
    SELECT ROUND(AVG(g.marks/a.max_marks*100),1)
    FROM grades g
    JOIN submissions s ON s.id=g.submission_id AND s.student_id=?
    JOIN assignments a ON a.id=s.assignment_id
");
$avgGrade->execute([$uid]); $avg = $avgGrade->fetchColumn() ?? 0;

$unread = getUnreadCount($db, $uid);

// Upcoming deadlines
$upcoming = $db->prepare("
    SELECT a.id,a.title,a.deadline,a.max_marks,c.name AS course,c.code,
    (SELECT 1 FROM submissions s WHERE s.assignment_id=a.id AND s.student_id=?) AS submitted
    FROM assignments a JOIN enrollments e ON e.course_id=a.course_id AND e.student_id=?
    JOIN courses c ON c.id=a.course_id
    WHERE a.deadline > NOW() ORDER BY a.deadline ASC LIMIT 5
");
$upcoming->execute([$uid,$uid]); $upcomingList = $upcoming->fetchAll();

// Grade chart data
$gradeData = $db->prepare("
    SELECT a.title, ROUND(g.marks/a.max_marks*100,1) AS pct
    FROM grades g JOIN submissions s ON s.id=g.submission_id AND s.student_id=?
    JOIN assignments a ON a.id=s.assignment_id ORDER BY g.graded_at DESC LIMIT 6
");
$gradeData->execute([$uid]); $gradeRows = $gradeData->fetchAll();
$chartLabels = array_column($gradeRows,'title');
$chartData   = array_column($gradeRows,'pct');

// Recent notifications
$notifs = $db->prepare("SELECT message,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$notifs->execute([$uid]); $notifList = $notifs->fetchAll();

$pageTitle = 'Dashboard'; $activeNav = 'dashboard';
include '../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon indigo"><i class="fa-solid fa-book-open"></i></div>
      <div><div class="ec-stat-val"><?= $enrolledCount ?></div><div class="ec-stat-label">Enrolled Courses</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon amber"><i class="fa-solid fa-file-lines"></i></div>
      <div><div class="ec-stat-val"><?= $pendingCount ?></div><div class="ec-stat-label">Pending Assignments</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon green"><i class="fa-solid fa-chart-bar"></i></div>
      <div><div class="ec-stat-val"><?= $avg ?>%</div><div class="ec-stat-label">Average Grade</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon <?= $unread>0?'red':'cyan' ?>"><i class="fa-solid fa-bell"></i></div>
      <div><div class="ec-stat-val"><?= $unread ?></div><div class="ec-stat-label">Unread Notifications</div></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Upcoming Deadlines -->
  <div class="col-lg-6">
    <div class="ec-card h-100">
      <div class="ec-section-header">
        <div><div class="ec-section-title">📅 Upcoming Deadlines</div></div>
        <a href="assignments.php" class="ec-btn ec-btn-ghost ec-btn-sm">View All</a>
      </div>
      <?php if (empty($upcomingList)): ?>
        <p style="color:var(--muted);font-size:.9rem;text-align:center;padding:30px 0">🎉 No pending assignments!</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:10px">
          <?php foreach ($upcomingList as $row): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 14px;background:var(--bg3);border-radius:10px;border:1px solid var(--border)">
            <div>
              <div style="font-weight:600;font-size:.9rem"><?= sanitize($row['title']) ?></div>
              <div style="color:var(--muted);font-size:.78rem;margin-top:2px"><?= sanitize($row['course']) ?> · Due <?= formatDate($row['deadline'],'d M') ?></div>
            </div>
            <?php echo $row['submitted'] ? '<span class="status-pill submitted">Submitted</span>' : deadlineBadge($row['deadline']); ?>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Grade Trend Chart -->
  <div class="col-lg-6">
    <div class="ec-card h-100">
      <div class="ec-section-header">
        <div><div class="ec-section-title">📈 Grade Trend</div></div>
        <a href="grades.php" class="ec-btn ec-btn-ghost ec-btn-sm">View All</a>
      </div>
      <?php if (empty($gradeRows)): ?>
        <p style="color:var(--muted);font-size:.9rem;text-align:center;padding:30px 0">No grades yet.</p>
      <?php else: ?>
      <div class="ec-chart-wrap"><canvas id="gradeChart"></canvas></div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notifications -->
  <div class="col-12">
    <div class="ec-card">
      <div class="ec-section-header">
        <div><div class="ec-section-title">🔔 Recent Notifications</div></div>
        <a href="notifications.php" class="ec-btn ec-btn-ghost ec-btn-sm">View All</a>
      </div>
      <?php if (empty($notifList)): ?>
        <p style="color:var(--muted);font-size:.9rem">No notifications.</p>
      <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:8px">
          <?php foreach ($notifList as $n): ?>
          <div style="display:flex;gap:12px;align-items:flex-start;padding:10px 14px;background:var(--bg3);border-radius:10px;border:1px solid var(--border)">
            <i class="fa-solid fa-bell" style="color:var(--indigo-l);margin-top:2px;flex-shrink:0"></i>
            <div>
              <div style="font-size:.875rem"><?= sanitize($n['message']) ?></div>
              <div style="color:var(--muted);font-size:.75rem;margin-top:2px"><?= timeAgo($n['created_at']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if (!empty($gradeRows)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  new Chart(document.getElementById('gradeChart'), {
    type: 'line',
    data: {
      labels: <?= json_encode(array_reverse($chartLabels)) ?>,
      datasets: [{
        label: 'Grade %',
        data: <?= json_encode(array_reverse($chartData)) ?>,
        borderColor: '#6366f1',
        backgroundColor: 'rgba(99,102,241,.15)',
        borderWidth: 2, pointRadius: 5,
        pointBackgroundColor: '#818cf8', tension: 0.4, fill: true
      }]
    },
    options: { responsive: true, maintainAspectRatio: false,
      scales: { y: { min: 0, max: 100, grid: { color: '#30363d' } }, x: { grid: { color: '#30363d' }, ticks: { maxRotation: 30 } } },
      plugins: { legend: { display: false } }
    }
  });
});
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
