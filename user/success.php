
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/razorpay.php';

$userId = (int) $_SESSION['user_id'];

// Razorpay Checkout sends these details through POST.
$paymentId = trim($_POST['razorpay_payment_id'] ?? '');
$orderId = trim($_POST['razorpay_order_id'] ?? '');
$signature = trim($_POST['razorpay_signature'] ?? '');
$pnr = trim($_POST['pnr'] ?? '');
$bookingId = (int) ($_POST['booking_id'] ?? 0);

if (
    $paymentId === '' ||
    $orderId === '' ||
    $signature === '' ||
    $pnr === '' ||
    $bookingId <= 0
) {
    http_response_code(400);
    die('Invalid payment response.');
}

try {

    // 1. Find the booking and its associated payment record.
    $stmt = $pdo->prepare(
        "SELECT
            b.id AS booking_id,
            b.pnr,
            b.user_id,
            b.status AS booking_status,
            b.payment_status AS booking_payment_status,
            p.id AS payment_record_id,
            p.amount,
            p.status AS payment_status,
            p.razorpay_order_id,
            p.razorpay_payment_id
         FROM bookings b
         JOIN payments p ON p.booking_id = b.id
         WHERE b.id = ?
           AND b.pnr = ?
           AND b.user_id = ?
         LIMIT 1"
    );

    $stmt->execute([$bookingId, $pnr, $userId]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        throw new RuntimeException('Booking not found or access denied.');
    }

    // 2. Confirm that this is the Order created for this booking.
    if (
        empty($booking['razorpay_order_id']) ||
        !hash_equals($booking['razorpay_order_id'], $orderId)
    ) {
        throw new RuntimeException('Razorpay Order ID mismatch.');
    }

    // 3. Verify the Razorpay checkout signature.
    if (!razorpay_verify_signature($orderId, $paymentId, $signature)) {
        throw new RuntimeException('Payment signature verification failed.');
    }

    // 4. Independently retrieve payment details from Razorpay.
    $payment = razorpay_fetch_payment($paymentId);

    if (
        ($payment['id'] ?? '') !== $paymentId ||
        ($payment['order_id'] ?? '') !== $orderId ||
        ($payment['currency'] ?? '') !== 'INR'
    ) {
        throw new RuntimeException('Payment details do not match.');
    }

    // 5. Verify the actual amount against the database booking amount.
    $expectedAmount = (int) round((float) $booking['amount'] * 100);

    if ((int) ($payment['amount'] ?? 0) !== $expectedAmount) {
        throw new RuntimeException('Payment amount mismatch.');
    }

    // Only captured payments can confirm bookings.
    if (($payment['status'] ?? '') !== 'captured') {
        throw new RuntimeException('Payment has not been captured.');
    }

    // 6. Start a database transaction and lock the records.
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT
            b.status AS booking_status,
            b.payment_status AS booking_payment_status,
            p.status AS payment_status,
            p.razorpay_order_id,
            p.razorpay_payment_id
         FROM bookings b
         JOIN payments p ON p.booking_id = b.id
         WHERE b.id = ?
           AND b.user_id = ?
         FOR UPDATE"
    );

    $stmt->execute([$bookingId, $userId]);
    $current = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$current) {
        throw new RuntimeException('Booking no longer exists.');
    }

    // Allow safe retries of an already completed payment.
    if (
        $current['payment_status'] === 'Paid' &&
        $current['booking_payment_status'] === 'Paid' &&
        $current['booking_status'] === 'Confirmed' &&
        $current['razorpay_payment_id'] === $paymentId &&
        $current['razorpay_order_id'] === $orderId
    ) {
        $pdo->commit();
    } else {

        // Reject cancelled or already processed bookings.
        if (
            $current['payment_status'] !== 'Pending' ||
            $current['booking_payment_status'] !== 'Pending' ||
            $current['booking_status'] !== 'Pending' ||
            $current['razorpay_order_id'] !== $orderId ||
            !empty($current['razorpay_payment_id'])
        ) {
            throw new RuntimeException('Booking is not eligible for confirmation.');
        }

        // 7. Update the payment record.
        $updatePayment = $pdo->prepare(
            "UPDATE payments
             SET status = 'Paid',
                 payment_date = CURRENT_TIMESTAMP,
                 razorpay_payment_id = ?,
                 razorpay_signature = ?
             WHERE id = ?
               AND status = 'Pending'"
        );

        $updatePayment->execute([
            $paymentId,
            $signature,
            $booking['payment_record_id']
        ]);

        if ($updatePayment->rowCount() !== 1) {
            throw new RuntimeException('Payment record update failed.');
        }

        // 8. Confirm the booking only after verified payment.
        $updateBooking = $pdo->prepare(
            "UPDATE bookings
             SET payment_status = 'Paid',
                 status = 'Confirmed'
             WHERE id = ?
               AND user_id = ?
               AND payment_status = 'Pending'
               AND status = 'Pending'"
        );

        $updateBooking->execute([$bookingId, $userId]);

        if ($updateBooking->rowCount() !== 1) {
            throw new RuntimeException('Booking confirmation failed.');
        }

        $pdo->commit();
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Razorpay verification error: ' . $e->getMessage());

    http_response_code(400);
    die('Payment verification failed. Please contact support if money was deducted.');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="success" style="max-width:560px; margin:30px auto;">
        <h1>Payment Successful</h1>
        <p class="muted">Your payment has been verified and your booking is confirmed.</p>

        <p>
            <strong>PNR:</strong>
            <?php echo htmlspecialchars($booking['pnr']); ?>
        </p>

        <div class="inline-actions" style="margin-top:12px; justify-content:center;">
            <a class="btn"
               href="ticket.php?pnr=<?php echo rawurlencode($booking['pnr']); ?>">
                Download Ticket
            </a>

            <a class="btn btn-secondary" href="my_bookings.php">
                My Bookings
            </a>

            <a class="btn btn-secondary" href="dashboard.php">
                Dashboard
            </a>
        </div>
    </div>
</div>

</body>
</html>
