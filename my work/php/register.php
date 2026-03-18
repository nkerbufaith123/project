<?php
/**
 * Registration Handler
 * QR Attendance System
 * Handles new user registration
 */

require_once 'config.php';

startSession();

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    $role = $_SESSION['user_role'];
    switch ($role) {
        case 'admin':
            redirect('admin_dashboard.html');
            break;
        case 'teacher':
            redirect('teacher_dashboard.html');
            break;
        case 'student':
            redirect('student_dashboard.html');
            break;
    }
}

$error = '';
$success = '';

// Process registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = sanitize($_POST['role'] ?? 'student');
    $department = sanitize($_POST['department'] ?? '');
    $matricleNumber = sanitize($_POST['matricle_number'] ?? '');
    $employeeId = sanitize($_POST['employee_id'] ?? '');
    
    // Validate inputs
    if (empty($fullName) || empty($email) || empty($password) || empty($confirmPassword) || empty($department)) {
        $error = 'Please fill in all required fields.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!in_array($role, ['admin', 'teacher', 'student'])) {
        $error = 'Invalid role selected.';
    } else {
        // Check if email already exists
        $db = Database::getInstance();
        $pdo = $db->getConnection();
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND deleted_at IS NULL");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            // Check for duplicate matricle/employee ID if provided
            if (!empty($matricleNumber)) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE matricle_number = ? AND deleted_at IS NULL");
                $stmt->execute([$matricleNumber]);
                if ($stmt->fetch()) {
                    $error = 'This matricle number is already registered.';
                }
            }
            
            if (!empty($employeeId)) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE employee_id = ? AND deleted_at IS NULL");
                $stmt->execute([$employeeId]);
                if ($stmt->fetch()) {
                    $error = 'This employee ID is already registered.';
                }
            }
            
            if (empty($error)) {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
                // Insert new user
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, department, matricle_number, employee_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                
                try {
                    $stmt->execute([
                        $fullName,
                        $email,
                        $hashedPassword,
                        $role,
                        $department,
                        $matricleNumber ?: null,
                        $employeeId ?: null
                    ]);
                    
                    $newUserId = $pdo->lastInsertId();
                    
                    // Log the activity
                    logActivity($newUserId, 'register', 'user', $newUserId, 'New user registered');
                    
                    $success = 'Registration successful! You can now login.';
                    
                } catch (PDOException $e) {
                    error_log("Registration Error: " . $e->getMessage());
                    $error = 'An error occurred during registration. Please try again.';
                }
            }
        }
    }
}

// Return JSON response for AJAX requests
if (isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    if ($error) {
        echo json_encode(['success' => false, 'message' => $error]);
    } else {
        echo json_encode(['success' => true, 'message' => $success]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - QR Attendance System</title>
    <link rel="stylesheet" href="css/register.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Open+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <div class="register-header">
                <div class="logo">
                    <i class="fas fa-qrcode"></i>
                </div>
                <h1>Create Account</h1>
                <p>Join QR Attendance System</p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
                <a href="login.html" class="btn-link">Click here to login</a>
            </div>
            <?php endif; ?>
            
            <form id="registerForm" method="POST" action="php/register.php">
                <input type="hidden" name="ajax" value="1">
                
                <div class="form-group">
                    <label for="role">
                        <i class="fas fa-user-tag"></i>
                        Register As
                    </label>
                    <select id="role" name="role" required onchange="toggleRoleFields()">
                        <option value="student">Student</option>
                        <option value="teacher">Teacher/Lecturer</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="full_name">
                        <i class="fas fa-user"></i>
                        Full Name
                    </label>
                    <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i>
                        Email Address
                    </label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>
                
                <!-- Student specific fields -->
                <div id="studentFields" class="role-fields">
                    <div class="form-group">
                        <label for="matricle_number">
                            <i class="fas fa-id-card"></i>
                            Matricle Number
                        </label>
                        <input type="text" id="matricle_number" name="matricle_number" placeholder="Enter matricle number">
                    </div>
                </div>
                
                <!-- Teacher specific fields -->
                <div id="teacherFields" class="role-fields" style="display: none;">
                    <div class="form-group">
                        <label for="employee_id">
                            <i class="fas fa-briefcase"></i>
                            Employee ID
                        </label>
                        <input type="text" id="employee_id" name="employee_id" placeholder="Enter employee ID">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="department">
                        <i class="fas fa-building"></i>
                        Department
                    </label>
                    <select id="department" name="department" required>
                        <option value="">Select Department</option>
                        <option value="Information Technology">Information Technology</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Software Engineering">Software Engineering</option>
                        <option value="Network Administration">Network Administration</option>
                        <option value="Cyber Security">Cyber Security</option>
                        <option value="Data Science">Data Science</option>
                        <option value="Artificial Intelligence">Artificial Intelligence</option>
                        <option value="Web Development">Web Development</option>
                        <option value="Mobile App Development">Mobile App Development</option>
                        <option value="Database Management">Database Management</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Password
                    </label>
                    <div class="password-input">
                        <input type="password" id="password" name="password" placeholder="Create a password" required>
                        <button type="button" class="toggle-password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i>
                        Confirm Password
                    </label>
                    <div class="password-input">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                        <button type="button" class="toggle-password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="form-options">
                    <label class="terms">
                        <input type="checkbox" name="terms" required>
                        <span>I agree to the <a href="#">Terms & Conditions</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn-register">
                    <i class="fas fa-user-plus"></i>
                    Create Account
                </button>
            </form>
            
            <div class="register-footer">
                <p>Already have an account? <a href="login.html">Sign In</a></p>
                <a href="index.html" class="back-home">
                    <i class="fas fa-home"></i>
                    Back to Home
                </a>
            </div>
        </div>
    </div>
    
    <script src="js/register.js"></script>
</body>
</html>
