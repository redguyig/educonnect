<?php
require_once 'config/db.php';
require_once 'config/constants.php';
require_once 'includes/functions.php';
startSecureSession();

if (isLoggedIn()) {
    $map = ['student'=>'/student/dashboard.php','faculty'=>'/faculty/dashboard.php','admin'=>'/admin/dashboard.php'];
    redirect(BASE_URL . ($map[$_SESSION['role']] ?? '/index.php'));
}

$error = '';
if (isset($_GET['timeout'])) $error = 'Session expired. Please log in again.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Login — EduConnect</title>
  <meta name="description" content="EduConnect Student-Faculty Collaboration Portal Login">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
  <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="ec-login-page">

  <!-- Hero Side -->
  <div class="ec-login-hero">
    <div class="ec-orb ec-orb-1"></div>
    <div class="ec-orb ec-orb-2"></div>
    <div class="ec-orb ec-orb-3"></div>
    <div class="ec-hero-content">
      <div class="ec-hero-logo"><i class="fa-solid fa-graduation-cap"></i></div>
      <h1 class="ec-hero-title">EduConnect</h1>
      <p class="ec-hero-sub">The all-in-one portal bridging students and faculty — assignments, grades, queries, and announcements in one place.</p>
      <div class="ec-hero-features">
        <div class="ec-hero-feat"><i class="fa-solid fa-check-circle"></i> Submit & track assignments with deadlines</div>
        <div class="ec-hero-feat"><i class="fa-solid fa-check-circle"></i> View grades and faculty feedback instantly</div>
        <div class="ec-hero-feat"><i class="fa-solid fa-check-circle"></i> Real-time notifications for announcements</div>
        <div class="ec-hero-feat"><i class="fa-solid fa-check-circle"></i> Raise queries and get faculty replies</div>
        <div class="ec-hero-feat"><i class="fa-solid fa-check-circle"></i> Track attendance across all courses</div>
      </div>
    </div>
  </div>

  <!-- Form Side -->
  <div class="ec-login-form-side">
    <div class="ec-login-box">
      <h2>Welcome back 👋</h2>
      <p class="sub">Sign in to your EduConnect account</p>

      <?php if ($error): ?>
        <div class="alert alert-warning ec-alert mb-3"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success ec-alert mb-3">Registration successful! Please log in.</div>
      <?php endif; ?>

      <!-- Role Tabs -->
      <div class="ec-role-toggle" id="roleTabs">
        <button class="ec-role-btn active" data-role="student" id="roleStudent">
          <i class="fa-solid fa-user-graduate"></i> Student
        </button>
        <button class="ec-role-btn" data-role="faculty" id="roleFaculty">
          <i class="fa-solid fa-chalkboard-teacher"></i> Faculty
        </button>
        <button class="ec-role-btn" data-role="admin" id="roleAdmin">
          <i class="fa-solid fa-shield-halved"></i> Admin
        </button>
      </div>

      <form action="auth/login.php" method="POST" class="ec-validate" id="loginForm">
        <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
        <input type="hidden" name="role" id="roleInput" value="student">

        <div class="mb-3">
          <label class="ec-form-label" for="email">Email Address</label>
          <input type="email" name="email" id="email" class="ec-input" placeholder="you@example.com" required autocomplete="email">
        </div>

        <div class="mb-4">
          <label class="ec-form-label" for="password">
            Password
            <a href="auth/forgot-password.php" class="float-end" style="font-weight:400;font-size:.8rem;color:var(--indigo-l)">Forgot password?</a>
          </label>
          <div style="position:relative">
            <input type="password" name="password" id="password" class="ec-input" placeholder="••••••••" required autocomplete="current-password" style="padding-right:44px">
            <button type="button" id="pwToggle" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer">
              <i class="fa-solid fa-eye" id="pwIcon"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="ec-btn ec-btn-primary w-100 justify-content-center" style="font-size:1rem;padding:12px">
          <i class="fa-solid fa-right-to-bracket"></i> Sign In
        </button>

        <p class="text-center mt-4" style="color:var(--muted);font-size:.82rem">
          Demo: student@educonnect.com / Student@123<br>
          Run <a href="setup.php" style="color:var(--indigo-l)">setup.php</a> first to initialise the database.
        </p>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Role tab switching
document.querySelectorAll('.ec-role-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.ec-role-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('roleInput').value = btn.dataset.role;
  });
});
// Password toggle
const pwToggle = document.getElementById('pwToggle');
const pwField  = document.getElementById('password');
const pwIcon   = document.getElementById('pwIcon');
if (pwToggle) {
  pwToggle.addEventListener('click', () => {
    const isText = pwField.type === 'text';
    pwField.type = isText ? 'password' : 'text';
    pwIcon.className = isText ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
  });
}
</script>
</body>
</html>
