
<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../dompdf/autoload.inc.php';

$pnr = trim($_GET['pnr'] ?? '');
$userId = (int) $_SESSION['user_id'];

if ($pnr === '') {
    http_response_code(400);
    die('PNR missing.');
}

// Retrieve booking, schedule, bus, route and payment details.
$stmt = $pdo->prepare(
    "SELECT
        b.*,
        s.departure_time,
        s.arrival_time,
        s.fare,
        s.travel_date,
        r.source,
        r.destination,
        bu.bus_no,
        bu.type,
        p.status AS payment_record_status,
        p.amount
     FROM bookings b
     JOIN schedules s ON b.schedule_id = s.id
     JOIN routes r ON s.route_id = r.id
     JOIN buses bu ON s.bus_id = bu.id
     JOIN payments p ON p.booking_id = b.id
     WHERE b.pnr = ?
       AND b.user_id = ?
     LIMIT 1"
);

$stmt->execute([$pnr, $userId]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    http_response_code(404);
    die('Booking not found.');
}

// Verify both booking and payment status.
if (
    $data['payment_status'] !== 'Paid' ||
    $data['status'] !== 'Confirmed' ||
    $data['payment_record_status'] !== 'Paid'
) {
    http_response_code(403);
    die('Ticket unavailable. Your booking must have a verified successful payment.');
}

// Escape dynamic values before inserting them into HTML.
$escape = function ($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
};

$pnrValue = $escape($data['pnr']);
$passenger = $escape($data['passenger_name']);
$gender = $escape($data['passenger_gender']);
$age = $escape($data['passenger_age']);
$busNo = $escape($data['bus_no']);
$busType = $escape($data['type']);
$source = $escape($data['source']);
$destination = $escape($data['destination']);
$date = $escape($data['travel_date']);
$departure = $escape($data['departure_time']);
$arrival = $escape($data['arrival_time']);
$seats = $escape($data['seat_number']);
$amount = number_format((float) $data['amount'], 2);

$html = "
<meta charset='UTF-8'>

<style>
body {
    font-family: DejaVu Sans, sans-serif;
    color: #0f172a;
}

.ticket {
    border: 2px solid #1e293b;
    padding: 24px;
    border-radius: 18px;
}

.title {
    text-align: center;
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 8px;
    color: #312e81;
}

.kicker {
    text-align: center;
    color: #475569;
    margin-bottom: 20px;
}

.row {
    margin: 10px 0;
}

.badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 999px;
    background: #dcfce7;
    color: #166534;
}
</style>

<div class='ticket'>

    <div class='title'>Transit Booking Ticket</div>

    <div class='kicker'>
        Confirmed record of your journey.
    </div>

    <hr>

    <div class='row'><b>PNR:</b> {$pnrValue}</div>

    <div class='row'>
        <b>Passenger:</b> {$passenger} ({$gender}, {$age})
    </div>

    <div class='row'>
        <b>Bus:</b> {$busNo} ({$busType})
    </div>

    <div class='row'>
        <b>Route:</b> {$source} → {$destination}
    </div>

    <div class='row'><b>Date:</b> {$date}</div>

    <div class='row'><b>Departure:</b> {$departure}</div>

    <div class='row'><b>Arrival:</b> {$arrival}</div>

    <div class='row'><b>Seats:</b> {$seats}</div>

    <div class='row'><b>Amount:</b> Rs. {$amount}</div>

    <div class='row'>
        <b>Payment Status:</b>
        <span class='badge'>Paid</span>
    </div>

    <div class='row'>
        <b>Booking Status:</b>
        <span class='badge'>Confirmed</span>
    </div>

</div>
";

$dompdf = new \Dompdf\Dompdf();

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream(
    "ticket_{$pnr}.pdf",
    ['Attachment' => true]
);

exit();

?>
