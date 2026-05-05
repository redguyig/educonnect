<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_FACULTY);
$db=getDB(); $uid=$_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/faculty/announcements.php');}
    $title=trim($_POST['title']??''); $body=trim($_POST['body']??'');
    $cid=(int)($_POST['course_id']??0) ?: null;
    $isGlobal=$cid?0:1;
    if(!$title||!$body){setFlash('danger','Title and body required.');}
    else{
        $stmt=$db->prepare("INSERT INTO announcements(faculty_id,course_id,title,body,is_global) VALUES(?,?,?,?,?)");
        $stmt->execute([$uid,$cid,$title,$body,$isGlobal]);
        // Notify students
        if($cid){
            $sids=$db->prepare("SELECT student_id FROM enrollments WHERE course_id=?");
            $sids->execute([$cid]);
        } else {
            $sids=$db->query("SELECT id AS student_id FROM users WHERE role='student' AND is_active=1");
        }
        foreach($sids->fetchAll(PDO::FETCH_COLUMN) as $sid)
            createNotification($db,(int)$sid,'📢 New announcement: '.$title,BASE_URL.'/student/notifications.php');
        setFlash('success','Announcement posted and students notified!');
    }
    redirect(BASE_URL.'/faculty/announcements.php');
}

$courses=$db->prepare("SELECT id,name,code FROM courses WHERE faculty_id=? AND is_active=1");
$courses->execute([$uid]); $courseList=$courses->fetchAll();

$list=$db->prepare("SELECT ann.*,c.name AS course FROM announcements ann LEFT JOIN courses c ON c.id=ann.course_id WHERE ann.faculty_id=? ORDER BY ann.created_at DESC");
$list->execute([$uid]); $announcements=$list->fetchAll();

$pageTitle='Announcements';$activeNav='announcements';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">Announcements</div>
  <button class="ec-btn ec-btn-primary" data-bs-toggle="modal" data-bs-target="#newAnnModal"><i class="fa-solid fa-bullhorn"></i> New Announcement</button>
</div>

<?php if(empty($announcements)): ?>
<div class="ec-card text-center" style="padding:60px">
  <i class="fa-solid fa-bullhorn" style="font-size:3rem;color:var(--muted);margin-bottom:16px;display:block"></i>
  <p style="color:var(--muted)">No announcements yet.</p>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px">
<?php foreach($announcements as $a): ?>
  <div class="ec-card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px">
      <div style="font-weight:700;font-size:.95rem"><?=sanitize($a['title'])?></div>
      <span class="status-pill <?=$a['is_global']?'open':'submitted'?>"><?=$a['is_global']?'All Students':sanitize($a['course']??'Course')?></span>
    </div>
    <div style="color:var(--text2);font-size:.875rem;line-height:1.6"><?=nl2br(sanitize($a['body']))?></div>
    <div style="color:var(--muted);font-size:.75rem;margin-top:10px"><i class="fa-solid fa-clock"></i> <?=formatDateTime($a['created_at'])?></div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<!-- New Announcement Modal -->
<div class="modal fade ec-modal" id="newAnnModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">New Announcement</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form action="announcements.php" method="POST" class="ec-validate">
      <div class="modal-body" style="display:flex;flex-direction:column;gap:14px">
        <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
        <div><label class="ec-form-label">Target Audience</label>
          <select name="course_id" class="ec-select">
            <option value="">📢 All My Students (Global)</option>
            <?php foreach($courseList as $c): ?><option value="<?=$c['id']?>"><?=sanitize($c['name'])?> (<?=sanitize($c['code'])?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div><label class="ec-form-label">Title *</label><input type="text" name="title" class="ec-input" placeholder="Announcement title" required></div>
        <div><label class="ec-form-label">Message *</label><textarea name="body" class="ec-textarea" style="min-height:140px" placeholder="Write your announcement..." required></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-paper-plane"></i> Post & Notify</button>
      </div>
    </form>
  </div></div>
</div>

<?php include '../includes/footer.php'; ?>
