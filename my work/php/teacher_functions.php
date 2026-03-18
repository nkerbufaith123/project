<?php


require_once 'config.php';

// Check if user is teacher
if (!isLoggedIn() || !hasRole('teacher')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    
    // Get teacher profile
    case 'get_profile':
        getProfile();
        break;
    
    // Get teacher's courses
    case 'get_courses':
        getTeacherCourses();
        break;
    
    // Generate QR code for course
    case 'generate_qr':
        generateQRCode();
        break;
    
    // Get QR code for course
    case 'get_qr':
        getQRCode();
        break;
    
    // Get students in course
    case 'get_students':
        getCourseStudents();
        break;
    
    // Get attendance for course
    case 'get_attendance':
        getCourseAttendance();
        break;
    
    // Mark student as absent
    case 'mark_absent':
        markAbsent();
        break;
    
    // Get attendance statistics
    case 'get_stats':
        getTeacherStats();
        break;
    
    default:
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Get teacher profile
 */
function getProfile() {
    $userId = $_SESSION['user_id'];
    $user = getUserById($userId);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $user]);
}

/**
 * Get teacher's courses
 */
function getTeacherCourses() {
    $userId = $_SESSION['user_id'];
    $courses = getCoursesByTeacher($userId);
    
    // Add attendance stats to each course
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    foreach ($courses as &$course) {
        // Get total students in course
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM course_students WHERE course_id = ?");
        $stmt->execute([$course['id']]);
        $result = $stmt->fetch();
        $course['total_students'] = $result['count'];
        
        // Get today's attendance
        $stmt = $pdo->prepare("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present
        FROM attendance 
        WHERE course_id = ? AND DATE(marked_at) = CURDATE()");
        $stmt->execute([$course['id']]);
        $result = $stmt->fetch();
        $course['today_present'] = $result['present'] ?? 0;
        $course['today_total'] = $result['total'] ?? 0;
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $courses]);
}

/**
 * Generate QR code for course
 */
function generateQRCode() {
    $courseId = intval($_POST['course_id'] ?? 0);
    $teacherId = $_SESSION['user_id'];
    
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid course']);
        return;
    }
    
    // Verify teacher owns this course
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ? AND deleted_at IS NULL");
    $stmt->execute([$courseId, $teacherId]);
    $course = $stmt->fetch();
    
    if (!$course) {
        echo json_encode(['success' => false, 'message' => 'Course not found or not assigned to you']);
        return;
    }
    
    // Deactivate any existing active QR codes for this course
    $stmt = $pdo->prepare("UPDATE qr_codes SET is_active = 0 WHERE course_id = ? AND is_active = 1");
    $stmt->execute([$courseId]);
    
    // Generate unique token
    $token = bin2hex(random_bytes(32));
    $code = 'QR-' . $course['course_code'] . '-' . time();
    $expiresAt = date('Y-m-d H:i:s', strtotime('+' . QR_CODE_VALIDITY . ' minutes'));
    
    // Insert new QR code
    $stmt = $pdo->prepare("INSERT INTO qr_codes (course_id, generated_by, code, token, expires_at) VALUES (?, ?, ?, ?, ?)");
    
    try {
        $stmt->execute([$courseId, $teacherId, $code, $token, $expiresAt]);
        
        $qrId = $pdo->lastInsertId();
        
        // QR data to be encoded
        $qrData = json_encode([
            'qr_id' => $qrId,
            'course_id' => $courseId,
            'course_name' => $course['course_name'],
            'course_code' => $course['course_code'],
            'department' => $course['department_name'] ?? '',
            'teacher_id' => $teacherId,
            'teacher_name' => $_SESSION['user_name'],
            'token' => $token,
            'generated_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expiresAt
        ]);
        
        logActivity($teacherId, 'generate_qr', 'course', $courseId, "Generated QR code for course: " . $course['course_name']);
        
        echo json_encode([
            'success' => true, 
            'message' => 'QR code generated successfully',
            'qr_id' => $qrId,
            'qr_data' => $qrData,
            'expires_at' => $expiresAt,
            'validity_minutes' => QR_CODE_VALIDITY
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error generating QR code: ' . $e->getMessage()]);
    }
}

/**
 * Get existing QR code for course
 */
function getQRCode() {
    $courseId = intval($_GET['course_id'] ?? 0);
    $teacherId = $_SESSION['user_id'];
    
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid course']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get active QR code
    $stmt = $pdo->prepare("SELECT * FROM qr_codes WHERE course_id = ? AND teacher_id = ? AND is_active = 1 AND expires_at > NOW() ORDER BY generated_at DESC LIMIT 1");
    $stmt->execute([$courseId, $teacherId]);
    $qrCode = $stmt->fetch();
    
    if ($qrCode) {
        // Get course info
        $stmt = $pdo->prepare("SELECT c.*, d.name as department_name FROM courses c LEFT JOIN departments d ON c.department_id = d.id WHERE c.id = ?");
        $stmt->execute([$courseId]);
        $course = $stmt->fetch();
        
        $qrData = json_encode([
            'qr_id' => $qrCode['id'],
            'course_id' => $courseId,
            'course_name' => $course['course_name'],
            'course_code' => $course['course_code'],
            'department' => $course['department_name'] ?? '',
            'teacher_id' => $teacherId,
            'teacher_name' => $_SESSION['user_name'],
            'token' => $qrCode['token'],
            'generated_at' => $qrCode['generated_at'],
            'expires_at' => $qrCode['expires_at']
        ]);
        
        // Calculate remaining time
        $expiresAt = new DateTime($qrCode['expires_at']);
        $now = new DateTime();
        $remainingMinutes = $expiresAt->diff($now)->i;
        
        echo json_encode([
            'success' => true,
            'qr_id' => $qrCode['id'],
            'qr_data' => $qrData,
            'expires_at' => $qrCode['expires_at'],
            'remaining_minutes' => $remainingMinutes
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No active QR code found. Please generate one.']);
    }
}

/**
 * Get students in a course
 */
function getCourseStudents() {
    $courseId = intval($_POST['course_id'] ?? 0);
    $teacherId = $_SESSION['user_id'];
    
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid course']);
        return;
    }
    
    // Verify teacher owns this course
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ? AND deleted_at IS NULL");
    $stmt->execute([$courseId, $teacherId]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Course not found or not assigned to you']);
        return;
    }
    
    // Get students with their attendance status for today
    $stmt = $pdo->prepare("SELECT 
        u.id,
        u.full_name,
        u.matricle_number,
        u.email,
        COALESCE(a.status, 'absent') as status,
        a.marked_at
    FROM users u
    INNER JOIN course_students cs ON u.id = cs.student_id
    LEFT JOIN attendance a ON u.id = a.student_id AND a.course_id = ? AND DATE(a.marked_at) = CURDATE()
    WHERE cs.course_id = ? AND u.deleted_at IS NULL
    ORDER BY u.full_name");
    
    $stmt->execute([$courseId, $courseId]);
    $students = $stmt->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $students]);
}

/**
 * Get attendance for course
 */
function getCourseAttendance() {
    $courseId = intval($_POST['course_id'] ?? 0);
    
    if (empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid course']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    $stmt = $pdo->prepare("SELECT a.*, u.full_name as student_name, u.matricle_number, c.course_name 
                          FROM attendance a 
                          INNER JOIN users u ON a.student_id = u.id 
                          INNER JOIN courses c ON a.course_id = c.id 
                          WHERE a.course_id = ? 
                          ORDER BY a.marked_at DESC");
    $stmt->execute([$courseId]);
    $attendance = $stmt->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $attendance]);
}

