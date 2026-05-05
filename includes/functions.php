<?php
/**
 * EduConnect — Shared Helper Functions
 */

// ── Session ──────────────────────────────────────────────────────────────────

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        redirect(rootUrl() . '/index.php');
    }
    checkSessionTimeout();
}

function requireRole(string $role): void {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        $map = [
            'student' => '/student/dashboard.php',
            'faculty' => '/faculty/dashboard.php',
            'admin'   => '/admin/dashboard.php',
        ];
        redirect(rootUrl() . ($map[$_SESSION['role']] ?? '/index.php'));
    }
}

function checkSessionTimeout(): void {
    $timeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        redirect(rootUrl() . '/index.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}

// ── Routing ───────────────────────────────────────────────────────────────────

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function rootUrl(): string {
    return defined('BASE_URL') ? BASE_URL : 'http://localhost/educonnect';
}

// ── Security ──────────────────────────────────────────────────────────────────

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Flash Messages ────────────────────────────────────────────────────────────

function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function renderFlash(): void {
    $flash = getFlash();
    if (!$flash) return;
    $icons = ['success' => '✔', 'danger' => '✖', 'warning' => '⚠', 'info' => 'ℹ'];
    $icon  = $icons[$flash['type']] ?? 'ℹ';
    echo '<div class="alert alert-' . sanitize($flash['type']) . ' alert-dismissible ec-alert fade show" role="alert">'
        . $icon . ' ' . sanitize($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

// ── Formatting ────────────────────────────────────────────────────────────────

function formatDate(string $dateStr, string $format = 'd M Y'): string {
    return (new DateTime($dateStr))->format($format);
}

function formatDateTime(string $dateStr): string {
    return (new DateTime($dateStr))->format('d M Y, h:i A');
}

function timeAgo(string $dateStr): string {
    $diff = time() - strtotime($dateStr);
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return intdiv($diff, 60) . 'm ago';
    if ($diff < 86400)  return intdiv($diff, 3600) . 'h ago';
    if ($diff < 604800) return intdiv($diff, 86400) . 'd ago';
    return formatDate($dateStr);
}

function deadlineBadge(string $deadline): string {
    $diff = strtotime($deadline) - time();
    if ($diff < 0)       return '<span class="badge bg-danger">Overdue</span>';
    if ($diff < 86400)   return '<span class="badge bg-danger">Due Today</span>';
    if ($diff < 259200)  return '<span class="badge bg-warning text-dark">Due Soon</span>';
    return '<span class="badge bg-success">On Track</span>';
}

function gradeBadge(float $pct): string {
    if ($pct >= 85) return '<span class="badge ec-badge-a">A</span>';
    if ($pct >= 70) return '<span class="badge ec-badge-b">B</span>';
    if ($pct >= 55) return '<span class="badge ec-badge-c">C</span>';
    if ($pct >= 40) return '<span class="badge ec-badge-d">D</span>';
    return '<span class="badge ec-badge-f">F</span>';
}

// ── Notifications ─────────────────────────────────────────────────────────────

function getUnreadCount(PDO $db, int $userId): int {
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function createNotification(PDO $db, int $userId, string $message, string $link = ''): void {
    $stmt = $db->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $message, $link]);
}

// ── File Upload ───────────────────────────────────────────────────────────────

function handleFileUpload(array $file, string $subdir = ''): array {
    $maxSize   = defined('MAX_FILE_SIZE') ? MAX_FILE_SIZE : 10485760;
    $allowed   = defined('ALLOWED_EXTENSIONS') ? ALLOWED_EXTENSIONS : ['pdf','doc','docx','ppt','pptx'];
    $uploadDir = (defined('UPLOAD_DIR') ? UPLOAD_DIR : __DIR__ . '/../assets/uploads/') . $subdir;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error code: ' . $file['error']];
    }
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File exceeds 10MB limit.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'error' => 'File type not allowed. Allowed: ' . implode(', ', $allowed)];
    }
    $filename = uniqid('ec_', true) . '.' . $ext;
    $dest     = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'error' => 'Failed to move uploaded file.'];
    }
    return ['success' => true, 'filename' => $filename, 'original' => $file['name']];
}

// ── Pagination ────────────────────────────────────────────────────────────────

function paginate(int $total, int $perPage, int $current, string $url): string {
    $pages = (int) ceil($total / $perPage);
    if ($pages <= 1) return '';
    $html = '<nav><ul class="pagination ec-pagination">';
    for ($i = 1; $i <= $pages; $i++) {
        $active = $i === $current ? ' active' : '';
        $html .= "<li class=\"page-item$active\"><a class=\"page-link\" href=\"{$url}&page={$i}\">$i</a></li>";
    }
    return $html . '</ul></nav>';
}
