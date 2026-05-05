<?php
require_once '../config/db.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/index.php');
}

// CSRF check
if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Invalid request. Please try again.');
    redirect(BASE_URL . '/index.php');
}

$email    = trim($_POST['email']    ?? '');
$password = $_POST['password']      ?? '';
$role     = $_POST['role']          ?? 'student';

if (!$email || !$password) {
    setFlash('danger', 'Email and password are required.');
    redirect(BASE_URL . '/index.php');
}

if (!in_array($role, [ROLE_STUDENT, ROLE_FACULTY, ROLE_ADMIN])) {
    setFlash('danger', 'Invalid role selected.');
    redirect(BASE_URL . '/index.php');
}

$db   = getDB();
$stmt = $db->prepare("SELECT id, name, email, password, role, is_active FROM users WHERE email = ? AND role = ?");
$stmt->execute([$email, $role]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    setFlash('danger', 'Invalid email or password for the selected role.');
    redirect(BASE_URL . '/index.php');
}

if (!$user['is_active']) {
    setFlash('danger', 'Your account has been deactivated. Contact the administrator.');
    redirect(BASE_URL . '/index.php');
}

// Set session
session_regenerate_id(true);
$_SESSION['user_id']       = $user['id'];
$_SESSION['name']          = $user['name'];
$_SESSION['role']          = $user['role'];
$_SESSION['email']         = $user['email'];
$_SESSION['last_activity'] = time();

$map = [
    ROLE_STUDENT => BASE_URL . '/student/dashboard.php',
    ROLE_FACULTY => BASE_URL . '/faculty/dashboard.php',
    ROLE_ADMIN   => BASE_URL . '/admin/dashboard.php',
];

redirect($map[$user['role']]);
