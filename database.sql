-- ============================================================
-- Online Leave Application System - Database Schema
-- Database: leave_system
-- ============================================================

CREATE DATABASE IF NOT EXISTS leave_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE leave_system;

-- ============================================================
-- Table: students
-- ============================================================
CREATE TABLE IF NOT EXISTS students (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100)        NOT NULL,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    password        VARCHAR(255)        NOT NULL,
    department      VARCHAR(100)        NOT NULL,
    total_classes   INT                 NOT NULL DEFAULT 0,
    classes_attended INT               NOT NULL DEFAULT 0,
    created_at      TIMESTAMP           DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Table: teachers
-- ============================================================
CREATE TABLE IF NOT EXISTS teachers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL UNIQUE,
    password    VARCHAR(255)    NOT NULL,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Table: leaves
-- ============================================================
CREATE TABLE IF NOT EXISTS leaves (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    student_id      INT             NOT NULL,
    leave_type      ENUM('normal','emergency') NOT NULL DEFAULT 'normal',
    from_date       DATE            NOT NULL,
    to_date         DATE            NOT NULL,
    reason          TEXT            NOT NULL,
    document_path   VARCHAR(300)    DEFAULT NULL,
    status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    teacher_id      INT             DEFAULT NULL,
    teacher_remark  TEXT            DEFAULT NULL,
    applied_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_leave_student  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_leave_teacher  FOREIGN KEY (teacher_id) REFERENCES teachers(id)  ON DELETE SET NULL,
    INDEX idx_student_id (student_id),
    INDEX idx_status     (status)
) ENGINE=InnoDB;

-- ============================================================
-- Table: attendance
-- ============================================================
CREATE TABLE IF NOT EXISTS attendance (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    student_id  INT         NOT NULL,
    date        DATE        NOT NULL,
    status      ENUM('present','absent','leave') NOT NULL DEFAULT 'absent',
    marked_by   INT         DEFAULT NULL,           -- teacher_id
    created_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY unique_student_date (student_id, date),
    CONSTRAINT fk_att_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_att_teacher FOREIGN KEY (marked_by)  REFERENCES teachers(id)  ON DELETE SET NULL,
    INDEX idx_att_student (student_id),
    INDEX idx_att_date    (date)
) ENGINE=InnoDB;

-- ============================================================
-- Seed Data: Default Admin Teacher
-- Password: teacher123  (hashed below)
-- ============================================================
INSERT INTO teachers (name, email, password) VALUES
('Prof. Admin', 'teacher@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- ^ This is bcrypt hash of "password" (Laravel default). Replace with your own.

-- ============================================================
-- Seed Data: Sample Students (password: student123)
-- ============================================================
INSERT INTO students (name, email, password, department, total_classes, classes_attended) VALUES
('Rahul Sharma',    'rahul@student.com',   '$2y$10$TKh8H1.PFbuSpgzuy1T1.uL2Xn8yJ1X5OO1J8QyqXRf.Xl41YqeK', 'Computer Science', 40, 32),
('Priya Patel',     'priya@student.com',   '$2y$10$TKh8H1.PFbuSpgzuy1T1.uL2Xn8yJ1X5OO1J8QyqXRf.Xl41YqeK', 'Electronics',      40, 28),
('Amit Kumar',      'amit@student.com',    '$2y$10$TKh8H1.PFbuSpgzuy1T1.uL2Xn8yJ1X5OO1J8QyqXRf.Xl41YqeK', 'Mechanical',       40, 20);
-- ^ Password for all sample students: student123

-- ============================================================
-- Seed Data: Sample Attendance Records
-- ============================================================
INSERT INTO attendance (student_id, date, status) VALUES
(1, CURDATE() - INTERVAL 3 DAY, 'present'),
(1, CURDATE() - INTERVAL 2 DAY, 'present'),
(1, CURDATE() - INTERVAL 1 DAY, 'absent'),
(2, CURDATE() - INTERVAL 3 DAY, 'present'),
(2, CURDATE() - INTERVAL 2 DAY, 'absent'),
(2, CURDATE() - INTERVAL 1 DAY, 'present');
