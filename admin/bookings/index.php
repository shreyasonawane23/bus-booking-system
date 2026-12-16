<?php
session_start();
include '../../includes/db.php';
$pageTitle = 'Manage Bookings';
$message = '';
if (isset($_GET['cancel'])) {
    $bookingId = (int) $_GET['cancel'];
    $stmt = $pdo->prepare('SELECT id, schedule_id, seat_number, status FROM bookings WHERE id = ?');
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    if ($booking && $booking['status'] !== 'Cancelled') {
        $seatCount = count(array_filter(array_map('trim', explode(',', (string) $booking['seat_number']))));
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE bookings SET status = 'Cancelled', payment_status = 'Cancelled' WHERE id = ?")->execute([$bookingId]);
            $pdo->prepare("UPDATE payments SET status = 'Failed' WHERE booking_id = ?")->execute([$bookingId]);
            $pdo->prepare('UPDATE schedules SET available_seats = available_seats + ? WHERE id = ?')->execute([$seatCount, $booking['schedule_id']]);
            $pdo->commit();
            $message = 'Booking cancelled.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $message = 'Cancellation failed.';
        }
    }
}
$bookings = $pdo->query(
    "SELECT b.*, u.name AS user_name, u.email, r.source, r.destination, s.travel_date, s.departure_time,
            COALESCE(p.status, b.payment_status, 'Pending') AS pay_status,
            COALESCE(p.amount, 0) AS amount
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN schedules s ON s.id = b.schedule_id
     JOIN routes r ON r.id = s.route_id
     LEFT JOIN payments p ON p.booking_id = b.id
     ORDER BY b.booking_date DESC"
)->fetchAll();
include '../layout/header.php';
?>
<div class="topbar"><div><div class="page-kicker">Operations</div><h1 class="page-title">Manage Bookings</h1><div class="page-desc">Review journeys, payment state, and intervene gracefully when plans change.</div></div></div>
<section class="panel">
    <div class="panel-title-row"><h2 class="panel-title">All Bookings</h2></div>
    <?php if ($message): ?><div class="empty-state" style="padding:16px; text-align:left;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <div class="table-wrap"><table><thead><tr><th>PNR</th><th>User</th><th>Route</th><th>Date</th><th>Seats</th><th>Amount</th><th>Payment</th><th>Status</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($bookings as $booking): ?><tr>
        <td><?php echo htmlspecialchars($booking['pnr']); ?></td>
        <td><?php echo htmlspecialchars($booking['user_name']); ?><br><span class="muted"><?php echo htmlspecialchars($booking['email']); ?></span></td>
        <td><?php echo htmlspecialchars($booking['source'] . ' → ' . $booking['destination']); ?></td>
        <td><?php echo htmlspecialchars($booking['travel_date'] . ' ' . $booking['departure_time']); ?></td>
        <td><?php echo htmlspecialchars($booking['seat_number']); ?></td>
        <td>₹<?php echo number_format((float) $booking['amount'], 2); ?></td>
        <td><span class="badge <?php echo ($booking['pay_status'] === 'Paid') ? 'badge-success' : (($booking['pay_status'] === 'Pending') ? 'badge-warning' : 'badge-danger'); ?>"><?php echo htmlspecialchars($booking['pay_status']); ?></span></td>
        <td><span class="badge <?php echo ($booking['status'] === 'Confirmed') ? 'badge-info' : 'badge-danger'; ?>"><?php echo htmlspecialchars($booking['status']); ?></span></td>
        <td><?php if ($booking['status'] !== 'Cancelled'): ?><a class="btn btn-danger btn-sm" href="?cancel=<?php echo (int) $booking['id']; ?>" onclick="return confirm('Cancel this booking?');">Cancel</a><?php else: ?><span class="muted">Closed</span><?php endif; ?></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php include '../layout/footer.php'; ?>
