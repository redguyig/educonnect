<?php
/**
 * EduConnect — One-time installer
 * Visit http://localhost/educonnect/setup.php to create tables and seed data.
 * DELETE this file after setup for security.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host   = 'localhost';
$user   = 'root';
$pass   = '';
$dbname = 'educonnect_db';

$messages = [];

try {
    // Connect without selecting a DB first
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");
    $messages[] = ['ok', "Database <strong>$dbname</strong> ready."];

    // ── Tables ──────────────────────────────────────────────────────────────
    $tables = [
        "users" => "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('student','faculty','admin') NOT NULL DEFAULT 'student',
            phone VARCHAR(20),
            avatar VARCHAR(255),
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "courses" => "CREATE TABLE IF NOT EXISTS courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            code VARCHAR(20) UNIQUE NOT NULL,
            faculty_id INT,
            department VARCHAR(100),
            semester VARCHAR(20),
            description TEXT,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

        "enrollments" => "CREATE TABLE IF NOT EXISTS enrollments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            course_id INT NOT NULL,
            enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_enrollment (student_id, course_id),
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "assignments" => "CREATE TABLE IF NOT EXISTS assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            deadline DATETIME NOT NULL,
            max_marks INT DEFAULT 100,
            file_path VARCHAR(255),
            course_id INT NOT NULL,
            created_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "submissions" => "CREATE TABLE IF NOT EXISTS submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            assignment_id INT NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            original_filename VARCHAR(255),
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_submission (student_id, assignment_id),
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "grades" => "CREATE TABLE IF NOT EXISTS grades (
            id INT AUTO_INCREMENT PRIMARY KEY,
            submission_id INT NOT NULL,
            marks DECIMAL(5,2) NOT NULL,
            feedback TEXT,
            graded_by INT NOT NULL,
            graded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_grade (submission_id),
            FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
            FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "announcements" => "CREATE TABLE IF NOT EXISTS announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            faculty_id INT NOT NULL,
            course_id INT,
            title VARCHAR(200) NOT NULL,
            body TEXT NOT NULL,
            is_global TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

        "notifications" => "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            message VARCHAR(500) NOT NULL,
            link VARCHAR(255),
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "queries" => "CREATE TABLE IF NOT EXISTS queries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            thread_id VARCHAR(36) NOT NULL,
            student_id INT NOT NULL,
            faculty_id INT,
            course_id INT,
            subject VARCHAR(200) NOT NULL,
            body TEXT NOT NULL,
            reply TEXT,
            replied_at TIMESTAMP NULL,
            status ENUM('open','replied','closed') DEFAULT 'open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

        "attendance" => "CREATE TABLE IF NOT EXISTS attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            course_id INT NOT NULL,
            date DATE NOT NULL,
            status ENUM('present','absent','late') DEFAULT 'present',
            marked_by INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_attendance (student_id, course_id, date),
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",
    ];

    foreach ($tables as $name => $sql) {
        $pdo->exec($sql);
        $messages[] = ['ok', "Table <strong>$name</strong> created."];
    }

    // ── Seed Data ────────────────────────────────────────────────────────────
    $seedUsers = [
        ['Admin User',         'admin@educonnect.com',   'Admin@123',    'admin'],
        ['Dr. Rajiv Kumar',    'faculty@educonnect.com', 'Faculty@123',  'faculty'],
        ['Dr. Priya Menon',    'priya@educonnect.com',   'Faculty@123',  'faculty'],
        ['Arjun Singh',        'student@educonnect.com', 'Student@123',  'student'],
        ['Sneha Patel',        'sneha@educonnect.com',   'Student@123',  'student'],
        ['Rohan Gupta',        'rohan@educonnect.com',   'Student@123',  'student'],
    ];

    $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmtUser  = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $insertedUsers = [];

    foreach ($seedUsers as [$name, $email, $plain, $role]) {
        $stmtCheck->execute([$email]);
        if (!$stmtCheck->fetch()) {
            $stmtUser->execute([$name, $email, password_hash($plain, PASSWORD_BCRYPT), $role]);
            $insertedUsers[$email] = $pdo->lastInsertId();
            $messages[] = ['ok', "User <strong>$name</strong> ($role) seeded."];
        } else {
            $stmtCheck->execute([$email]);
            $row = $pdo->query("SELECT id FROM users WHERE email='$email'")->fetch();
            $insertedUsers[$email] = $row['id'];
            $messages[] = ['info', "User <strong>$email</strong> already exists, skipped."];
        }
    }

    // Seed courses
    $facultyId  = $insertedUsers['faculty@educonnect.com'] ?? null;
    $faculty2Id = $insertedUsers['priya@educonnect.com']   ?? null;

    $seedCourses = [
        ['Data Structures & Algorithms', 'CS301', $facultyId,  'Computer Science', 'Semester 3', 'Core algorithms and data structures'],
        ['Web Technologies',             'CS401', $facultyId,  'Computer Science', 'Semester 4', 'HTML, CSS, PHP, and MySQL fundamentals'],
        ['Database Management Systems',  'CS302', $faculty2Id, 'Computer Science', 'Semester 3', 'Relational DBs, SQL, normalization'],
        ['Operating Systems',            'CS403', $faculty2Id, 'Computer Science', 'Semester 4', 'Processes, memory, file systems'],
    ];

    $stmtCourse = $pdo->prepare("INSERT IGNORE INTO courses (name, code, faculty_id, department, semester, description) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($seedCourses as $c) {
        $stmtCourse->execute($c);
    }
    $messages[] = ['ok', 'Courses seeded.'];

    // Enrol students in all courses
    $students   = ['student@educonnect.com', 'sneha@educonnect.com', 'rohan@educonnect.com'];
    $courseIds  = $pdo->query("SELECT id FROM courses")->fetchAll(PDO::FETCH_COLUMN);
    $stmtEnrol  = $pdo->prepare("INSERT IGNORE INTO enrollments (student_id, course_id) VALUES (?, ?)");
    foreach ($students as $email) {
        $sid = $insertedUsers[$email] ?? null;
        if (!$sid) continue;
        foreach ($courseIds as $cid) {
            $stmtEnrol->execute([$sid, $cid]);
        }
    }
    $messages[] = ['ok', 'Students enrolled in all courses.'];

    // Seed assignments
    $courseId1 = $pdo->query("SELECT id FROM courses WHERE code='CS301'")->fetchColumn();
    $courseId2 = $pdo->query("SELECT id FROM courses WHERE code='CS401'")->fetchColumn();
    $seedAssign = [
        ['Binary Search Tree Implementation', 'Implement BST with insert, delete, search.', date('Y-m-d H:i:s', strtotime('+5 days')),  100, $courseId1, $facultyId],
        ['Sorting Algorithm Analysis',         'Compare time complexities of 5 sort algorithms.', date('Y-m-d H:i:s', strtotime('+10 days')), 50, $courseId1, $facultyId],
        ['PHP CRUD Application',               'Build a contact manager using PHP & MySQL.', date('Y-m-d H:i:s', strtotime('+7 days')),  100, $courseId2, $facultyId],
    ];
    $stmtAssign = $pdo->prepare("INSERT IGNORE INTO assignments (title, description, deadline, max_marks, course_id, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($seedAssign as $a) { $stmtAssign->execute($a); }
    $messages[] = ['ok', 'Assignments seeded.'];

    // Seed announcement
    $pdo->exec("INSERT IGNORE INTO announcements (faculty_id, title, body, is_global) VALUES ($facultyId, 'Welcome to EduConnect!', 'The portal is now live. Please check your enrolled courses and upcoming assignments.', 1)");
    $messages[] = ['ok', 'Welcome announcement seeded.'];

    // Seed notifications for all students
    $allStudentIds = $pdo->query("SELECT id FROM users WHERE role='student'")->fetchAll(PDO::FETCH_COLUMN);
    $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    foreach ($allStudentIds as $sid) {
        $stmtNotif->execute([$sid, 'Welcome to EduConnect! Your portal is ready.', '/educonnect/student/dashboard.php']);
    }
    $messages[] = ['ok', 'Notifications seeded.'];

} catch (PDOException $e) {
    $messages[] = ['error', 'PDO Error: ' . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EduConnect Setup</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { background: #0d1117; color: #e2e8f0; font-family: 'Segoe UI', sans-serif; padding: 40px 20px; }
  .container { max-width: 700px; margin: auto; }
  h1 { color: #6366f1; margin-bottom: 8px; font-size: 2rem; }
  p.sub { color: #94a3b8; margin-bottom: 30px; }
  .msg { padding: 10px 16px; border-radius: 8px; margin-bottom: 8px; font-size: 0.9rem; display:flex; gap:10px; align-items:center; }
  .msg.ok    { background: rgba(16,185,129,.15); border:1px solid #10b981; color:#10b981; }
  .msg.info  { background: rgba(99,102,241,.15);  border:1px solid #6366f1; color:#818cf8; }
  .msg.error { background: rgba(239,68,68,.15);   border:1px solid #ef4444; color:#ef4444; }
  .credentials { background:#161b22; border:1px solid #30363d; border-radius:12px; padding:24px; margin-top:30px; }
  .credentials h2 { color:#818cf8; margin-bottom:16px; }
  table { width:100%; border-collapse:collapse; }
  td { padding:8px 12px; border-bottom:1px solid #30363d; font-size:.9rem; }
  td:first-child { color:#94a3b8; width:160px; }
  td:last-child  { color:#e2e8f0; font-weight:600; }
  .btn { display:inline-block; margin-top:24px; padding:12px 28px; background:linear-gradient(135deg,#6366f1,#8b5cf6); color:#fff; border-radius:8px; text-decoration:none; font-weight:700; transition:.2s; }
  .btn:hover { opacity:.9; transform:translateY(-1px); }
  .warning { background:rgba(245,158,11,.1); border:1px solid #f59e0b; color:#f59e0b; padding:12px 16px; border-radius:8px; margin-top:16px; font-size:.85rem; }
</style>
</head>
<body>
<div class="container">
  <h1>⚡ EduConnect Setup</h1>
  <p class="sub">Database installation and seed data</p>

  <?php foreach ($messages as [$type, $text]): ?>
    <div class="msg <?= $type ?>">
      <?= $type === 'ok' ? '✔' : ($type === 'error' ? '✖' : 'ℹ') ?>
      <span><?= $text ?></span>
    </div>
  <?php endforeach; ?>

  <div class="credentials">
    <h2>🔑 Login Credentials</h2>
    <table>
      <tr><td>Admin</td><td>admin@educonnect.com / Admin@123</td></tr>
      <tr><td>Faculty 1</td><td>faculty@educonnect.com / Faculty@123</td></tr>
      <tr><td>Faculty 2</td><td>priya@educonnect.com / Faculty@123</td></tr>
      <tr><td>Student 1</td><td>student@educonnect.com / Student@123</td></tr>
      <tr><td>Student 2</td><td>sneha@educonnect.com / Student@123</td></tr>
      <tr><td>Student 3</td><td>rohan@educonnect.com / Student@123</td></tr>
    </table>
    <div class="warning">⚠ Delete <strong>setup.php</strong> after completing setup to prevent unauthorized reinstallation.</div>
    <a class="btn" href="index.php">→ Go to EduConnect</a>
  </div>
</div>
</body>
</html>
