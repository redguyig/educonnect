<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
startSecureSession();
if(!isLoggedIn()||$_SESSION['role']!==ROLE_FACULTY){echo json_encode(['error'=>'Unauthorized']);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){echo json_encode(['error'=>'POST required']);exit;}
if(!verifyCsrf($_POST['csrf_token']??'')){echo json_encode(['error'=>'Invalid CSRF']);exit;}
$db=getDB(); $uid=$_SESSION['user_id'];
$cid=(int)$_POST['course_id']; $date=$_POST['date'];
$statuses=$_POST['status']??[];
$stmt=$db->prepare("INSERT INTO attendance(student_id,course_id,date,status,marked_by) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)");
$count=0;
foreach($statuses as $sid=>$status){
    if(in_array($status,['present','absent','late'])){
        $stmt->execute([(int)$sid,$cid,$date,$status,$uid]);
        $count++;
    }
}
echo json_encode(['ok'=>true,'saved'=>$count]);
