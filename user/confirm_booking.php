<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
include '../includes/db.php';

$schedule_id = isset($_GET['schedule_id']) ? (int) $_GET['schedule_id'] : 0;
$user_id = (int) $_SESSION['user_id'];
if ($schedule_id <= 0) { die('Invalid Schedule'); }

$scheduleStmt = $pdo->prepare(
    "SELECT s.*, r.source, r.destination, b.bus_no, b.type, o.name AS operator
     FROM schedules s
     JOIN routes r ON r.id = s.route_id
     JOIN buses b ON b.id = s.bus_id
     JOIN operators o ON o.id = b.operator_id
     WHERE s.id = ? LIMIT 1"
);
$scheduleStmt->execute([$schedule_id]);
$scheduleInfo = $scheduleStmt->fetch();
if (!$scheduleInfo) { die('Schedule not found'); }

$bookedSeats = [];
$stmt = $pdo->prepare("SELECT seat_number FROM bookings WHERE schedule_id = ? AND status = 'Confirmed'");
$stmt->execute([$schedule_id]);
while ($row = $stmt->fetch()) {
    foreach (explode(',', (string) $row['seat_number']) as $s) {
        $n = (int) trim($s);
        if ($n > 0) $bookedSeats[] = $n;
    }
}
$bookedSeats = array_values(array_unique($bookedSeats));

