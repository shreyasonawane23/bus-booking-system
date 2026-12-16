<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
include '../includes/db.php';
$stmt = $pdo->prepare(
    "SELECT b.*, s.travel_date, s.departure_time, r.source, r.destination,
            COALESCE(p.status, b.payment_status) AS pay_status, COALESCE(p.amount, 0) AS amount
     FROM bookings b
     JOIN schedules s ON b.schedule_id = s.id
     JOIN routes r ON s.route_id = r.id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.user_id = ?
     ORDER BY b.booking_date DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>My Bookings</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="container">
    <div class="topnav"><div class="brand"><div class="brand-mark">🎫</div><div><strong>My Bookings</strong><div class="muted">View your tickets and payment status.</div></div></div><div class="nav-links"><a class="nav-pill" href="dashboard.php">Dashboard</a><a class="nav-pill" href="book_ticket.php">Book Ticket</a><a class="nav-pill active" href="my_bookings.php">My Bookings</a></div></div>
    <div class="table-card">
        <h2>Your Bookings</h2>
        <?php if (!$bookings): ?>
            <div class="empty-state">No bookings found.</div>
        <?php else: ?>
            <div class="table-wrap"><table><thead><tr><th>PNR</th><th>Route</th><th>Date</th><th>Seats</th><th>Amount</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead><tbody>
            <?php foreach ($bookings as $b): ?><tr>
                <td><?php echo htmlspecialchars($b['pnr']); ?></td>
                <td><?php echo htmlspecialchars($b['source'] . ' → ' . $b['destination']); ?></td>
                <td><?php echo htmlspecialchars($b['travel_date'] . ' ' . substr($b['departure_time'],0,5)); ?></td>
                <td><?php echo htmlspecialchars($b['seat_number']); ?></td>
                <td>₹<?php echo number_format((float) $b['amount'], 2); ?></td>
                <td><span class="badge <?php echo ($b['pay_status'] === 'Paid') ? 'badge-success' : (($b['pay_status'] === 'Pending') ? 'badge-warning' : 'badge-danger'); ?>"><?php echo htmlspecialchars($b['pay_status']); ?></span></td>
                <td><span class="badge <?php echo ($b['status'] !== 'Cancelled') ? 'badge-info' : 'badge-danger'; ?>"><?php echo htmlspecialchars($b['status']); ?></span></td>
                <td>
                    <div class="inline-actions">
                        <a class="btn btn-secondary btn-sm" href="ticket.php?pnr=<?php echo rawurlencode($b['pnr']); ?>">Download</a>
                        <?php if ($b['status'] !== 'Cancelled'): ?><a class="btn btn-danger btn-sm" href="cancel.php?pnr=<?php echo rawurlencode($b['pnr']); ?>" onclick="return confirm('Cancel this booking?');">Cancel</a><?php endif; ?>
                    </div>
                </td>
            </tr><?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
