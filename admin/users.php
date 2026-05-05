<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
requireRole(ROLE_ADMIN);
$db=getDB();

// Create user
if($_SERVER['REQUEST_METHOD']==='POST'&&$_POST['action']==='create'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/admin/users.php');}
    $stmt=$db->prepare("INSERT INTO users(name,email,password,role,phone) VALUES(?,?,?,?,?)");
    try{$stmt->execute([trim($_POST['name']),trim($_POST['email']),password_hash($_POST['password'],PASSWORD_BCRYPT),$_POST['role'],trim($_POST['phone']??'')]);setFlash('success','User created.');}
    catch(PDOException $e){setFlash('danger','Email already exists.');}
    redirect(BASE_URL.'/admin/users.php');
}
// Toggle active
if($_SERVER['REQUEST_METHOD']==='POST'&&$_POST['action']==='toggle'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/admin/users.php');}
    $id=(int)$_POST['user_id'];
    $db->prepare("UPDATE users SET is_active=NOT is_active WHERE id=?")->execute([$id]);
    setFlash('success','User status updated.');
    redirect(BASE_URL.'/admin/users.php');
}
// Delete
if($_SERVER['REQUEST_METHOD']==='POST'&&$_POST['action']==='delete'){
    if(!verifyCsrf($_POST['csrf_token']??'')){setFlash('danger','Invalid.');redirect(BASE_URL.'/admin/users.php');}
    $id=(int)$_POST['user_id'];
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    setFlash('success','User deleted.');
    redirect(BASE_URL.'/admin/users.php');
}

$filter=$_GET['role']??'all';
$search=trim($_GET['q']??'');
$sql="SELECT * FROM users WHERE 1=1";$params=[];
if($filter!=='all'){$sql.=" AND role=?";$params[]=$filter;}
if($search){$sql.=" AND (name LIKE ? OR email LIKE ?)";$params[]="%$search%";$params[]="%$search%";}
$sql.=" ORDER BY created_at DESC";
$stmt=$db->prepare($sql);$stmt->execute($params);$users=$stmt->fetchAll();

$pageTitle='Manage Users';$activeNav='users';
include '../includes/header.php';
?>

<div class="ec-section-header mb-4">
  <div class="ec-section-title" style="font-size:1.3rem">Manage Users</div>
  <button class="ec-btn ec-btn-primary" data-bs-toggle="modal" data-bs-target="#newUserModal"><i class="fa-solid fa-user-plus"></i> New User</button>
</div>

<!-- Filter Bar -->
<div class="ec-card mb-4" style="padding:14px 18px">
  <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
    <div style="display:flex;gap:6px">
      <?php foreach(['all'=>'All','student'=>'Students','faculty'=>'Faculty','admin'=>'Admins'] as $k=>$v): ?>
        <a href="?role=<?=$k?>&q=<?=urlencode($search)?>" class="ec-btn ec-btn-<?=$filter===$k?'primary':'ghost'?> ec-btn-sm"><?=$v?></a>
      <?php endforeach; ?>
    </div>
    <input type="hidden" name="role" value="<?=$filter?>">
    <input type="text" name="q" class="ec-input" placeholder="Search name or email..." value="<?=sanitize($search)?>" style="max-width:260px">
    <button type="submit" class="ec-btn ec-btn-ghost ec-btn-sm"><i class="fa-solid fa-search"></i></button>
  </form>
</div>

<div class="ec-card">
  <div class="ec-table-wrap">
    <table class="ec-table">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if(empty($users)): ?>
        <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--muted)">No users found.</td></tr>
      <?php else: foreach($users as $u): ?>
        <tr>
          <td style="font-weight:600"><div class="d-flex align-items-center gap-2">
            <div style="width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:grid;place-items:center;font-size:.7rem;color:#fff;font-weight:700;flex-shrink:0"><?=strtoupper(substr($u['name'],0,1))?></div>
            <?=sanitize($u['name'])?>
          </div></td>
          <td style="color:var(--text2);font-size:.85rem"><?=sanitize($u['email'])?></td>
          <td><span class="status-pill <?=$u['role']==='admin'?'closed':($u['role']==='faculty'?'graded':'open')?>"><?=ucfirst($u['role'])?></span></td>
          <td style="color:var(--muted);font-size:.85rem"><?=sanitize($u['phone']??'—')?></td>
          <td><?=$u['is_active']?'<span class="status-pill submitted">Active</span>':'<span class="status-pill overdue">Inactive</span>'?></td>
          <td style="color:var(--muted);font-size:.8rem"><?=formatDate($u['created_at'])?></td>
          <td>
            <div style="display:flex;gap:6px">
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="user_id" value="<?=$u['id']?>">
                <button type="submit" class="ec-btn ec-btn-ghost ec-btn-sm" title="Toggle Active"><i class="fa-solid fa-toggle-<?=$u['is_active']?'on':'off'?>"></i></button>
              </form>
              <form method="POST" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" value="<?=$u['id']?>">
                <button type="submit" class="ec-btn ec-btn-danger ec-btn-sm" data-confirm="Delete this user permanently?" title="Delete"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New User Modal -->
<div class="modal fade ec-modal" id="newUserModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Create New User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <form action="users.php" method="POST" class="ec-validate">
      <div class="modal-body" style="display:flex;flex-direction:column;gap:14px">
        <input type="hidden" name="csrf_token" value="<?=generateCsrf()?>">
        <input type="hidden" name="action" value="create">
        <div><label class="ec-form-label">Full Name *</label><input type="text" name="name" class="ec-input" required></div>
        <div><label class="ec-form-label">Email *</label><input type="email" name="email" class="ec-input" required></div>
        <div><label class="ec-form-label">Password *</label><input type="password" name="password" class="ec-input" required placeholder="Min 6 characters"></div>
        <div class="row g-3">
          <div class="col"><label class="ec-form-label">Role *</label>
            <select name="role" class="ec-select" required>
              <option value="student">Student</option>
              <option value="faculty">Faculty</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="col"><label class="ec-form-label">Phone</label><input type="text" name="phone" class="ec-input" placeholder="Optional"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="ec-btn ec-btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="ec-btn ec-btn-primary"><i class="fa-solid fa-user-plus"></i> Create User</button>
      </div>
    </form>
  </div></div>
</div>

<?php include '../includes/footer.php'; ?>