/**
 * Mark student as absent
 */
function markAbsent() {
    $studentId = intval($_POST['student_id'] ?? 0);
    $courseId = intval($_POST['course_id'] ?? 0);
    
    if (empty($studentId) || empty($courseId)) {
        echo json_encode(['success' => false, 'message' => 'Invalid student or course']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Check if already marked today
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND course_id = ? AND DATE(marked_at) = CURDATE()");
    $stmt->execute([$studentId, $courseId]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Student already marked for today']);
        return;
    }
    
    // Get course to find teacher
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$courseId, $_SESSION['user_id']]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Course not found or not assigned to you']);
        return;
    }
    
    // Create attendance record
    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, course_id, qr_code_id, status) VALUES (?, ?, 0, 'absent')");
    
    try {
        $stmt->execute([$studentId, $courseId]);
        
        // Get student name for log
        $student = getUserById($studentId);
        logActivity($_SESSION['user_id'], 'mark_absent', 'student', $studentId, "Marked student as absent: " . $student['full_name']);
        
        echo json_encode(['success' => true, 'message' => 'Student marked as absent']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error marking absent: ' . $e->getMessage()]);
    }
}

/**
 * Get teacher statistics
 */
function getTeacherStats() {
    $teacherId = $_SESSION['user_id'];
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get total students in school
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student' AND deleted_at IS NULL");
    $result = $stmt->fetch();
    $stats['total_students_school'] = $result['count'];
    
    // Get total staff/teachers in school
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher' AND deleted_at IS NULL");
    $result = $stmt->fetch();
    $stats['total_staff_school'] = $result['count'];
    
    // Get courses count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE teacher_id = ? AND deleted_at IS NULL");
    $stmt->execute([$teacherId]);
    $result = $stmt->fetch();
    $stats['total_courses'] = $result['count'];
    
    // Get total students across all courses taught by this teacher
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT cs.student_id) as count 
                         FROM course_students cs 
                         INNER JOIN courses c ON cs.course_id = c.id 
                         WHERE c.teacher_id = ?");
    $stmt->execute([$teacherId]);
    $result = $stmt->fetch();
    $stats['total_students'] = $result['count'];
    
    // Get today's attendance for all courses taught by this teacher
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent,
        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late
    FROM attendance a
    INNER JOIN courses c ON a.course_id = c.id
    WHERE c.teacher_id = ? AND DATE(a.marked_at) = CURDATE()");
    $stmt->execute([$teacherId]);
    $result = $stmt->fetch();
    $stats['today_present'] = $result['present'] ?? 0;
    $stats['today_absent'] = $result['absent'] ?? 0;
    $stats['today_late'] = $result['late'] ?? 0;
    $stats['today_total'] = $result['total'] ?? 0;
    
    // Get today's attendance per course
    $stmt = $pdo->prepare("SELECT 
        c.id as course_id,
        c.course_name,
        c.course_code,
        COUNT(a.id) as total_students,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count
    FROM courses c
    LEFT JOIN attendance a ON c.id = a.course_id AND DATE(a.marked_at) = CURDATE()
    WHERE c.teacher_id = ? AND c.deleted_at IS NULL
    GROUP BY c.id");
    $stmt->execute([$teacherId]);
    $stats['courses_today'] = $stmt->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $stats]);
}
