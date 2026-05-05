-- ============================================================
-- EduConnect Database Schema
-- Run setup.php to auto-install. This file is for reference.
-- ============================================================

CREATE DATABASE IF NOT EXISTS educonnect_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE educonnect_db;

-- Users
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  UNIQUE NOT NULL,
    password    VARCHAR(255)  NOT NULL,
    role        ENUM('student','faculty','admin') NOT NULL DEFAULT 'student',
    phone       VARCHAR(20),
    avatar      VARCHAR(255),
    is_active   TINYINT(1)    DEFAULT 1,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Courses
CREATE TABLE IF NOT EXISTS courses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150)  NOT NULL,
    code        VARCHAR(20)   UNIQUE NOT NULL,
    faculty_id  INT,
    department  VARCHAR(100),
    semester    VARCHAR(20),
    description TEXT,
    is_active   TINYINT(1)    DEFAULT 1,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Enrollments
CREATE TABLE IF NOT EXISTS enrollments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT NOT NULL,
    course_id   INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enrollment (student_id, course_id),
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE
);

-- Assignments
CREATE TABLE IF NOT EXISTS assignments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(200)  NOT NULL,
    description TEXT,
    deadline    DATETIME      NOT NULL,
    max_marks   INT           DEFAULT 100,
    file_path   VARCHAR(255),
    course_id   INT           NOT NULL,
    created_by  INT           NOT NULL,
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)    ON DELETE CASCADE
);

-- Submissions
CREATE TABLE IF NOT EXISTS submissions (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    student_id        INT          NOT NULL,
    assignment_id     INT          NOT NULL,
    file_path         VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255),
    submitted_at      TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_submission (student_id, assignment_id),
    FOREIGN KEY (student_id)    REFERENCES users(id)       ON DELETE CASCADE,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE
);

-- Grades
CREATE TABLE IF NOT EXISTS grades (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT            NOT NULL,
    marks         DECIMAL(5,2)   NOT NULL,
    feedback      TEXT,
    graded_by     INT            NOT NULL,
    graded_at     TIMESTAMP      DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_grade (submission_id),
    FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (graded_by)     REFERENCES users(id)       ON DELETE CASCADE
);

-- Announcements
CREATE TABLE IF NOT EXISTS announcements (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    faculty_id INT          NOT NULL,
    course_id  INT,
    title      VARCHAR(200) NOT NULL,
    body       TEXT         NOT NULL,
    is_global  TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (faculty_id) REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE SET NULL
);

-- Notifications
CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    message    VARCHAR(500) NOT NULL,
    link       VARCHAR(255),
    is_read    TINYINT(1)   DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Queries
CREATE TABLE IF NOT EXISTS queries (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    thread_id  VARCHAR(36)  NOT NULL,
    student_id INT          NOT NULL,
    faculty_id INT,
    course_id  INT,
    subject    VARCHAR(200) NOT NULL,
    body       TEXT         NOT NULL,
    reply      TEXT,
    replied_at TIMESTAMP    NULL,
    status     ENUM('open','replied','closed') DEFAULT 'open',
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (faculty_id) REFERENCES users(id)   ON DELETE SET NULL,
    FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE SET NULL
);

-- Attendance
CREATE TABLE IF NOT EXISTS attendance (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT  NOT NULL,
    course_id  INT  NOT NULL,
    date       DATE NOT NULL,
    status     ENUM('present','absent','late') DEFAULT 'present',
    marked_by  INT  NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_attendance (student_id, course_id, date),
    FOREIGN KEY (student_id) REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (marked_by)  REFERENCES users(id)   ON DELETE CASCADE
);
