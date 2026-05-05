<?php
define('BASE_URL', 'http://localhost/educonnect');
define('UPLOAD_DIR', dirname(__DIR__) . '/assets/uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'ppt', 'pptx']);
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('ROLE_STUDENT', 'student');
define('ROLE_FACULTY', 'faculty');
define('ROLE_ADMIN',   'admin');
define('APP_NAME', 'EduConnect');
define('NOTIF_POLL_MS', 30000); // 30s JS polling interval
