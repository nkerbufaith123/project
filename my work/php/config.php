<?php
/**
 * Database Configuration
 * Smart Attendance System
 * Auto-creates database on first access
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'smart_attendance');
define('DB_USER', 'root');
define('DB_PASS', '');
define('CHARSET', 'utf8mb4');

// Session settings
define('SESSION_NAME', 'SMART_ATTENDANCE_SESSION');
define('SESSION_LIFETIME', 86400);

// QR Code validity in minutes
define('QR_CODE_VALIDITY', 10);

// Timezone
date_default_timezone_set('Africa/Douala');

/**
 * Auto-install database and tables
 */
function installDatabase() {
    static $installed = false;
    
    if ($installed) return;
    
    try {
        // Connect to MySQL server
        $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        
        // Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . DB_NAME . "`");
        
        // Create users table
        $pdo->exec("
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create departments table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `departments` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(255) NOT NULL UNIQUE,
                `code` VARCHAR(20) DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create courses table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `courses` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `course_name` VARCHAR(255) NOT NULL,
                `course_code` VARCHAR(20) NOT NULL,
                `department_id` INT DEFAULT NULL,
                `teacher_id` INT DEFAULT NULL,
                `credits` INT DEFAULT 3,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `deleted_at` TIMESTAMP NULL DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create course_students table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `course_students` (
                `course_id` INT NOT NULL,
                `student_id` INT NOT NULL,
                `enrolled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`course_id`, `student_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create qr_codes table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `qr_codes` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `course_id` INT NOT NULL,
                `code` VARCHAR(100) NOT NULL UNIQUE,
                `token` VARCHAR(100) DEFAULT NULL,
                `generated_by` INT NOT NULL,
                `expires_at` TIMESTAMP NOT NULL,
                `used` TINYINT(1) DEFAULT 0,
                `is_active` TINYINT(1) DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create attendance table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `attendance` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `student_id` INT NOT NULL,
                `course_id` INT NOT NULL,
                `qr_code_id` INT DEFAULT NULL,
                `status` ENUM('present', 'absent', 'late', 'excused') DEFAULT 'present',
                `marked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Create activity_log table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `activity_log` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `user_id` INT NOT NULL,
                `action` VARCHAR(50) NOT NULL,
                `description` TEXT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Insert default departments
        $departments = [
            ['name' => 'Information Technology', 'code' => 'IT'],
            ['name' => 'Computer Science', 'code' => 'CS'],
            ['name' => 'Software Engineering', 'code' => 'SE'],
            ['name' => 'Network Administration', 'code' => 'NET'],
            ['name' => 'Cyber Security', 'code' => 'SEC'],
            ['name' => 'Data Science', 'code' => 'DS'],
            ['name' => 'Artificial Intelligence', 'code' => 'AI'],
            ['name' => 'Web Development', 'code' => 'WEB'],
            ['name' => 'Mobile App Development', 'code' => 'MOB'],
            ['name' => 'Database Management', 'code' => 'DB']
        ];
        
        foreach ($departments as $dept) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO departments (name, code) VALUES (?, ?)");
            $stmt->execute([$dept['name'], $dept['code']]);
        }
        
        // Insert default admin (password: admin123)
        $adminPassword = password_hash('admin123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT IGNORE INTO users (full_name, email, password, role, department) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute(['Administrator', 'admin@school.com', $adminPassword, 'admin', 'Administration']);
        
        // Insert sample IT teachers
        $teacherPassword = password_hash('password123', PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT IGNORE INTO users (full_name, email, password, role, department, employee_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['Dr. Alice Williams', 'alice@teacher.com', $teacherPassword, 'teacher', 'Information Technology', 'EMP001');
        $stmt->execute(['Prof. Bob Davis', 'bob@teacher.com', $teacherPassword, 'teacher', 'Cyber Security', 'EMP002');
        $stmt->execute(['Dr. Carol Miller', 'carol@teacher.com', $teacherPassword, 'teacher', 'Web Development', 'EMP003');
        
        // Get teacher IDs
        $stmt = $pdo->query("SELECT id FROM users WHERE role = 'teacher'");
        $teachers = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Insert IT courses
        $courses = [
            ['course_name' => 'Introduction to Programming', 'course_code' => 'IT101', 'department_id' => 1, 'teacher_id' => $teachers[0] ?? null],
            ['course_name' => 'Web Development Basics', 'course_code' => 'WEB101', 'department_id' => 8, 'teacher_id' => $teachers[2] ?? null],
            ['course_name' => 'Database Systems', 'course_code' => 'DB101', 'department_id' => 10, 'teacher_id' => $teachers[0] ?? null],
            ['course_name' => 'Network Security Fundamentals', 'course_code' => 'SEC101', 'department_id' => 5, 'teacher_id' => $teachers[1] ?? null],
            ['course_name' => 'Data Structures & Algorithms', 'course_code' => 'CS201', 'department_id' => 2, 'teacher_id' => $teachers[0] ?? null],
            ['course_name' => 'Mobile App Development', 'course_code' => 'MOB201', 'department_id' => 9, 'teacher_id' => $teachers[2] ?? null],
            ['course_name' => 'Artificial Intelligence Basics', 'course_code' => 'AI301', 'department_id' => 7, 'teacher_id' => $teachers[0] ?? null],
            ['course_name' => 'Cloud Computing', 'course_code' => 'NET301', 'department_id' => 4, 'teacher_id' => $teachers[1] ?? null]
        ];
        
        foreach ($courses as $course) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO courses (course_name, course_code, department_id, teacher_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$course['course_name'], $course['course_code'], $course['department_id'], $course['teacher_id']]);
        }
        
        // Insert sample IT students
        $stmt = $pdo->prepare("INSERT IGNORE INTO users (full_name, email, password, role, department, matricle_number) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute(['John Smith', 'john@student.com', $teacherPassword, 'student', 'Information Technology', 'IT2024001']);
        $stmt->execute(['Sarah Johnson', 'sarah@student.com', $teacherPassword, 'student', 'Computer Science', 'CS2024002']);
        $stmt->execute(['Mike Brown', 'mike@student.com', $teacherPassword, 'student', 'Cyber Security', 'SEC2024003']);
        $stmt->execute(['Emily Davis', 'emily@student.com', $teacherPassword, 'student', 'Information Technology', 'IT2024004']);
        $stmt->execute(['David Wilson', 'david@student.com', $teacherPassword, 'student', 'Web Development', 'WEB2024005']);
        
        // Enroll students in courses (course_students)
        $stmt = $pdo->query("SELECT id FROM users WHERE role = 'student'");
        $students = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $stmt = $pdo->query("SELECT id FROM courses");
        $courseIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Enroll each student in multiple courses
        foreach ($students as $studentId) {
            // Enroll in 3-5 random courses
            $numCourses = rand(3, min(5, count($courseIds)));
            $selectedCourses = array_rand(array_flip($courseIds), $numCourses);
            if (!is_array($selectedCourses)) $selectedCourses = [$selectedCourses];
            
            foreach ($selectedCourses as $courseId) {
                $stmt = $pdo->prepare("INSERT IGNORE INTO course_students (course_id, student_id) VALUES (?, ?)");
                $stmt->execute([$courseId, $studentId]);
            }
        }
        
        $installed = true;
        
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
    }
}

// Run installation
installDatabase();

/**
 * Database Connection Class
 */
class Database {
    private static $instance = null;
    private $pdo;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Connection Error: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

/**
 * Session functions
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

function hasRole($role) {
    startSession();
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Get current user
 */
function getCurrentUser() {
    startSession();
    if (isset($_SESSION['user_id'])) {
        return $_SESSION;
    }
    return null;
}

/**
 * Sanitize input
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Log activity
 */
function logActivity($userId, $action, $targetType = null, $targetId = null, $description = '') {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Build description if not provided
    if (empty($description) && $targetType && $targetId) {
        $description = "Action: $action, Type: $targetType, ID: $targetId";
    }
    
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, description) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $action, $description]);
}

/**
 * Get all departments
 */
function getDepartments() {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->query("SELECT * FROM departments ORDER BY name");
    return $stmt->fetchAll();
}

/**
 * Count users by role
 */
function countUsersByRole($role) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = ? AND deleted_at IS NULL");
    $stmt->execute([$role]);
    $result = $stmt->fetch();
    return $result['count'];
}

/**
 * Get all teachers
 */
function getAllTeachers() {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'teacher' AND deleted_at IS NULL ORDER BY full_name");
    return $stmt->fetchAll();
}

/**
 * Get all students
 */
function getAllStudents() {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'student' AND deleted_at IS NULL ORDER BY full_name");
    return $stmt->fetchAll();
}

/**
 * Get all courses
 */
function getAllCourses() {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->query("SELECT c.*, d.name as department_name 
                         FROM courses c 
                         LEFT JOIN departments d ON c.department_id = d.id 
                         WHERE c.deleted_at IS NULL 
                         ORDER BY c.course_name");
    return $stmt->fetchAll();
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/**
 * Get courses by teacher
 */
function getCoursesByTeacher($teacherId) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT c.*, d.name as department_name 
                          FROM courses c 
                          LEFT JOIN departments d ON c.department_id = d.id 
                          WHERE c.teacher_id = ? AND c.deleted_at IS NULL 
                          ORDER BY c.course_name");
    $stmt->execute([$teacherId]);
    return $stmt->fetchAll();
}

/**
 * Get courses by student
 */
function getCoursesByStudent($studentId) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT c.*, d.name as department_name
                          FROM courses c 
                          LEFT JOIN departments d ON c.department_id = d.id 
                          INNER JOIN course_students cs ON c.id = cs.course_id
                          WHERE cs.student_id = ? AND c.deleted_at IS NULL 
                          ORDER BY c.course_name");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

/**
 * Get students in course
 */
function getStudentsInCourse($courseId) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT u.*, cs.enrolled_at 
                          FROM users u 
                          INNER JOIN course_students cs ON u.id = cs.student_id 
                          WHERE cs.course_id = ? AND u.deleted_at IS NULL 
                          ORDER BY u.full_name");
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

/**
 * Get course attendance
 */
function getCourseAttendance($courseId) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT a.*, u.full_name as student_name, u.matricle_number, c.course_name 
                          FROM attendance a 
                          INNER JOIN users u ON a.student_id = u.id 
                          INNER JOIN courses c ON a.course_id = c.id 
                          WHERE a.course_id = ? 
                          ORDER BY a.marked_at DESC");
    $stmt->execute([$courseId]);
    return $stmt->fetchAll();
}

/**
 * Get student attendance
 */
function getStudentAttendance($studentId) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT a.*, c.course_name, c.course_code
                          FROM attendance a 
                          INNER JOIN courses c ON a.course_id = c.id 
                          WHERE a.student_id = ? 
                          ORDER BY a.marked_at DESC");
    $stmt->execute([$studentId]);
    return $stmt->fetchAll();
}

/**
 * Get dashboard stats
 */
function getDashboardStats() {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stats = [
        'total_students' => countUsersByRole('student'),
        'total_teachers' => countUsersByRole('teacher'),
        'total_courses' => 0,
        'today_present' => 0,
        'today_absent' => 0,
        'today_late' => 0,
        'today_total' => 0,
        'today_attendance_percentage' => 0,
    ];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM courses WHERE deleted_at IS NULL");
    $result = $stmt->fetch();
    $stats['total_courses'] = $result['count'];
    
    // Get today's attendance details
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_count
    FROM attendance WHERE DATE(marked_at) = CURDATE()");
    $result = $stmt->fetch();
    $stats['today_total'] = $result['total'] ?? 0;
    $stats['today_present'] = $result['present_count'] ?? 0;
    $stats['today_absent'] = $result['absent_count'] ?? 0;
    $stats['today_late'] = $result['late_count'] ?? 0;
    $stats['today_attendance_percentage'] = $stats['today_total'] > 0 ? round(($stats['today_present'] / $stats['today_total']) * 100) : 0;
    
    // Get attendance per course for today
    $stmt = $pdo->query("SELECT 
        c.id as course_id,
        c.course_name,
        c.course_code,
        u.full_name as teacher_name,
        COUNT(a.id) as total_students,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count
    FROM courses c
    LEFT JOIN attendance a ON c.id = a.course_id AND DATE(a.marked_at) = CURDATE()
    LEFT JOIN users u ON c.teacher_id = u.id
    WHERE c.deleted_at IS NULL
    GROUP BY c.id");
    $stats['courses_today'] = $stmt->fetchAll();
    
    return $stats;
}
