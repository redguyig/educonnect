<?php
/**
 * EduConnect — HTML Head + Sidebar Layout Open
 * Variables expected before include:
 *   $pageTitle (string) — page title
 *   $activeNav (string) — active nav key
 *   $role      (string) — 'student'|'faculty'|'admin'  (from $_SESSION)
 */
$role      = $_SESSION['role']      ?? 'guest';
$userName  = $_SESSION['name']      ?? 'User';
$userId    = $_SESSION['user_id']   ?? 0;
$pageTitle = $pageTitle ?? 'EduConnect';

// Depth: root files use 'assets/', subdirectory files use '../assets/'
$assetBase = (isset($assetDepth) && $assetDepth === 'root') ? 'assets/' : '../assets/';
$urlBase   = defined('BASE_URL') ? BASE_URL : 'http://localhost/educonnect';

// Build nav menu per role
$navItems = [];
if ($role === 'student') {
    $navItems = [
        'dashboard'     => ['icon' => 'fa-gauge',            'label' => 'Dashboard',      'url' => $urlBase . '/student/dashboard.php'],
        'assignments'   => ['icon' => 'fa-file-lines',       'label' => 'Assignments',    'url' => $urlBase . '/student/assignments.php'],
        'grades'        => ['icon' => 'fa-chart-bar',        'label' => 'My Grades',      'url' => $urlBase . '/student/grades.php'],
        'queries'       => ['icon' => 'fa-comments',         'label' => 'Ask a Query',    'url' => $urlBase . '/student/queries.php'],
        'notifications' => ['icon' => 'fa-bell',             'label' => 'Notifications',  'url' => $urlBase . '/student/notifications.php'],
    ];
} elseif ($role === 'faculty') {
    $navItems = [
        'dashboard'     => ['icon' => 'fa-gauge',            'label' => 'Dashboard',      'url' => $urlBase . '/faculty/dashboard.php'],
        'courses'       => ['icon' => 'fa-book-open',        'label' => 'My Courses',     'url' => $urlBase . '/faculty/courses.php'],
        'assignments'   => ['icon' => 'fa-file-lines',       'label' => 'Assignments',    'url' => $urlBase . '/faculty/assignments.php'],
        'grades'        => ['icon' => 'fa-star',             'label' => 'Grade Work',     'url' => $urlBase . '/faculty/grades.php'],
        'attendance'    => ['icon' => 'fa-clipboard-check',  'label' => 'Attendance',     'url' => $urlBase . '/faculty/attendance.php'],
        'announcements' => ['icon' => 'fa-bullhorn',         'label' => 'Announcements',  'url' => $urlBase . '/faculty/announcements.php'],
    ];
} elseif ($role === 'admin') {
    $navItems = [
        'dashboard'     => ['icon' => 'fa-gauge',            'label' => 'Dashboard',      'url' => $urlBase . '/admin/dashboard.php'],
        'users'         => ['icon' => 'fa-users',            'label' => 'Manage Users',   'url' => $urlBase . '/admin/users.php'],
        'courses'       => ['icon' => 'fa-book-open',        'label' => 'Manage Courses', 'url' => $urlBase . '/admin/courses.php'],
        'reports'       => ['icon' => 'fa-chart-pie',        'label' => 'Reports',        'url' => $urlBase . '/admin/reports.php'],
    ];
}

$unreadCount = 0;
if ($userId && $role !== 'guest') {
    try {
        $db = getDB();
        $unreadCount = getUnreadCount($db, $userId);
    } catch (Exception $e) { /* silent */ }
}
?>
<!DOCTYPE html>
<html lang="en" data-role="<?= $role ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= sanitize($pageTitle) ?> — EduConnect</title>
  <meta name="description" content="EduConnect Student-Faculty Collaboration Portal">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Font Awesome 6 -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js" defer></script>

  <!-- EduConnect Custom CSS -->
  <link href="<?= $assetBase ?>css/style.css" rel="stylesheet">
</head>
<body>

<!-- ═══════════════ SIDEBAR ═══════════════ -->
<aside class="ec-sidebar" id="ecSidebar">
  <div class="ec-sidebar-brand">
    <div class="ec-brand-icon"><i class="fa-solid fa-graduation-cap"></i></div>
    <div>
      <div class="ec-brand-name">EduConnect</div>
      <div class="ec-brand-sub"><?= ucfirst($role) ?> Portal</div>
    </div>
  </div>

  <nav class="ec-nav">
    <?php foreach ($navItems as $key => $item): ?>
    <a href="<?= $item['url'] ?>"
       class="ec-nav-link <?= (($activeNav ?? '') === $key) ? 'active' : '' ?>">
      <i class="fa-solid <?= $item['icon'] ?> ec-nav-icon"></i>
      <span><?= $item['label'] ?></span>
      <?php if ($key === 'notifications' && $unreadCount > 0): ?>
        <span class="ec-notif-badge"><?= $unreadCount ?></span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
  </nav>

  <div class="ec-sidebar-footer">
    <div class="ec-user-pill">
      <div class="ec-user-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
      <div class="ec-user-info">
        <div class="ec-user-name"><?= sanitize($userName) ?></div>
        <div class="ec-user-role"><?= ucfirst($role) ?></div>
      </div>
      <a href="<?= $urlBase ?>/auth/logout.php" class="ec-logout-btn" title="Logout">
        <i class="fa-solid fa-right-from-bracket"></i>
      </a>
    </div>
  </div>
</aside>
<!-- ════════════════════════════════════════ -->

<!-- ══════════════ MAIN AREA ══════════════ -->
<div class="ec-main">

  <!-- Top Bar -->
  <header class="ec-topbar">
    <button class="ec-sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
      <i class="fa-solid fa-bars"></i>
    </button>
    <div class="ec-topbar-title"><?= sanitize($pageTitle) ?></div>
    <div class="ec-topbar-right">
      <!-- Notification Bell -->
      <a href="<?= $urlBase ?>/<?= $role ?>/notifications.php" class="ec-topbar-btn" id="notifBell">
        <i class="fa-solid fa-bell"></i>
        <?php if ($unreadCount > 0): ?>
          <span class="ec-notif-dot" id="notifDot"><?= $unreadCount ?></span>
        <?php endif; ?>
      </a>
      <!-- User Menu -->
      <div class="dropdown">
        <button class="ec-topbar-user dropdown-toggle" data-bs-toggle="dropdown">
          <div class="ec-user-avatar sm"><?= strtoupper(substr($userName, 0, 1)) ?></div>
          <span class="d-none d-md-inline"><?= sanitize($userName) ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end ec-dropdown">
          <li><span class="dropdown-item-text text-muted small"><?= ucfirst($role) ?></span></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= $urlBase ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </header>

  <!-- Flash Messages -->
  <div class="px-4 pt-3" id="flashContainer">
    <?php renderFlash(); ?>
  </div>

  <!-- Page Content Wrapper -->
  <main class="ec-content">
