<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = getUser();
if ($user['role'] !== 'student') {
    header('Location: teacher_dashboard.php');
    exit;
}

// determine attendance flag
$stmt = $pdo->prepare('SELECT present FROM attendance WHERE student_id = ?');
$stmt->execute([$user['id']]);
$att = $stmt->fetch();
$present = $att ? $att['present'] : null;

// handle toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flag = isset($_POST['present']) ? 1 : 0;
    if ($att) {
        $upd = $pdo->prepare('UPDATE attendance SET present = ? WHERE student_id = ?');
        $upd->execute([$flag, $user['id']]);
    } else {
        $ins = $pdo->prepare('INSERT INTO attendance (student_id, present) VALUES (?,?)');
        $ins->execute([$user['id'], $flag]);
    }
    header('Location: student_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?></h1>
    <a href="logout.php" class="btn btn-secondary">Logout</a>
    <hr>
    <h3>Your Attendance</h3>
    <form method="POST">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="present" id="present" <?php echo $present ? 'checked' : ''; ?> />
            <label class="form-check-label" for="present">Present</label>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Update</button>
    </form>
    <hr>
    <div class="qr-code">
        <h3>Your QR Code</h3>
        <img src="qr.php?id=<?php echo $user['id']; ?>" alt="QR Code" class="img-fluid" />
    </div>
</div>
</body>
</html>