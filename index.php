<?php
session_start();
include 'includes/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'All fields are required.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            header('Location: user/dashboard.php');
            exit();
        }
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bus Booking System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="topnav">
        <div class="brand">
            <div class="brand-mark">🚌</div>
            <div>
                <strong>Bus Booking System</strong>
                <div class="muted">Simple and easy booking for users and admins.</div>
            </div>
        </div>
        <div class="nav-links">
            <a class="nav-pill" href="register.php">Create Account</a>
            <a class="nav-pill" href="admin/login.php">Admin Login</a>
        </div>
    </div>

    <?php if (isset($_SESSION['user_id'])): ?>
        <div class="card">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h1>
            <p class="muted">You are already logged in.</p>
            <div class="nav-links" style="margin-top:12px;">
                <a class="btn" href="user/dashboard.php">Open Dashboard</a>
                <a class="btn btn-secondary" href="user/logout.php">Logout</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card" style="max-width:520px; margin:0 auto;">
            <div class="eyebrow">User Login</div>
            <h1>Login</h1>
            <p class="muted">Enter your email and password to continue.</p>
            <?php if ($error): ?><div class="empty-state text-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST">
                <div class="input-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="login" class="full-width">Login</button>
            </form>
            <p class="muted" style="margin-top:12px;">New user? <a href="register.php">Create an account</a></p>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
