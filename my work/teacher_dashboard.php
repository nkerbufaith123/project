<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = getUser();
if ($user['role'] !== 'teacher') {
    header('Location: student_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?></h1>
    <a href="logout.php" class="btn btn-secondary">Logout</a>
    <hr>
    <div class="row">
        <div class="col-md-6">
            <h3>Manage Teachers</h3>
            <a href="manage_teachers.php" class="btn btn-primary btn-sm">Go</a>
        </div>
        <div class="col-md-6">
            <h3>Manage Students</h3>
            <a href="manage_students.php" class="btn btn-primary btn-sm">Go</a>
        </div>
    </div>
    <hr>
    <h3>Attendance</h3>
    <a href="attendance.php" class="btn btn-primary btn-sm">View/Record</a>
</div>
</body>
</html>