<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = getUser();

// teacher view full attendance; student view own handled in student_dashboard
if ($user['role'] === 'teacher') {
    // handle update post
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['attendance'])) {
        foreach ($_POST['attendance'] as $student_id => $present) {
            $student_id = (int)$student_id;
            $flag = $present == '1' ? 1 : 0;
            $stmt = $pdo->prepare('SELECT * FROM attendance WHERE student_id = ?');
            $stmt->execute([$student_id]);
            if ($stmt->fetch()) {
                $upd = $pdo->prepare('UPDATE attendance SET present = ? WHERE student_id = ?');
                $upd->execute([$flag, $student_id]);
            } else {
                $ins = $pdo->prepare('INSERT INTO attendance (student_id, present) VALUES (?,?)');
                $ins->execute([$student_id, $flag]);
            }
        }
        header('Location: attendance.php');
        exit;
    }
    $students = $pdo->query('SELECT u.id,u.name,a.present FROM users u LEFT JOIN attendance a ON u.id=a.student_id WHERE u.role="student"')->fetchAll();
} else {
    header('Location: student_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Attendance</h2>
    <a href="teacher_dashboard.php" class="btn btn-secondary btn-sm">Back</a>
    <hr>
    <form method="POST">
        <table class="table table-bordered">
            <thead><tr><th>Student</th><th>Present</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr>
                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                    <td>
                        <input type="checkbox" name="attendance[<?php echo $s['id']; ?>]" value="1" <?php echo $s['present'] ? 'checked' : ''; ?> />
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
</div>
</body>
</html>