<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_STUDENT);

$db  = getDB();
$uid = $_SESSION['user_id'];

// Mark all as read
if (isset($_GET['mark_all'])) {
    $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
    redirect(BASE_URL.'/student/notifications.php');
}

$notifs = $db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$uid]); $list = $notifs->fetchAll();

$pageTitle='Notifications'; $activeNav='notifications';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div>
    <div class="ec-section-title" style="font-size:1.3rem">Notifications</div>
    <div class="ec-section-sub"><?= count($list) ?> notifications</div>
  </div>
  <a href="notifications.php?mark_all=1" class="ec-btn ec-btn-ghost ec-btn-sm">
    <i class="fa-solid fa-check-double"></i> Mark All Read
  </a>
</div>

<?php if (empty($list)): ?>
<div class="ec-card text-center" style="padding:60px">
  <i class="fa-solid fa-bell-slash" style="font-size:3rem;color:var(--muted);margin-bottom:16px;display:block"></i>
  <p style="color:var(--muted)">You're all caught up!</p>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:8px">
  <?php foreach ($list as $n): ?>
  <div class="ec-card" style="padding:14px 18px;display:flex;gap:14px;align-items:flex-start;<?= !$n['is_read'] ? 'border-color:rgba(99,102,241,.4);background:rgba(99,102,241,.05)' : '' ?>">
    <div style="width:36px;height:36px;border-radius:50%;background:<?= !$n['is_read'] ? 'rgba(99,102,241,.2)' : 'var(--bg3)' ?>;display:grid;place-items:center;flex-shrink:0;margin-top:2px">
      <i class="fa-solid fa-bell" style="color:<?= !$n['is_read'] ? 'var(--indigo-l)' : 'var(--muted)' ?>;font-size:.8rem"></i>
    </div>
    <div style="flex:1">
      <div style="font-size:.875rem;<?= !$n['is_read'] ? 'font-weight:600' : '' ?>"><?= sanitize($n['message']) ?></div>
      <div style="color:var(--muted);font-size:.75rem;margin-top:3px"><?= formatDateTime($n['created_at']) ?></div>
    </div>
    <?php if (!$n['is_read']): ?>
      <div style="width:8px;height:8px;border-radius:50%;background:var(--indigo);flex-shrink:0;margin-top:6px"></div>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
