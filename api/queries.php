<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
startSecureSession();
if(!isLoggedIn()){echo json_encode(['error'=>'Unauthorized']);exit;}
$db=getDB(); $uid=$_SESSION['user_id'];
$action=$_POST['action']??'';

if($action==='reply'&&$_SESSION['role']===ROLE_FACULTY){
    if(!verifyCsrf($_POST['csrf_token']??'')){echo json_encode(['error'=>'Invalid CSRF']);exit;}
    $qid=(int)$_POST['query_id']; $reply=trim($_POST['reply']??'');
    if(!$reply){echo json_encode(['error'=>'Reply cannot be empty']);exit;}
    $stmt=$db->prepare("UPDATE queries SET reply=?,replied_at=NOW(),status='replied',faculty_id=? WHERE id=?");
    $stmt->execute([$reply,$uid,$qid]);
    // Notify student
    $q=$db->prepare("SELECT student_id,subject FROM queries WHERE id=?");
    $q->execute([$qid]); $qdata=$q->fetch();
    if($qdata) createNotification($db,$qdata['student_id'],'Faculty replied to your query: '.$qdata['subject'],BASE_URL.'/student/queries.php');
    echo json_encode(['ok'=>true,'message'=>'Reply saved']);
} else {
    echo json_encode(['error'=>'Invalid action or permission denied']);
}
