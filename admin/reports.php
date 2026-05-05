<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_ADMIN);
$db=getDB();

// Late submissions
$late=$db->query("SELECT u.name AS student,a.title,a.deadline,s.submitted_at,c.name AS course FROM submissions s JOIN users u ON u.id=s.student_id JOIN assignments a ON a.id=s.assignment_id JOIN courses c ON c.id=a.course_id WHERE s.submitted_at > a.deadline ORDER BY s.submitted_at DESC LIMIT 20")->fetchAll();

// Active users last 7 days (by session activity - approximate via user join date)
$activeUsers=$db->query("SELECT role,COUNT(*) AS cnt FROM users WHERE created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY role")->fetchAll();

// Course stats
$courseStats=$db->query("SELECT c.name,c.code,(SELECT COUNT(*) FROM enrollments WHERE course_id=c.id) AS students,(SELECT COUNT(*) FROM assignments WHERE course_id=c.id) AS assignments,(SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE a.course_id=c.id) AS submissions FROM courses c WHERE c.is_active=1 ORDER BY students DESC")->fetchAll();

$pageTitle='Reports';$activeNav='reports';
include '../includes/header.php';
?>

<div class="ec-section-title mb-4" style="font-size:1.3rem">System Reports</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="ec-card h-100">
      <div class="ec-section-header mb-3"><div class="ec-section-title">⚠️ Late Submissions (<?=count($late)?>)</div></div>
      <?php if(empty($late)): ?>
        <p style="color:var(--success);text-align:center;padding:30px 0">✅ No late submissions!</p>
      <?php else: ?>
      <div class="ec-table-wrap">
        <table class="ec-table" style="font-size:.82rem">
          <thead><tr><th>Student</th><th>Assignment</th><th>Course</th><th>Deadline</th><th>Submitted</th></tr></thead>
          <tbody>
          <?php foreach($late as $r): $delay=round((strtotime($r['submitted_at'])-strtotime($r['deadline']))/3600,1); ?>
          <tr>
            <td style="font-weight:600"><?=sanitize($r['student'])?></td>
            <td style="color:var(--text2)"><?=sanitize(substr($r['title'],0,30))?></td>
            <td><span class="status-pill open" style="font-size:.7rem"><?=sanitize($r['course'])?></span></td>
            <td style="color:var(--danger)"><?=formatDate($r['deadline'],'d M')?></td>
            <td>
              <?=formatDate($r['submitted_at'],'d M')?>
              <span style="color:var(--danger);font-size:.75rem">+<?=$delay?>h</span>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="ec-card h-100">
      <div class="ec-section-header mb-3"><div class="ec-section-title">📋 Course Overview</div></div>
      <div class="ec-table-wrap">
        <table class="ec-table" style="font-size:.82rem">
          <thead><tr><th>Course</th><th>Students</th><th>Assignments</th><th>Submissions</th><th>Rate</th></tr></thead>
          <tbody>
          <?php foreach($courseStats as $c):
            $maxSubs=$c['students']*$c['assignments'];
            $rate=$maxSubs>0?round($c['submissions']/$maxSubs*100):0;
          ?>
          <tr>
            <td>
              <div style="font-weight:600;font-size:.83rem"><?=sanitize($c['name'])?></div>
              <div style="color:var(--muted);font-size:.72rem"><?=sanitize($c['code'])?></div>
            </td>
            <td><?=$c['students']?></td>
            <td><?=$c['assignments']?></td>
            <td><?=$c['submissions']?></td>
            <td>
              <div style="display:flex;align-items:center;gap:6px">
                <div style="flex:1;height:5px;background:var(--border);border-radius:3px;min-width:50px">
                  <div style="height:100%;width:<?=$rate?>%;background:<?=$rate>=70?'var(--success)':($rate>=40?'var(--warning)':'var(--danger)')?>; border-radius:3px"></div>
                </div>
                <span style="font-size:.75rem;color:var(--text2)"><?=$rate?>%</span>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="ec-card">
  <div class="ec-section-title mb-3">📊 New Registrations (Last 30 Days)</div>
  <?php if(empty($activeUsers)): ?>
    <p style="color:var(--muted)">No new registrations.</p>
  <?php else: ?>
  <div style="display:flex;gap:20px;flex-wrap:wrap">
    <?php foreach($activeUsers as $r): $colors=['student'=>'indigo','faculty'=>'violet','admin'=>'cyan']; ?>
    <div class="ec-card ec-stat-card" style="flex:1;min-width:160px;border:none;background:var(--bg3)">
      <div class="ec-stat-icon <?=$colors[$r['role']]??'indigo'?>">
        <i class="fa-solid fa-user-<?=$r['role']==='admin'?'shield':($r['role']==='faculty'?'tie':'graduate')?>"></i>
      </div>
      <div><div class="ec-stat-val"><?=$r['cnt']?></div><div class="ec-stat-label">New <?=ucfirst($r['role'])?>s</div></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
