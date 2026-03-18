<?php
/**
 * Student Functions Handler
 * QR Attendance System
 * Handles all student operations
 */

require_once 'config.php';

// Check if user is student
if (!isLoggedIn() || !hasRole('student')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    
    // Get student profile
    case 'get_profile':
        getProfile();
        break;
    
    // Get student's courses
    case 'get_courses':
        getStudentCourses();
        break;
    
    // Scan QR code and mark attendance
    case 'scan_qr':
        scanQRCode();
        break;
    
    // Get attendance history
    case 'get_attendance':
        getAttendanceHistory();
        break;
    
    // Validate QR code
    case 'validate_qr':
        validateQRCode();
        break;
    
    // Get student statistics
    case 'get_stats':
        getStudentStats();
        break;
    
    default:
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Get student profile
 */
function getProfile() {
    $userId = $_SESSION['user_id'];
    $user = getUserById($userId);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $user]);
}

/**
 * Get student's courses
 */
function getStudentCourses() {
    $userId = $_SESSION['user_id'];
    $courses = getCoursesByStudent($userId);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $courses]);
}

/**
 * Scan QR code and mark attendance
 */
function scanQRCode() {
    $qrData = $_POST['qr_data'] ?? '';
    $studentId = $_SESSION['user_id'];
    
    if (empty($qrData)) {
        echo json_encode(['success' => false, 'message' => 'No QR code data provided']);
        return;
    }
    
    // Decode QR data
    $data = json_decode($qrData, true);
    
    if (!$data || !isset($data['qr_id']) || !isset($data['token'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code format']);
        return;
    }
    
    $qrId = intval($data['qr_id']);
    $token = $data['token'];
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get QR code from database
    $stmt = $pdo->prepare("SELECT * FROM qr_codes WHERE id = ? AND token = ? AND is_active = 1");
    $stmt->execute([$qrId, $token]);
    $qrCode = $stmt->fetch();
    
    if (!$qrCode) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code']);
        return;
    }
    
    // Check if QR code has expired
    if (strtotime($qrCode['expires_at']) < time()) {
        echo json_encode(['success' => false, 'message' => 'QR code has expired. Please ask your lecturer for a new one.']);
        return;
    }
    
    // Check if student is enrolled in this course
    $stmt = $pdo->prepare("SELECT * FROM course_students WHERE student_id = ? AND course_id = ?");
    $stmt->execute([$studentId, $qrCode['course_id']]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You are not enrolled in this course']);
        return;
    }
    
    // Check if already marked attendance today
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND course_id = ? AND DATE(marked_at) = CURDATE()");
    $stmt->execute([$studentId, $qrCode['course_id']]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already marked attendance for this course today']);
        return;
    }
    
    // Mark attendance as present
    $stmt = $pdo->prepare("INSERT INTO attendance (student_id, course_id, qr_code_id, status) VALUES (?, ?, ?, 'present')");
    
    try {
        $stmt->execute([$studentId, $qrCode['course_id'], $qrId]);
        
        // Get course details for response
        $stmt = $pdo->prepare("SELECT c.*, d.name as department_name FROM courses c LEFT JOIN departments d ON c.department_id = d.id WHERE c.id = ?");
        $stmt->execute([$qrCode['course_id']]);
        $course = $stmt->fetch();
        
        // Get student details
        $student = getUserById($studentId);
        
        // Log the activity
        logActivity($studentId, 'mark_present', 'attendance', $pdo->lastInsertId(), "Marked present for course: " . $course['course_name']);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Attendance marked successfully!',
            'data' => [
                'course_name' => $course['course_name'],
                'course_code' => $course['course_code'],
                'department' => $course['department_name'] ?? '',
                'student_name' => $student['full_name'],
                'matricle_number' => $student['matricle_number'],
                'status' => 'present',
                'date' => date('Y-m-d'),
                'time' => date('H:i:s'),
                'date_time' => date('Y-m-d H:i:s')
            ]
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error marking attendance: ' . $e->getMessage()]);
    }
}

/**
 * Validate QR code (check if it's valid before marking attendance)
 */
function validateQRCode() {
    $qrData = $_GET['qr_data'] ?? '';
    $studentId = $_SESSION['user_id'];
    
    if (empty($qrData)) {
        echo json_encode(['success' => false, 'message' => 'No QR code data provided']);
        return;
    }
    
    // Decode QR data
    $data = json_decode($qrData, true);
    
    if (!$data || !isset($data['qr_id']) || !isset($data['token'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code format']);
        return;
    }
    
    $qrId = intval($data['qr_id']);
    $token = $data['token'];
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get QR code from database
    $stmt = $pdo->prepare("SELECT * FROM qr_codes WHERE id = ? AND token = ? AND is_active = 1");
    $stmt->execute([$qrId, $token]);
    $qrCode = $stmt->fetch();
    
    if (!$qrCode) {
        echo json_encode(['success' => false, 'message' => 'Invalid QR code']);
        return;
    }
    
    // Check if QR code has expired
    if (strtotime($qrCode['expires_at']) < time()) {
        echo json_encode(['success' => false, 'message' => 'QR code has expired', 'expired' => true]);
        return;
    }
    
    // Check if student is enrolled in this course
    $stmt = $pdo->prepare("SELECT * FROM course_students WHERE student_id = ? AND course_id = ?");
    $stmt->execute([$studentId, $qrCode['course_id']]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You are not enrolled in this course']);
        return;
    }
    
    // Check if already marked attendance today
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND course_id = ? AND DATE(marked_at) = CURDATE()");
    $stmt->execute([$studentId, $qrCode['course_id']]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already marked attendance for this course today', 'already_marked' => true]);
        return;
    }
    
    // Get course details
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$qrCode['course_id']]);
    $course = $stmt->fetch();
    
    // Calculate remaining time
    $expiresAt = new DateTime($qrCode['expires_at']);
    $now = new DateTime();
    $remainingMinutes = $expiresAt->diff($now)->i;
    
    echo json_encode([
        'success' => true,
        'message' => 'QR code is valid',
        'course' => [
            'id' => $course['id'],
            'name' => $course['course_name'],
            'code' => $course['course_code']
        ],
        'expires_at' => $qrCode['expires_at'],
        'remaining_minutes' => $remainingMinutes
    ]);
}

/**
 * Get attendance history
 */
function getAttendanceHistory() {
    $studentId = $_SESSION['user_id'];
    $attendance = getStudentAttendance($studentId);
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $attendance]);
}

/**
 * Get student statistics
 */
function getStudentStats() {
    $studentId = $_SESSION['user_id'];
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get total courses enrolled
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM course_students WHERE student_id = ?");
    $stmt->execute([$studentId]);
    $result = $stmt->fetch();
    $stats['total_courses'] = $result['count'];
    
    // Get total attendance records
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE student_id = ?");
    $stmt->execute([$studentId]);
    $result = $stmt->fetch();
    $stats['total_records'] = $result['count'];
    
    // Get present count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE student_id = ? AND status = 'present'");
    $stmt->execute([$studentId]);
    $result = $stmt->fetch();
    $stats['present_count'] = $result['count'];
    
    // Get absent count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM attendance WHERE student_id = ? AND status = 'absent'");
    $stmt->execute([$studentId]);
    $result = $stmt->fetch();
    $stats['absent_count'] = $result['count'];
    
    // Calculate attendance percentage
    $stats['attendance_percentage'] = $stats['total_records'] > 0 
        ? round(($stats['present_count'] / $stats['total_records']) * 100) 
        : 0;
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $stats]);
}
