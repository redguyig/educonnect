<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
startSecureSession();
if(!isLoggedIn()){echo json_encode(['error'=>'Unauthorized']);exit;}
$db=getDB(); $uid=$_SESSION['user_id'];
$action=$_GET['action']??'count';

if($action==='count'){
    echo json_encode(['count'=>getUnreadCount($db,$uid)]);
} elseif($action==='list'){
    $stmt=$db->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$uid]); echo json_encode($stmt->fetchAll());
} elseif($action==='mark_read'&&$_SERVER['REQUEST_METHOD']==='POST'){
    $nid=(int)($_POST['id']??0);
    if($nid) $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid,$uid]);
    else $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
    echo json_encode(['ok'=>true]);
}
