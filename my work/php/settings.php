<?php
/**
 * Settings Handler
 * QR Attendance System
 * Handles user profile and password updates
 */

require_once 'config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    
    // Update profile
    case 'update_profile':
        updateProfile();
        break;
    
    // Change password
    case 'change_password':
        changePassword();
        break;
    
    // Get current settings
    case 'get_settings':
        getSettings();
        break;
    
    default:
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

/**
 * Update user profile
 */
function updateProfile() {
    $userId = $_SESSION['user_id'];
    $fullName = sanitize($_POST['full_name'] ?? '');
    $department = sanitize($_POST['department'] ?? '');
    
    if (empty($fullName) || empty($department)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Update profile
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, department = ? WHERE id = ?");
    
    try {
        $stmt->execute([$fullName, $department, $userId]);
        
        // Update session
        $_SESSION['user_name'] = $fullName;
        $_SESSION['user_department'] = $department;
        
        logActivity($userId, 'update_profile', 'user', $userId, 'User updated their profile');
        
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating profile: ' . $e->getMessage()]);
    }
}

/**
 * Change password
 */
function changePassword() {
    $userId = $_SESSION['user_id'];
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all password fields']);
        return;
    }
    
    if ($newPassword !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        return;
    }
    
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        return;
    }
    
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get current password hash
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Verify current password
    if (!password_verify($currentPassword, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        return;
    }
    
    // Hash new password
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
    
    // Update password
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    
    try {
        $stmt->execute([$hashedPassword, $userId]);
        
        logActivity($userId, 'change_password', 'user', $userId, 'User changed their password');
        
        echo json_encode(['success' => true, 'message' => 'Password changed successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error changing password: ' . $e->getMessage()]);
    }
}

/**
 * Get current settings
 */
function getSettings() {
    $userId = $_SESSION['user_id'];
    $user = getUserById($userId);
    
    $settings = [
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'department' => $user['department'],
        'matricle_number' => $user['matricle_number'],
        'employee_id' => $user['employee_id'],
        'created_at' => $user['created_at']
    ];
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'data' => $settings]);
}
