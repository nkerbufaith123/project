<?php
/**
 * Admin Functions Handler
 * QR Attendance System
 * Handles all admin operations
 */

require_once 'config.php';

// Check if user is admin
if (!isLoggedIn() || !hasRole('admin')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    
    // Get dashboard statistics
    case 'get_stats':
        getStats();
        break;
    
    // Add new student
    case 'add_student':
        addStudent();
        break;
    
    // Add new teacher
    case 'add_teacher':
        addTeacher();
        break;
    
    // Add new course
    case 'add_course':
        addCourse();
        break;
    
    // Delete user (soft delete)
    case 'delete_user':
        deleteUser();
        break;
    
    // Get all students
    case 'get_students':
        getStudents();
        break;
    
    // Get all teachers
    case 'get_teachers':
        getTeachers();
        break;
    
    // Get all courses
    case 'get_courses':
        getCourses();
        break;
    
    // Get activity logs
    case 'get_activity':
        getActivity();
        break;
    
    // Get recent deletions
    case 'get_deletions':
        getDeletions();
        break;
    
    // Enroll student in course
    case 'enroll_student':
        enrollStudent();
        break;
    
    // Remove student from course
    case 'remove_student':
        removeStudent();
        break;
    
    // Assign teacher to course
    case 'assign_teacher':
        assignTeacher();
        break;
    
    // Get departments
    case 'get_departments':
        getDepartmentsList();
        break;
    
    // Get attendance overview
    case 'get_attendance_overview':
        getAttendanceOverview();
        break;
    
    default:
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Get dashboard statistics
 */
function getStats() {
    $stats = getDashboardStats();
    
    // Get added/removed counts for the current month
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Students added this month
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
    $result = $stmt->fetch();
    $stats['students_added'] = $result['count'];
    
    // Students removed this month
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND deleted_at IS NOT NULL AND MONTH(deleted_at) = MONTH(NOW()) AND YEAR(deleted_at) = YEAR(NOW())");
    $result = $stmt->fetch();
    $stats['students_removed'] = $result['count'];
    
    // Teachers added this month
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher' AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
    $result = $stmt->fetch();
    $stats['teachers_added'] = $result['count'];
    
    // Teachers removed this month
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher' AND deleted_at IS NOT NULL AND MONTH(deleted_at) = MONTH(NOW()) AND YEAR(deleted_at) = YEAR(NOW())");
    $result = $stmt->fetch();
    $stats['teachers_removed'] = $result['count'];
    
    // Get weekly attendance data
    $stmt = $pdo->query("SELECT 
        DAYNAME(a.marked_at) as day,
        COUNT(*) as total,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present
    FROM attendance a 
    WHERE a.marked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DAY(a.marked_at), DAYNAME(a.marked_at)
    ORDER BY DAY(a.marked_at)");
    
    $weeklyData = $stmt->fetchAll();
    $stats['weekly_attendance'] = $weeklyData;
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $stats]);
}

/**
 * Add new student
 */
function addStudent() {
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? 'student123';
    $department = sanitize($_POST['department'] ?? '');
    $matricleNumber = sanitize($_POST['matricle_number'] ?? '');
    
    if (empty($fullName) || empty($email) || empty($department)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        return;
    }
    
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, department, matricle_number) VALUES (?, ?, ?, 'student', ?, ?)");
    
    try {
        $stmt->execute([$fullName, $email, $hashedPassword, $department, $matricleNumber]);
        
        $newId = $pdo->lastInsertId();
        logActivity($_SESSION['user_id'], 'add', 'student', $newId, "Added new student: $fullName");
        
        echo json_encode(['success' => true, 'message' => 'Student added successfully', 'id' => $newId]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding student: ' . $e->getMessage()]);
    }
}

/**
 * Add new teacher
 */
function addTeacher() {
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? 'teacher123';
    $department = sanitize($_POST['department'] ?? '');
    $employeeId = sanitize($_POST['employee_id'] ?? '');
    
    if (empty($fullName) || empty($email) || empty($department)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        return;
    }
    
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, department, employee_id) VALUES (?, ?, ?, 'teacher', ?, ?)");
    
    try {
        $stmt->execute([$fullName, $email, $hashedPassword, $department, $employeeId]);
        
        $newId = $pdo->lastInsertId();
        logActivity($_SESSION['user_id'], 'add', 'teacher', $newId, "Added new teacher: $fullName");
        
        echo json_encode(['success' => true, 'message' => 'Teacher added successfully', 'id' => $newId]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding teacher: ' . $e->getMessage()]);
    }
}

/**
 * Add new course
 */
