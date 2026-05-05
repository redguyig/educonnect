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
$sid=(int)$_POST['submission_id']; $marks=(float)$_POST['marks']; $feedback=trim($_POST['feedback']??'');
$stmt=$db->prepare("INSERT INTO grades(submission_id,marks,feedback,graded_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE marks=VALUES(marks),feedback=VALUES(feedback),graded_at=NOW()");
$stmt->execute([$sid,$marks,$feedback,$uid]);
$srow=$db->prepare("SELECT s.student_id,a.title FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.id=?");
$srow->execute([$sid]); $sdata=$srow->fetch();
if($sdata) createNotification($db,$sdata['student_id'],'Your assignment "'.$sdata['title'].'" has been graded!',BASE_URL.'/student/grades.php');
echo json_encode(['ok'=>true,'marks'=>$marks]);
