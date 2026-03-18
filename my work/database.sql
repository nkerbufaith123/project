-- ============================================
-- Smart Attendance System Database
-- MySQL Database File
-- IT School QR Attendance System
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS `smart_attendance` 
    CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE `smart_attendance`;

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    `department` VARCHAR(255) DEFAULT NULL,
    `matricle_number` VARCHAR(50) DEFAULT NULL,
    `employee_id` VARCHAR(50) DEFAULT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- DEPARTMENTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `departments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL UNIQUE,
    `code` VARCHAR(20) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- COURSES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `courses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `course_name` VARCHAR(255) NOT NULL,
    `course_code` VARCHAR(20) NOT NULL,
    `department_id` INT DEFAULT NULL,
    `teacher_id` INT DEFAULT NULL,
    `credits` INT DEFAULT 3,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- COURSE_STUDENTS TABLE (Enrollments)
-- ============================================
CREATE TABLE IF NOT EXISTS `course_students` (
    `course_id` INT NOT NULL,
    `student_id` INT NOT NULL,
    `enrolled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`course_id`, `student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- QR_CODES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `qr_codes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `course_id` INT NOT NULL,
    `code` VARCHAR(100) NOT NULL UNIQUE,
    `token` VARCHAR(100) DEFAULT NULL,
    `generated_by` INT NOT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `used` TINYINT(1) DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- ATTENDANCE TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `attendance` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `course_id` INT NOT NULL,
    `qr_code_id` INT DEFAULT NULL,
    `status` ENUM('present', 'absent', 'late', 'excused') DEFAULT 'present',
    `marked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- ACTIVITY_LOG TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `activity_log` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `action` VARCHAR(50) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- DEFAULT DEPARTMENTS (IT School Courses)
-- ============================================
INSERT INTO `departments` (`name`, `code`) VALUES 
('Information Technology', 'IT'),
('Computer Science', 'CS'),
('Software Engineering', 'SE'),
('Network Administration', 'NET'),
('Cyber Security', 'SEC'),
('Data Science', 'DS'),
('Artificial Intelligence', 'AI'),
('Web Development', 'WEB'),
('Mobile App Development', 'MOB'),
('Database Management', 'DB');

-- ============================================
-- DEFAULT ADMIN USER
-- Password: admin123
-- ============================================
INSERT INTO `users` (`full_name`, `email`, `password`, `role`, `department`) VALUES 
('Administrator', 'admin@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administration');

-- ============================================
-- SAMPLE TEACHERS (IT Teachers)
-- Password: password123
-- ============================================
INSERT INTO `users` (`full_name`, `email`, `password`, `role`, `department`, `employee_id`) VALUES 
('Dr. Alice Williams', 'alice@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Information Technology', 'EMP001'),
('Prof. Bob Davis', 'bob@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Cyber Security', 'EMP002'),
('Dr. Carol Miller', 'carol@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Web Development', 'EMP003'),
('Mr. David Johnson', 'david@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Computer Science', 'EMP004'),
('Ms. Emma Wilson', 'emma@teacher.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'teacher', 'Network Administration', 'EMP005');

-- ============================================
-- SAMPLE COURSES (IT School)
-- ============================================
INSERT INTO `courses` (`course_name`, `course_code`, `department_id`, `teacher_id`) VALUES 
('Introduction to Programming', 'IT101', 1, 2),
('Web Development Basics', 'WEB101', 8, 4),
('Database Systems', 'DB101', 10, 2),
('Network Security Fundamentals', 'SEC101', 5, 3),
('Data Structures & Algorithms', 'CS201', 2, 2),
('Mobile App Development', 'MOB201', 9, 4),
('Artificial Intelligence Basics', 'AI301', 7, 2),
('Cloud Computing', 'NET301', 4, 5),
('Python Programming', 'IT102', 1, 2),
('Cyber Security Essentials', 'SEC102', 5, 3),
('Full Stack Development', 'WEB201', 8, 4),
('Machine Learning', 'AI201', 7, 2);

-- ============================================
-- SAMPLE STUDENTS (IT Students)
-- Password: password123
-- ============================================
INSERT INTO `users` (`full_name`, `email`, `password`, `role`, `department`, `matricle_number`) VALUES 
('John Smith', 'john@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Information Technology', 'IT2024001'),
('Sarah Johnson', 'sarah@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Computer Science', 'CS2024002'),
('Mike Brown', 'mike@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Cyber Security', 'SEC2024003'),
('Emily Davis', 'emily@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Information Technology', 'IT2024004'),
('David Wilson', 'david@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Web Development', 'WEB2024005'),
('Jessica Taylor', 'jessica@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Network Administration', 'NET2024006'),
('Christopher Lee', 'chris@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Artificial Intelligence', 'AI2024007'),
('Amanda Martinez', 'amanda@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Database Management', 'DB2024008'),
('Kevin Anderson', 'kevin@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Software Engineering', 'SE2024009'),
('Rachel Thomas', 'rachel@student.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'Information Technology', 'IT2024010');

-- ============================================
-- COURSE ENROLLMENTS (Students enrolled in courses)
-- ============================================
-- John Smith (ID 7) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (1, 7), (2, 7), (3, 7), (9, 7);

-- Sarah Johnson (ID 8) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (1, 8), (5, 8), (6, 8), (11, 8);

-- Mike Brown (ID 9) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (4, 9), (10, 9), (8, 9);

-- Emily Davis (ID 10) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (1, 10), (2, 10), (9, 10), (11, 10);

-- David Wilson (ID 11) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (2, 11), (11, 11), (12, 11);

-- Jessica Taylor (ID 12) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (8, 12), (4, 12);

-- Christopher Lee (ID 13) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (7, 13), (12, 13), (5, 13);

-- Amanda Martinez (ID 14) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (3, 14), (1, 14);

-- Kevin Anderson (ID 15) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (5, 15), (7, 15), (6, 15);

-- Rachel Thomas (ID 16) enrollments
INSERT INTO `course_students` (`course_id`, `student_id`) VALUES (1, 16), (9, 16), (3, 16), (10, 16);