function addCourse() {
    $courseName = sanitize($_POST['course_name'] ?? '');
    $courseCode = sanitize($_POST['course_code'] ?? '');
    $departmentId = intval($_POST['department_id'] ?? 0);
    $teacherId = intval($_POST['teacher_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    
    if (empty($courseName) || empty($courseCode) || empty($departmentId)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check if course code exists
    $stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND deleted_at IS NULL");
    $stmt->execute([$courseCode]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Course code already exists']);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO courses (course_name, course_code, department_id, teacher_id, description) VALUES (?, ?, ?, ?, ?)");
    
    try {
        $stmt->execute([$courseName, $courseCode, $departmentId, $teacherId ?: null, $description]);
        
        $newId = $pdo->lastInsertId();
        logActivity($_SESSION['user_id'], 'add', 'course', $newId, "Added new course: $courseName");
        
        echo json_encode(['success' => true, 'message' => 'Course added successfully', 'id' => $newId]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding course: ' . $e->getMessage()]);
    }
}

/**
 * Delete user (soft delete)
 */
function deleteUser() {
    $userId = intval($_POST['user_id'] ?? 0);
    $userType = sanitize($_POST['user_type'] ?? '');
    
    if (empty($userId) || empty($userType)) {
        echo json_encode(['success' => false, 'message' => 'Invalid user information']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get user info before deletion
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        return;
    }
    
    // Soft delete
    $stmt = $pdo->prepare("UPDATE users SET deleted_at = NOW() WHERE id = ?");
    
    try {
        $stmt->execute([$userId]);
        
        // Log the deletion
        logActivity($_SESSION['user_id'], 'delete', $userType, $userId, "Deleted $userType: " . $user['full_name']);
        
        echo json_encode(['success' => true, 'message' => ucfirst($userType) . ' deleted successfully', 'user_name' => $user['full_name']]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error deleting user: ' . $e->getMessage()]);
    }
}

/**
 * Get all students
 */
function getStudents() {
    $students = getAllStudents();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $students]);
}

/**
 * Get all teachers
 */
function getTeachers() {
    $teachers = getAllTeachers();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $teachers]);
}

/**
 * Get all courses
 */
function getCourses() {
    $courses = getAllCourses();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $courses]);
}

/**
 * Get activity logs
 */
function getActivity() {
    $logs = getActivityLogs(50);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $logs]);
}

/**
 * Get recent deletions
 */
function getDeletions() {
    $deletions = getRecentDeletions(7);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $deletions]);
}

/**
 * Enroll student in course
 */
function enrollStudent() {
    $studentId = intval($_POST['student_id'] ?? 0);
    $courseId = intval($_POST['course_id'] ?? 0);
    
    if (empty($studentId) || empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid student or course']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check if already enrolled
    $stmt = $pdo->prepare("SELECT id FROM course_students WHERE student_id = ? AND course_id = ?");
    $stmt->execute([$studentId, $courseId]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Student already enrolled in this course']);
        return;
    }
    
    $stmt = $pdo->prepare("INSERT INTO course_students (student_id, course_id) VALUES (?, ?)");
    
    try {
        $stmt->execute([$studentId, $courseId]);
        
        logActivity($_SESSION['user_id'], 'enroll', 'student', $studentId, "Enrolled student in course ID: $courseId");
        
        echo json_encode(['success' => true, 'message' => 'Student enrolled successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error enrolling student: ' . $e->getMessage()]);
    }
}

/**
 * Remove student from course
 */
function removeStudent() {
    $studentId = intval($_POST['student_id'] ?? 0);
    $courseId = intval($_POST['course_id'] ?? 0);
    
    if (empty($studentId) || empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid student or course']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("DELETE FROM course_students WHERE student_id = ? AND course_id = ?");
    
    try {
        $stmt->execute([$studentId, $courseId]);
        
        logActivity($_SESSION['user_id'], 'unenroll', 'student', $studentId, "Removed student from course ID: $courseId");
        
        echo json_encode(['success' => true, 'message' => 'Student removed from course']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error removing student: ' . $e->getMessage()]);
    }
}

/**
 * Assign teacher to course
 */
function assignTeacher() {
    $teacherId = intval($_POST['teacher_id'] ?? 0);
    $courseId = intval($_POST['course_id'] ?? 0);
    
    if (empty($teacherId) || empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid teacher or course']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("UPDATE courses SET teacher_id = ? WHERE id = ?");
    
    try {
        $stmt->execute([$teacherId, $courseId]);
        
        logActivity($_SESSION['user_id'], 'assign', 'course', $courseId, "Assigned teacher ID: $teacherId to course");
        
        echo json_encode(['success' => true, 'message' => 'Teacher assigned to course']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error assigning teacher: ' . $e->getMessage()]);
    }
}

/**
 * Get departments list
 */
function getDepartmentsList() {
    $departments = getDepartments();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $departments]);
}

/**
 * Get attendance overview
 */
function getAttendanceOverview() {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->query("SELECT 
        c.course_name,
        COUNT(DISTINCT cs.student_id) as total_students,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent
    FROM courses c
    LEFT JOIN course_students cs ON c.id = cs.course_id
    LEFT JOIN attendance a ON c.id = a.course_id
    WHERE c.deleted_at IS NULL
    GROUP BY c.id
    ORDER BY c.course_name");
    
    $data = $stmt->fetchAll();
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $data]);
}
