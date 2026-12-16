<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
include '../includes/db.php';
$buses = [];
$searched = false;
if (isset($_POST['search'])) {
    $searched = true;
    $source = trim($_POST['source'] ?? '');
    $dest = trim($_POST['destination'] ?? '');
    $date = $_POST['date'] ?? '';
    $stmt = $pdo->prepare(
        "SELECT s.*, r.source, r.destination, b.bus_no, b.type, o.name AS operator
         FROM schedules s
         JOIN routes r ON s.route_id = r.id
         JOIN buses b ON s.bus_id = b.id
         JOIN operators o ON b.operator_id = o.id
         WHERE LOWER(r.source) = LOWER(?)
           AND LOWER(r.destination) = LOWER(?)
           AND s.travel_date = ?
           AND s.available_seats > 0
         ORDER BY s.departure_time ASC"
    );
    $stmt->execute([$source, $dest, $date]);
    $buses = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Book Ticket</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="container">
    <div class="topnav">
        <div class="brand"><div class="brand-mark">🔎</div><div><strong>Book Ticket</strong><div class="muted">Search buses by route and travel date.</div></div></div>
        <div class="nav-links"><a class="nav-pill" href="dashboard.php">Dashboard</a><a class="nav-pill active" href="book_ticket.php">Book Ticket</a><a class="nav-pill" href="my_bookings.php">My Bookings</a></div>
    </div>

    <div class="card">
        <form method="POST" class="form-grid">
            <div><label>From</label><input type="text" name="source" placeholder="Mumbai" required></div>
            <div><label>To</label><input type="text" name="destination" placeholder="Pune" required></div>
            <div><label>Travel Date</label><input type="date" name="date" required></div>
            <div style="align-self:end;"><button type="submit" name="search" class="full-width">Search Buses</button></div>
        </form>
    </div>

    <?php if ($searched): ?>
        <?php if ($buses): ?>
            <?php foreach ($buses as $bus): ?>
                <div class="bus-card">
                    <h3><?php echo htmlspecialchars($bus['source']); ?> → <?php echo htmlspecialchars($bus['destination']); ?></h3>
                    <p><strong>Bus:</strong> <?php echo htmlspecialchars($bus['bus_no']); ?></p>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars($bus['type']); ?></p>
                    <p><strong>Operator:</strong> <?php echo htmlspecialchars($bus['operator']); ?></p>
                    <p><strong>Time:</strong> <?php echo htmlspecialchars(substr($bus['departure_time'],0,5)); ?> - <?php echo htmlspecialchars(substr($bus['arrival_time'],0,5)); ?></p>
                    <p><strong>Available Seats:</strong> <?php echo (int) $bus['available_seats']; ?></p>
                    <p><strong>Fare:</strong> ₹<?php echo htmlspecialchars((string)$bus['fare']); ?></p>
                    <a class="btn" href="confirm_booking.php?schedule_id=<?php echo (int) $bus['id']; ?>">Choose Seats</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">No buses found for the selected route and date.</div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
