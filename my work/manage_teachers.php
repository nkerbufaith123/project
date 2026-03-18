<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = getUser();
if ($user['role'] !== 'teacher') {
    header('Location: student_dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,"teacher")');
    $stmt->execute([$name,$email,$password]);
    header('Location: manage_teachers.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "teacher"');
    $stmt->execute([$id]);
    header('Location: manage_teachers.php');
    exit;
}

$teachers = $pdo->query('SELECT id,name,email FROM users WHERE role = "teacher"')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Teachers</h2>
    <a href="teacher_dashboard.php" class="btn btn-secondary btn-sm">Back</a>
    <hr>
    <form method="POST" class="mb-4">
        <input type="hidden" name="add" value="1">
        <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <button class="btn btn-primary" type="submit">Add Teacher</button>
    </form>
    <table class="table table-bordered">
        <thead><tr><th>Name</th><th>Email</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($teachers as $t): ?>
            <tr>
                <td><?php echo htmlspecialchars($t['name']); ?></td>
                <td><?php echo htmlspecialchars($t['email']); ?></td>
                <td><a href="?delete=<?php echo $t['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove teacher?')">Remove</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>