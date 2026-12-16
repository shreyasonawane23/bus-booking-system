
<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/razorpay.php';

$userId = (int) $_SESSION['user_id'];
$scheduleId = (int) ($_GET['schedule_id'] ?? 0);
$pnr = trim($_GET['pnr'] ?? '');

if ($scheduleId <= 0 || $pnr === '') {
    http_response_code(400);
    die('Invalid payment request.');
}

// Retrieve the booking and its payment record.
// The booking must belong to the logged-in user.
$stmt = $pdo->prepare(
    "SELECT
        b.id AS booking_id,
        b.pnr,
        b.status AS booking_status,
        b.seat_number,
        s.id AS schedule_id,
        p.id AS payment_record_id,
        p.amount,
        p.status AS payment_status,
        p.razorpay_order_id,
        u.name,
        u.email,
        u.phone
     FROM bookings b
     JOIN schedules s ON s.id = b.schedule_id
     JOIN payments p ON p.booking_id = b.id
     JOIN users u ON u.id = b.user_id
     WHERE b.pnr = ?
       AND b.schedule_id = ?
       AND b.user_id = ?
     LIMIT 1"
);

$stmt->execute([$pnr, $scheduleId, $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    http_response_code(404);
    die('Booking or payment record not found.');
}

// Only pending bookings can proceed to payment.
if (
    $booking['booking_status'] !== 'Pending' ||
    $booking['payment_status'] !== 'Pending'
) {
    die('This booking is not eligible for payment.');
}

// Calculate the amount from the database, never from browser input.
$amountPaise = (int) round((float) $booking['amount'] * 100);

if ($amountPaise <= 0) {
    die('Invalid booking amount.');
}

try {
    // Reuse an existing order if the user returns to the same pending payment.
    $orderId = $booking['razorpay_order_id'];

    if (!$orderId) {
        $order = razorpay_create_order(
            $amountPaise,
            $pnr,
            [
                'booking_id' => (string) $booking['booking_id'],
                'pnr' => $pnr,
                'user_id' => (string) $userId
            ]
        );

        $orderId = $order['id'] ?? '';

        if ($orderId === '') {
            throw new RuntimeException('Razorpay did not return an Order ID.');
        }

        // Save the Order ID against this booking's payment record.
        $update = $pdo->prepare(
            "UPDATE payments
             SET razorpay_order_id = ?
             WHERE id = ?
               AND status = 'Pending'
               AND razorpay_order_id IS NULL"
        );

        $update->execute([$orderId, $booking['payment_record_id']]);

        if ($update->rowCount() !== 1) {
            throw new RuntimeException('Unable to save Razorpay Order ID. Reload and try again.');
        }
    }

} catch (Throwable $e) {
    error_log('Razorpay order error: ' . $e->getMessage());
    http_response_code(500);
    die('Unable to initialize payment. Please try again later.');
}

$checkoutData = [
    'key' => RAZORPAY_KEY_ID,
    'amount' => $amountPaise,
    'currency' => 'INR',
    'name' => 'Bus Booking System',
    'description' => 'Bus ticket payment - ' . $pnr,
    'order_id' => $orderId,
    'prefill' => [
        'name' => $booking['name'],
        'email' => $booking['email'],
        'contact' => $booking['phone']
    ],
    'theme' => [
        'color' => '#0f4c81'
    ]
];

$checkoutJson = json_encode(
    $checkoutData,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <div class="topnav">
        <div class="brand">
            <div class="brand-mark">💳</div>
            <div>
                <strong>Payment</strong>
                <div class="muted">Complete payment to confirm your booking.</div>
            </div>
        </div>
    </div>

    <div class="payment-box" style="max-width:520px; margin:0 auto;">
        <h1>Payment Summary</h1>

        <p><strong>PNR:</strong>
            <?php echo htmlspecialchars($pnr); ?>
        </p>

        <p><strong>Seats:</strong>
            <?php echo htmlspecialchars($booking['seat_number']); ?>
        </p>

        <p><strong>Total Amount:</strong>
            ₹<?php echo number_format((float) $booking['amount'], 2); ?>
        </p>

        <button id="payBtn" class="full-width">
            Pay with Razorpay
        </button>

        <p id="paymentMessage" class="muted" role="status"></p>
    </div>
</div>

<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<form id="verificationForm" method="POST" action="success.php">
    <input type="hidden" name="razorpay_payment_id">
    <input type="hidden" name="razorpay_order_id">
    <input type="hidden" name="razorpay_signature">
    <input type="hidden" name="pnr"
           value="<?php echo htmlspecialchars($pnr, ENT_QUOTES); ?>">
    <input type="hidden" name="booking_id"
           value="<?php echo (int) $booking['booking_id']; ?>">
</form>

<script>
const options = <?php echo $checkoutJson; ?>;

options.handler = function (response) {
    const form = document.getElementById('verificationForm');

    form.elements['razorpay_payment_id'].value =
        response.razorpay_payment_id;

    form.elements['razorpay_order_id'].value =
        response.razorpay_order_id;

    form.elements['razorpay_signature'].value =
        response.razorpay_signature;

    form.submit();
};

options.modal = {
    ondismiss: function () {
        document.getElementById('paymentMessage').textContent =
            'Payment was not completed. Your booking remains pending.';
    }
};

const rzp = new Razorpay(options);

rzp.on('payment.failed', function () {
    document.getElementById('paymentMessage').textContent =
        'Payment failed. Your booking remains pending.';
});

document.getElementById('payBtn').onclick = function (event) {
    event.preventDefault();
    rzp.open();
};
</script>

</body>
</html>
