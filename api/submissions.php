<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');
startSecureSession();
if(!isLoggedIn()||$_SESSION['role']!==ROLE_STUDENT){echo json_encode(['error'=>'Unauthorized']);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){echo json_encode(['error'=>'POST required']);exit;}
if(!verifyCsrf($_POST['csrf_token']??'')){echo json_encode(['error'=>'Invalid CSRF']);exit;}
$db=getDB(); $uid=$_SESSION['user_id'];
$aid=(int)$_POST['assignment_id'];
if(!isset($_FILES['file'])||$_FILES['file']['error']===UPLOAD_ERR_NO_FILE){echo json_encode(['error'=>'No file uploaded']);exit;}
$result=handleFileUpload($_FILES['file'],'submissions');
if(!$result['success']){echo json_encode(['error'=>$result['error']]);exit;}
$stmt=$db->prepare("INSERT INTO submissions(student_id,assignment_id,file_path,original_filename) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE file_path=VALUES(file_path),original_filename=VALUES(original_filename),submitted_at=NOW()");
$stmt->execute([$uid,$aid,$result['filename'],$result['original']]);
$frow=$db->prepare("SELECT c.faculty_id,a.title FROM assignments a JOIN courses c ON c.id=a.course_id WHERE a.id=?");
$frow->execute([$aid]); $fdata=$frow->fetch();
if($fdata&&$fdata['faculty_id']) createNotification($db,$fdata['faculty_id'],$_SESSION['name'].' submitted: '.$fdata['title'],BASE_URL.'/faculty/grades.php');
echo json_encode(['ok'=>true,'filename'=>$result['original']]);
