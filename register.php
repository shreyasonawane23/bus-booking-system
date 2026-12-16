<?php
session_start();
include 'includes/db.php';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $phone, $hash]);
            $success = 'Registration successful. You can login now.';
        } catch (PDOException $e) {
            $error = 'Email already exists or the data is invalid.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="topnav">
        <div class="brand">
            <div class="brand-mark">👤</div>
            <div>
                <strong>Create Account</strong>
                <div class="muted">Register once to book tickets and manage your trips.</div>
            </div>
        </div>
        <div class="nav-links">
            <a class="nav-pill" href="index.php">Back to Login</a>
        </div>
    </div>

    <div class="card" style="max-width:560px; margin:0 auto;">
        <?php if ($error): ?><div class="empty-state text-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="empty-state text-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <form method="POST">
            <div class="input-group"><label>Full Name</label><input type="text" name="name" required></div>
            <div class="input-group"><label>Email Address</label><input type="email" name="email" required></div>
            <div class="input-group"><label>Phone Number</label><input type="text" name="phone" required></div>
            <div class="input-group"><label>Password</label><input type="password" name="password" required></div>
            <button type="submit" class="full-width">Create Account</button>
        </form>
    </div>
</div>
</body>
</html>
