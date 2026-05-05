<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_FACULTY);

$db  = getDB();
$uid = $_SESSION['user_id'];

$courseCount = $db->prepare("SELECT COUNT(*) FROM courses WHERE faculty_id=? AND is_active=1");
$courseCount->execute([$uid]); $courses = $courseCount->fetchColumn();

$pendingGrade = $db->prepare("
    SELECT COUNT(*) FROM submissions s
    JOIN assignments a ON a.id=s.assignment_id
    JOIN courses c ON c.id=a.course_id AND c.faculty_id=?
    LEFT JOIN grades g ON g.submission_id=s.id
    WHERE g.id IS NULL
");
$pendingGrade->execute([$uid]); $toGrade = $pendingGrade->fetchColumn();

$studentCount = $db->prepare("
    SELECT COUNT(DISTINCT e.student_id) FROM enrollments e
    JOIN courses c ON c.id=e.course_id AND c.faculty_id=?
");
$studentCount->execute([$uid]); $students = $studentCount->fetchColumn();

$openQueries = $db->prepare("SELECT COUNT(*) FROM queries WHERE faculty_id=? AND status='open'");
$openQueries->execute([$uid]); $queries = $openQueries->fetchColumn();

// Recent submissions
$recent = $db->prepare("
    SELECT s.submitted_at, u.name AS student, a.title, c.code
    FROM submissions s
    JOIN users u ON u.id=s.student_id
    JOIN assignments a ON a.id=s.assignment_id
    JOIN courses c ON c.id=a.course_id AND c.faculty_id=?
    ORDER BY s.submitted_at DESC LIMIT 6
");
$recent->execute([$uid]); $recentList = $recent->fetchAll();

// Submissions per course chart
$chartData = $db->prepare("
    SELECT c.name, COUNT(s.id) AS cnt
    FROM courses c LEFT JOIN assignments a ON a.course_id=c.id
    LEFT JOIN submissions s ON s.assignment_id=a.id
    WHERE c.faculty_id=? GROUP BY c.id
");
$chartData->execute([$uid]); $chartRows = $chartData->fetchAll();

$pageTitle='Dashboard'; $activeNav='dashboard';
include '../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon indigo"><i class="fa-solid fa-book-open"></i></div>
      <div><div class="ec-stat-val"><?= $courses ?></div><div class="ec-stat-label">My Courses</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon <?= $toGrade>0?'amber':'green' ?>"><i class="fa-solid fa-star"></i></div>
      <div><div class="ec-stat-val"><?= $toGrade ?></div><div class="ec-stat-label">Pending Grades</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon cyan"><i class="fa-solid fa-users"></i></div>
      <div><div class="ec-stat-val"><?= $students ?></div><div class="ec-stat-label">Total Students</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon <?= $queries>0?'red':'green' ?>"><i class="fa-solid fa-comments"></i></div>
      <div><div class="ec-stat-val"><?= $queries ?></div><div class="ec-stat-label">Open Queries</div></div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="ec-card h-100">
      <div class="ec-section-header"><div class="ec-section-title">📥 Recent Submissions</div><a href="grades.php" class="ec-btn ec-btn-ghost ec-btn-sm">Grade All</a></div>
      <?php if (empty($recentList)): ?>
        <p style="color:var(--muted);text-align:center;padding:30px 0">No submissions yet.</p>
      <?php else: ?>
      <div class="ec-table-wrap">
        <table class="ec-table">
          <thead><tr><th>Student</th><th>Assignment</th><th>Course</th><th>Submitted</th></tr></thead>
          <tbody>
          <?php foreach ($recentList as $r): ?>
          <tr>
            <td><strong><?= sanitize($r['student']) ?></strong></td>
            <td style="color:var(--text2)"><?= sanitize($r['title']) ?></td>
            <td><span class="status-pill open"><?= sanitize($r['code']) ?></span></td>
            <td style="color:var(--muted);font-size:.8rem"><?= timeAgo($r['submitted_at']) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="ec-card h-100">
      <div class="ec-section-title mb-3">📊 Submissions per Course</div>
      <div class="ec-chart-wrap"><canvas id="subChart"></canvas></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
  new Chart(document.getElementById('subChart'),{
    type:'bar',
    data:{
      labels:<?= json_encode(array_column($chartRows,'name')) ?>,
      datasets:[{label:'Submissions',data:<?= json_encode(array_column($chartRows,'cnt')) ?>,
        backgroundColor:'rgba(139,92,246,.7)',borderColor:'#8b5cf6',borderWidth:1,borderRadius:6}]
    },
    options:{responsive:true,maintainAspectRatio:false,
      scales:{y:{grid:{color:'#30363d'}},x:{grid:{color:'#30363d'}}},
      plugins:{legend:{display:false}}}
  });
});
</script>

<?php include '../includes/footer.php'; ?>
