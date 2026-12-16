<?php
session_start();
include '../../includes/db.php';
$pageTitle = 'Manage Schedules';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
        $busId = (int) ($_POST['bus_id'] ?? 0);
        $routeId = (int) ($_POST['route_id'] ?? 0);
        $departure = $_POST['departure_time'] ?? '';
        $arrival = $_POST['arrival_time'] ?? '';
        $fare = (float) ($_POST['fare'] ?? 0);
        $travelDate = $_POST['travel_date'] ?? '';
        $availableSeats = max(1, (int) ($_POST['available_seats'] ?? 1));
        if ($busId > 0 && $routeId > 0 && $departure && $arrival && $travelDate) {
            $stmt = $pdo->prepare('INSERT INTO schedules (bus_id, route_id, departure_time, arrival_time, fare, travel_date, available_seats) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$busId, $routeId, $departure, $arrival, $fare, $travelDate, $availableSeats]);
            $message = 'Schedule added successfully.';
        }
    }
    if (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare('DELETE FROM schedules WHERE id = ?');
        $stmt->execute([(int) $_POST['delete_id']]);
        $message = 'Schedule removed.';
    }
}
$buses = $pdo->query('SELECT id, bus_no FROM buses ORDER BY bus_no')->fetchAll();
$routes = $pdo->query('SELECT id, source, destination FROM routes ORDER BY source, destination')->fetchAll();
$schedules = $pdo->query("SELECT s.*, b.bus_no, r.source, r.destination FROM schedules s JOIN buses b ON b.id = s.bus_id JOIN routes r ON r.id = s.route_id ORDER BY s.travel_date DESC, s.departure_time ASC")->fetchAll();
include '../layout/header.php';
?>
<div class="topbar"><div><div class="page-kicker">Calendar</div><h1 class="page-title">Manage Schedules</h1><div class="page-desc">Set departure rhythms, fares, and seat inventory with clarity.</div></div></div>
<div class="section-stack">
<section class="panel">
    <div class="panel-title-row"><h2 class="panel-title">Add Schedule</h2></div>
    <?php if ($message): ?><div class="empty-state" style="padding:16px; text-align:left;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <form method="POST" class="form-grid">
        <div><label class="label">Bus</label><select name="bus_id" required><?php foreach ($buses as $bus): ?><option value="<?php echo (int) $bus['id']; ?>"><?php echo htmlspecialchars($bus['bus_no']); ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Route</label><select name="route_id" required><?php foreach ($routes as $route): ?><option value="<?php echo (int) $route['id']; ?>"><?php echo htmlspecialchars($route['source'] . ' → ' . $route['destination']); ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Departure Time</label><input class="input" type="time" name="departure_time" required></div>
        <div><label class="label">Arrival Time</label><input class="input" type="time" name="arrival_time" required></div>
        <div><label class="label">Fare</label><input class="input" type="number" step="0.01" name="fare" required></div>
        <div><label class="label">Travel Date</label><input class="input" type="date" name="travel_date" required></div>
        <div><label class="label">Available Seats</label><input class="input" type="number" name="available_seats" min="1" value="20" required></div>
        <div class="full-span"><button class="btn btn-primary" type="submit" name="create">Add Schedule</button></div>
    </form>
</section>
<section class="panel">
    <div class="panel-title-row"><h2 class="panel-title">Schedule Register</h2></div>
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Bus</th><th>Route</th><th>Date</th><th>Departure</th><th>Arrival</th><th>Fare</th><th>Seats</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($schedules as $schedule): ?><tr><td><?php echo (int) $schedule['id']; ?></td><td><?php echo htmlspecialchars($schedule['bus_no']); ?></td><td><?php echo htmlspecialchars($schedule['source'] . ' → ' . $schedule['destination']); ?></td><td><?php echo htmlspecialchars($schedule['travel_date']); ?></td><td><?php echo htmlspecialchars($schedule['departure_time']); ?></td><td><?php echo htmlspecialchars($schedule['arrival_time']); ?></td><td>₹<?php echo htmlspecialchars((string) $schedule['fare']); ?></td><td><?php echo (int) $schedule['available_seats']; ?></td><td><form method="POST" onsubmit="return confirm('Delete this schedule?');"><input type="hidden" name="delete_id" value="<?php echo (int) $schedule['id']; ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
</div>
<?php include '../layout/footer.php'; ?>
