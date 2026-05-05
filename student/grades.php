<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_STUDENT);

$db  = getDB();
$uid = $_SESSION['user_id'];

$grades = $db->prepare("
    SELECT a.title, a.max_marks, g.marks, g.feedback, g.graded_at,
           c.name AS course, c.code,
           ROUND(g.marks/a.max_marks*100,1) AS pct
    FROM grades g
    JOIN submissions s ON s.id=g.submission_id AND s.student_id=?
    JOIN assignments a ON a.id=s.assignment_id
    JOIN courses c ON c.id=a.course_id
    ORDER BY g.graded_at DESC
");
$grades->execute([$uid]); $list = $grades->fetchAll();

$chartLabels = array_column($list,'title');
$chartData   = array_column($list,'pct');
$avg = count($list) ? round(array_sum($chartData)/count($chartData),1) : 0;

$pageTitle='My Grades'; $activeNav='grades';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div>
    <div class="ec-section-title" style="font-size:1.3rem">My Grades</div>
    <div class="ec-section-sub">Average: <strong style="color:var(--indigo-l)"><?= $avg ?>%</strong> across <?= count($list) ?> graded assignment(s)</div>
  </div>
</div>

<?php if (!empty($list)): ?>
<div class="ec-card mb-4">
  <div class="ec-section-title mb-3">📊 Performance Overview</div>
  <div class="ec-chart-wrap"><canvas id="barChart"></canvas></div>
</div>
<?php endif; ?>

<div class="ec-card">
  <div class="ec-table-wrap">
    <table class="ec-table">
      <thead><tr>
        <th>Assignment</th><th>Course</th><th>Marks</th><th>Grade</th><th>Feedback</th><th>Date</th>
      </tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="text-center" style="padding:40px;color:var(--muted)">No grades recorded yet.</td></tr>
      <?php else: ?>
        <?php foreach ($list as $g): ?>
        <tr>
          <td style="font-weight:600"><?= sanitize($g['title']) ?></td>
          <td><span style="color:var(--text2)"><?= sanitize($g['course']) ?></span></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <span style="font-weight:700;color:var(--indigo-l)"><?= $g['marks'] ?>/<?= $g['max_marks'] ?></span>
              <div style="flex:1;height:5px;background:var(--border);border-radius:3px;min-width:60px">
                <div style="height:100%;width:<?= $g['pct'] ?>%;background:linear-gradient(90deg,var(--indigo),var(--violet));border-radius:3px"></div>
              </div>
              <span style="font-size:.78rem;color:var(--muted)"><?= $g['pct'] ?>%</span>
            </div>
          </td>
          <td><?= gradeBadge($g['pct']) ?></td>
          <td style="max-width:200px;font-size:.82rem;color:var(--text2)"><?= $g['feedback'] ? sanitize(substr($g['feedback'],0,80)).'…' : '<span style="color:var(--muted)">—</span>' ?></td>
          <td style="color:var(--muted);font-size:.8rem"><?= formatDate($g['graded_at']) ?></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!empty($list)): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [{
        label: 'Grade %',
        data: <?= json_encode($chartData) ?>,
        backgroundColor: 'rgba(99,102,241,.7)',
        borderColor: '#6366f1',
        borderWidth: 1, borderRadius: 6
      }]
    },
    options: { responsive: true, maintainAspectRatio: false,
      scales: { y: { min:0, max:100, grid:{ color:'#30363d' } }, x:{ grid:{ color:'#30363d' } } },
      plugins: { legend:{ display:false } }
    }
  });
});
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
