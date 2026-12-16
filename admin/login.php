<?php
session_start();
include '../includes/db.php';

if (isset($_SESSION['admin'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM admin WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin'] = true;
        $_SESSION['admin_name'] = $admin['username'];
        $_SESSION['admin_id'] = $admin['id'];
        header('Location: dashboard.php');
        exit();
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
<div class="auth-shell">
    <div class="auth-card" style="max-width:500px; width:100%;">
        <div class="brand-row">
            <div class="brand-badge">🔐</div>
            <div>
                <h2>Admin Login</h2>
                <div class="subtitle">Enter admin username and password to continue.</div>
            </div>
        </div>
        <?php if ($error): ?><div class="error-alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="POST">
            <div class="input-group">
                <label class="label">Username</label>
                <input class="input" type="text" name="username" required autofocus>
            </div>
            <div class="input-group">
                <label class="label">Password</label>
                <input class="input" type="password" name="password" required>
            </div>
            <button class="btn btn-primary full-width" type="submit">Login</button>
        </form>
        <div class="auth-footer"><a href="../index.php">Back to user login</a></div>
    </div>
</div>
</body>
</html>
