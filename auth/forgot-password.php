<?php
require_once '../config/constants.php';
require_once '../includes/functions.php';
startSecureSession();
if (isLoggedIn()) redirect(BASE_URL . '/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Forgot Password — EduConnect</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px">
<div style="width:100%;max-width:420px">
  <div class="text-center mb-4">
    <div class="ec-hero-logo mx-auto" style="width:52px;height:52px;font-size:1.4rem;border-radius:14px;background:linear-gradient(135deg,#6366f1,#8b5cf6);display:grid;place-items:center;color:#fff;margin-bottom:16px">
      <i class="fa-solid fa-lock"></i>
    </div>
    <h2 style="font-weight:800">Forgot Password</h2>
    <p style="color:var(--text2);font-size:.9rem;margin-top:6px">Email-based password reset is coming soon.<br>Contact your administrator to reset your password.</p>
  </div>
  <div class="ec-card text-center">
    <i class="fa-solid fa-envelope" style="font-size:2.5rem;color:var(--indigo-l);margin-bottom:16px;display:block"></i>
    <p style="color:var(--text2);font-size:.9rem;margin-bottom:20px">Please contact <strong style="color:var(--text)">admin@educonnect.com</strong> with your registered email and role to get your password reset.</p>
    <a href="../index.php" class="ec-btn ec-btn-primary"><i class="fa-solid fa-arrow-left"></i> Back to Login</a>
  </div>
</div>
</body>
</html>
