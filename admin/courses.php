<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_ADMIN);
$db=getDB();

if($_SERVER['REQUEST_METHOD']==='POST'&&$_POST['action']==='assign'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/admin/courses.php');}
    $db->prepare("UPDATE courses SET faculty_id=? WHERE id=?")->execute([(int)$_POST['faculty_id'],(int)$_POST['course_id']]);
    setFlash('success','Faculty assigned.');redirect(BASE_URL.'/admin/courses.php');
}
if($_SERVER['REQUEST_METHOD']==='POST'&&$_POST['action']==='toggle'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/admin/courses.php');}
    $db->prepare("UPDATE courses SET is_active=NOT is_active WHERE id=?")->execute([(int)$_POST['course_id']]);
    setFlash('success','Updated.');redirect(BASE_URL.'/admin/courses.php');
}

$courses=$db->query("SELECT c.*,u.name AS faculty_name,(SELECT COUNT(*) FROM enrollments WHERE course_id=c.id) AS enrolled FROM courses c LEFT JOIN users u ON u.id=c.faculty_id ORDER BY c.created_at DESC")->fetchAll();
$faculty=$db->query("SELECT id,name FROM users WHERE role='faculty' AND is_active=1 ORDER BY name")->fetchAll();

$pageTitle='Manage Courses';$activeNav='courses';
include '../includes/header.php';
?>
<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">Manage Courses</div>
</div>
<?php
// Collect modal HTML separately so they render OUTSIDE the table
$modalsHtml = '';
if (!empty($courses)):
  foreach ($courses as $c):
    ob_start(); ?>
    <div class="modal fade ec-modal" id="assignM<?=$c['id']?>" tabindex="-1" aria-labelledby="assignMLabel<?=$c['id']?>" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="assignMLabel<?=$c['id']?>">Assign Faculty — <?=sanitize($c['name'])?></h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form action="courses.php" method="POST">
            <div class="modal-body">
              <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
              <input type="hidden" name="action" value="assign">
              <input type="hidden" name="course_id" value="<?=$c['id']?>">
              <label class="ec-form-label">Select Faculty</label>
              <select name="faculty_id" class="ec-select">
                <option value="0">— Unassign —</option>
                <?php foreach($faculty as $f): ?>
                  <option value="<?=$f['id']?>" <?=$c['faculty_id']==$f['id']?'selected':''?>><?=sanitize($f['name'])?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="modal-footer">
              <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
              <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-save"></i> Save</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php $modalsHtml .= ob_get_clean();
  endforeach;
endif;
?>

<div class="ec-card">
  <div class="ec-table-wrap">
    <table class="ec-table">
      <thead><tr><th>Course</th><th>Code</th><th>Dept</th><th>Semester</th><th>Faculty</th><th>Students</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if(empty($courses)): ?>
        <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--muted)">No courses found.</td></tr>
      <?php else: foreach($courses as $c): ?>
        <tr>
          <td style="font-weight:600"><?=sanitize($c['name'])?></td>
          <td><span class="status-pill open"><?=sanitize($c['code'])?></span></td>
          <td style="color:var(--text2);font-size:.85rem"><?=sanitize($c['department']??'—')?></td>
          <td style="color:var(--muted);font-size:.85rem"><?=sanitize($c['semester']??'—')?></td>
          <td style="font-size:.85rem"><?=$c['faculty_name']?sanitize($c['faculty_name']):'<span style="color:var(--muted)">Unassigned</span>'?></td>
          <td><?=$c['enrolled']?></td>
          <td><?=$c['is_active']?'<span class="status-pill submitted">Active</span>':'<span class="status-pill overdue">Inactive</span>'?></td>
          <td>
            <div style="display:flex;gap:6px">
              <button class="ec-btn ec-btn-ghost ec-btn-sm" data-bs-toggle="modal" data-bs-target="#assignM<?=$c['id']?>">
                <i class="fa-solid fa-user-tie"></i>
              </button>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="course_id" value="<?=$c['id']?>">
                <button type="submit" class="ec-btn ec-btn-ghost ec-btn-sm">
                  <i class="fa-solid fa-toggle-<?=$c['is_active']?'on':'off'?>"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
// Render all modals OUTSIDE the table — fixes backdrop-only bug
echo $modalsHtml;
include '../includes/footer.php';
?>