function generatePNR(PDO $pdo): string {
    do {
        $pnr = 'PNR' . random_int(10000, 99999);
        $stmt = $pdo->prepare('SELECT id FROM bookings WHERE pnr = ?');
        $stmt->execute([$pnr]);
    } while ($stmt->fetch());
    return $pnr;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seatString = trim($_POST['seat_number'] ?? '');
    $passengerName = trim($_POST['passenger_name'] ?? '');
    $passengerAge = (int) ($_POST['passenger_age'] ?? 0);
    $passengerGender = $_POST['passenger_gender'] ?? '';

    if ($seatString === '') {
        $error = 'Please select at least one seat.';
    } elseif ($passengerName === '' || $passengerAge <= 0 || !in_array($passengerGender, ['Male', 'Female', 'Other'], true)) {
        $error = 'Please fill passenger details correctly.';
    } else {
        $selectedSeats = array_filter(array_map('trim', explode(',', $seatString)), fn($seat) => $seat !== '');
        $selectedSeatInts = array_map('intval', $selectedSeats);
        foreach ($selectedSeatInts as $seat) {
            if ($seat < 1 || $seat > 20 || in_array($seat, $bookedSeats, true)) {
                die('One or more selected seats are invalid or already booked.');
            }
        }
        $seatCount = count($selectedSeatInts);
        $pnr = generatePNR($pdo);
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT available_seats FROM schedules WHERE id = ? FOR UPDATE');
            $stmt->execute([$schedule_id]);
            $schedule = $stmt->fetch();
            if (!$schedule) throw new RuntimeException('Schedule not found.');
            if ((int) $schedule['available_seats'] < $seatCount) throw new RuntimeException('Not enough seats available.');
            $insert = $pdo->prepare('INSERT INTO bookings (user_id, schedule_id, seat_number, passenger_name, passenger_age, passenger_gender, payment_status, pnr) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([$user_id, $schedule_id, implode(',', $selectedSeatInts), $passengerName, $passengerAge, $passengerGender, 'Pending', $pnr]);
            $bookingId = (int) $pdo->lastInsertId();
            $amount = (float) $scheduleInfo['fare'] * $seatCount;
            $pdo->prepare('INSERT INTO payments (booking_id, amount, status, method) VALUES (?, ?, ?, ?)')->execute([$bookingId, $amount, 'Pending', 'Razorpay']);
            $pdo->prepare('UPDATE schedules SET available_seats = available_seats - ? WHERE id = ?')->execute([$seatCount, $schedule_id]);
            $pdo->commit();
            header('Location: payment.php?schedule_id=' . $schedule_id . '&seats=' . urlencode(implode(',', $selectedSeatInts)) . '&pnr=' . urlencode($pnr));
            exit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Booking failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Select Seats</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<div class="legend"><span><div class="box available"></div> Available</span><span><div class="box selected"></div> Selected</span><span><div class="box booked"></div> Booked</span></div>
<div class="container shell">
    <div class="topnav"><div class="brand"><div class="brand-mark">🪑</div><div><strong>Select Seats</strong><div class="muted"><?php echo htmlspecialchars($scheduleInfo['source'] . ' → ' . $scheduleInfo['destination']); ?> • <?php echo htmlspecialchars($scheduleInfo['travel_date']); ?></div></div></div><div class="nav-links"><a class="nav-pill" href="book_ticket.php">Back to Search</a></div></div>
    <div class="two-col grid">
        <section class="card">
            <div class="route-line"><?php echo htmlspecialchars($scheduleInfo['bus_no']); ?> • <?php echo htmlspecialchars($scheduleInfo['type']); ?></div>
            <div class="meta-row" style="margin-top:12px;">
                <span class="chip">🏢 <?php echo htmlspecialchars($scheduleInfo['operator']); ?></span>
                <span class="chip">🕒 <?php echo htmlspecialchars(substr($scheduleInfo['departure_time'],0,5)); ?> - <?php echo htmlspecialchars(substr($scheduleInfo['arrival_time'],0,5)); ?></span>
                <span class="chip">💰 ₹<?php echo htmlspecialchars((string)$scheduleInfo['fare']); ?> / seat</span>
            </div>
            <?php if ($error): ?><div class="empty-state text-danger" style="padding:16px; text-align:left; margin-top:16px;"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST" style="margin-top:18px;">
                <div class="seats">
                    <?php for ($i = 1; $i <= 20; $i++): ?>
                        <?php if (in_array($i, $bookedSeats, true)): ?>
                            <button class="seat booked" type="button" disabled><?php echo $i; ?></button>
                        <?php else: ?>
                            <button type="button" class="seat" onclick="selectSeat(this, <?php echo $i; ?>)"><?php echo $i; ?></button>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
                <p style="margin-top:16px;"><strong>Selected Seats:</strong> <span id="selectedSeat">None</span></p>
                <input type="hidden" name="seat_number" id="seat_number">
                <div class="form-grid">
                    <div class="full-span"><label>Passenger Name</label><input type="text" name="passenger_name" required></div>
                    <div><label>Passenger Age</label><input type="number" name="passenger_age" min="1" required></div>
                    <div><label>Gender</label><select name="passenger_gender" required><option value="">Select Gender</option><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></div>
                </div>
                <button type="submit" onclick="return validateSeats()" class="full-width" style="margin-top:10px;">Proceed to Payment</button>
            </form>
        </section>
        <aside class="card">
            <h3>Journey Summary</h3>
            <div class="quick-list" style="margin-top:16px;">
                <div class="quick-item"><span>Route</span><strong><?php echo htmlspecialchars($scheduleInfo['source'] . ' → ' . $scheduleInfo['destination']); ?></strong></div>
                <div class="quick-item"><span>Date</span><strong><?php echo htmlspecialchars($scheduleInfo['travel_date']); ?></strong></div>
                <div class="quick-item"><span>Fare</span><strong>₹<?php echo htmlspecialchars((string)$scheduleInfo['fare']); ?></strong></div>
                <div class="quick-item"><span>Seats left</span><strong><?php echo (int) $scheduleInfo['available_seats']; ?></strong></div>
            </div>
        </aside>
    </div>
</div>
<script>
let selectedSeats = [];
function selectSeat(element, seat) {
    if (selectedSeats.includes(seat)) {
        selectedSeats = selectedSeats.filter(s => s !== seat);
        element.classList.remove('selected');
    } else {
        selectedSeats.push(seat);
        element.classList.add('selected');
    }
    selectedSeats.sort((a,b)=>a-b);
    document.getElementById('seat_number').value = selectedSeats.join(',');
    document.getElementById('selectedSeat').innerText = selectedSeats.length ? selectedSeats.join(', ') : 'None';
}
function validateSeats() {
    if (!document.getElementById('seat_number').value) {
        alert('Please select at least one seat.');
        return false;
    }
    return true;
}
</script>
</body></html>
