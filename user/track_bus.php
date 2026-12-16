<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Track Bus</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="container">
    <div class="topnav"><div class="brand"><div class="brand-mark">📍</div><div><strong>Track Bus</strong><div class="muted">This page is reserved for future live tracking.</div></div></div><div class="nav-links"><a class="nav-pill" href="dashboard.php">Dashboard</a><a class="nav-pill active" href="track_bus.php">Track Bus</a></div></div>
    <div class="status-card" style="max-width:680px; margin:0 auto; text-align:center;">
        <h1>Tracking Not Available Yet</h1>
        <p class="muted">Live GPS tracking is not connected in this version.</p>
        <div class="inline-actions" style="justify-content:center; margin-top:12px;">
            <a class="btn" href="dashboard.php">Back to Dashboard</a>
            <a class="btn btn-secondary" href="book_ticket.php">Book Ticket</a>
        </div>
    </div>
</div>
</body>
</html>
