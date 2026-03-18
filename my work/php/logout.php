<?php
/**
 * Logout Handler
 * QR Attendance System
 * Handles user logout
 */

require_once 'config.php';

startSession();

// Log the logout activity
if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', 'user', $_SESSION['user_id'], 'User logged out');
}

// Destroy session
session_unset();
session_destroy();

// Redirect to login or home
$redirect = $_GET['redirect'] ?? 'index.html';
redirect($redirect);
