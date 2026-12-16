<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
include '../includes/db.php';
$pnr = trim($_GET['pnr'] ?? '');
if ($pnr !== '') {
    $stmt = $pdo->prepare('SELECT id, schedule_id, seat_number, user_id, status FROM bookings WHERE pnr = ?');
    $stmt->execute([$pnr]);
    $booking = $stmt->fetch();
    if ($booking && (int) $booking['user_id'] === (int) $_SESSION['user_id'] && $booking['status'] !== 'Cancelled') {
        $seatCount = count(array_filter(array_map('trim', explode(',', (string) $booking['seat_number']))));
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE bookings SET payment_status = 'Cancelled', status = 'Cancelled' WHERE id = ?")->execute([$booking['id']]);
            $pdo->prepare("UPDATE payments SET status = 'Failed', payment_date = CURRENT_TIMESTAMP WHERE booking_id = ?")->execute([$booking['id']]);
            $pdo->prepare('UPDATE schedules SET available_seats = available_seats + ? WHERE id = ?')->execute([$seatCount, $booking['schedule_id']]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
}
header('Location: my_bookings.php');
exit();
