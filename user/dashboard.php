<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
include '../includes/db.php';
$stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ?'); $stmt->execute([$_SESSION['user_id']]); $bookingCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'Confirmed'"); $stmt->execute([$_SESSION['user_id']]); $activeCount = (int)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND payment_status = 'Paid'"); $stmt->execute([$_SESSION['user_id']]); $paidCount = (int)$stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>User Dashboard</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="container">
    <div class="topnav">
        <div class="brand"><div class="brand-mark">🏠</div><div><strong>User Dashboard</strong><div class="muted">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></div></div></div>
        <div class="nav-links">
            <a class="nav-pill active" href="dashboard.php">Dashboard</a>
            <a class="nav-pill" href="book_ticket.php">Book Ticket</a>
            <a class="nav-pill" href="my_bookings.php">My Bookings</a>
            <a class="nav-pill" href="track_bus.php">Track Bus</a>
            <a class="nav-pill" href="logout.php">Logout</a>
        </div>
    </div>

    <div class="card">
        <h1>User Dashboard</h1>
        <p class="muted">Use the options below to search buses, manage bookings, and download tickets.</p>
    </div>

    <div class="form-grid">
        <div class="metric-card"><h3>Total Bookings</h3><p><?php echo $bookingCount; ?></p></div>
        <div class="metric-card"><h3>Confirmed Bookings</h3><p><?php echo $activeCount; ?></p></div>
        <div class="metric-card"><h3>Paid Bookings</h3><p><?php echo $paidCount; ?></p></div>
    </div>

    <div class="card">
        <div class="inline-actions">
            <a class="btn" href="book_ticket.php">Book Ticket</a>
            <a class="btn btn-secondary" href="my_bookings.php">My Bookings</a>
            <a class="btn btn-secondary" href="track_bus.php">Track Bus</a>
        </div>
    </div>
</div>
</body>
</html>
