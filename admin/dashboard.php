<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_ADMIN);
$db=getDB(); $uid=$_SESSION['user_id'];

$totalUsers=$db->query("SELECT COUNT(*) FROM users WHERE is_active=1")->fetchColumn();
$totalCourses=$db->query("SELECT COUNT(*) FROM courses WHERE is_active=1")->fetchColumn();
$totalSubs=$db->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
$totalGraded=$db->query("SELECT COUNT(*) FROM grades")->fetchColumn();

// Users by role
$byRole=$db->query("SELECT role,COUNT(*) AS cnt FROM users WHERE is_active=1 GROUP BY role")->fetchAll();
$roleMap=array_column($byRole,'cnt','role');

// Submissions per course chart
$subChart=$db->query("SELECT c.name,COUNT(s.id) AS cnt FROM courses c LEFT JOIN assignments a ON a.course_id=c.id LEFT JOIN submissions s ON s.assignment_id=a.id GROUP BY c.id ORDER BY cnt DESC LIMIT 8")->fetchAll();

// Recent users
$recentUsers=$db->query("SELECT name,email,role,created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle='Admin Dashboard';$activeNav='dashboard';
include '../includes/header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon indigo"><i class="fa-solid fa-users"></i></div>
      <div><div class="ec-stat-val"><?=$totalUsers?></div><div class="ec-stat-label">Active Users</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon violet"><i class="fa-solid fa-book-open"></i></div>
      <div><div class="ec-stat-val"><?=$totalCourses?></div><div class="ec-stat-label">Active Courses</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon cyan"><i class="fa-solid fa-file-arrow-up"></i></div>
      <div><div class="ec-stat-val"><?=$totalSubs?></div><div class="ec-stat-label">Submissions</div></div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="ec-card ec-stat-card">
      <div class="ec-stat-icon green"><i class="fa-solid fa-star"></i></div>
      <div><div class="ec-stat-val"><?=$totalGraded?></div><div class="ec-stat-label">Graded</div></div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-md-4">
    <div class="ec-card h-100">
      <div class="ec-section-title mb-3">👥 Users by Role</div>
      <div class="ec-chart-wrap" style="height:200px"><canvas id="roleChart"></canvas></div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="ec-card h-100">
      <div class="ec-section-title mb-3">📊 Submissions per Course</div>
      <div class="ec-chart-wrap" style="height:200px"><canvas id="subChart"></canvas></div>
    </div>
  </div>
</div>

<div class="ec-card">
  <div class="ec-section-header"><div class="ec-section-title">🆕 Recent Registrations</div><a href="users.php" class="ec-btn ec-btn-ghost ec-btn-sm">Manage All</a></div>
  <div class="ec-table-wrap">
    <table class="ec-table">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Joined</th></tr></thead>
      <tbody>
      <?php foreach($recentUsers as $u): ?>
      <tr>
        <td style="font-weight:600"><?=sanitize($u['name'])?></td>
        <td style="color:var(--text2);font-size:.85rem"><?=sanitize($u['email'])?></td>
        <td><span class="status-pill <?=$u['role']==='admin'?'closed':($u['role']==='faculty'?'graded':'open')?>"><?=ucfirst($u['role'])?></span></td>
        <td style="color:var(--muted);font-size:.8rem"><?=formatDate($u['created_at'])?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded',()=>{
  new Chart(document.getElementById('roleChart'),{
    type:'doughnut',
    data:{
      labels:['Students','Faculty','Admins'],
      datasets:[{data:[<?=$roleMap['student']??0?>,<?=$roleMap['faculty']??0?>,<?=$roleMap['admin']??0?>],
        backgroundColor:['rgba(99,102,241,.8)','rgba(139,92,246,.8)','rgba(34,211,238,.8)'],
        borderColor:['#6366f1','#8b5cf6','#22d3ee'],borderWidth:2}]
    },
    options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}
  });
  new Chart(document.getElementById('subChart'),{
    type:'bar',
    data:{
      labels:<?=json_encode(array_column($subChart,'name'))?>,
      datasets:[{label:'Submissions',data:<?=json_encode(array_column($subChart,'cnt'))?>,
        backgroundColor:'rgba(99,102,241,.7)',borderColor:'#6366f1',borderWidth:1,borderRadius:6}]
    },
    options:{responsive:true,maintainAspectRatio:false,
      scales:{y:{grid:{color:'#30363d'}},x:{grid:{color:'#30363d'}}},
      plugins:{legend:{display:false}}}
  });
});
</script>
<?php include '../includes/footer.php'; ?>
