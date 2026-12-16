<?php
session_start();
include '../includes/db.php';
$pageTitle = 'Admin Dashboard';

$totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalBookings = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$confirmedBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed'")->fetchColumn();
$cancelledBookings = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Cancelled'")->fetchColumn();
$totalSchedules = (int) $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn();
$totalBuses = (int) $pdo->query('SELECT COUNT(*) FROM buses')->fetchColumn();
$paidPayments = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Paid'")->fetchColumn();
$pendingPayments = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Pending'")->fetchColumn();
$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Paid'")->fetchColumn();

$recentBookings = $pdo->query(
    "SELECT b.id, b.pnr, b.seat_number, b.status, u.name AS user_name, r.source, r.destination, s.travel_date,
            COALESCE(p.status, 'Pending') AS payment_status
     FROM bookings b
     JOIN users u ON b.user_id = u.id
     JOIN schedules s ON b.schedule_id = s.id
     JOIN routes r ON s.route_id = r.id
     LEFT JOIN payments p ON p.booking_id = b.id
     ORDER BY b.booking_date DESC
     LIMIT 8"
)->fetchAll();

include 'layout/header.php';
?>
<div class="topbar">
    <div>
        <div class="page-kicker">Admin</div>
        <h1 class="page-title">Dashboard</h1>
        <div class="page-desc">Quick summary of users, bookings, payments, buses, and schedules.</div>
    </div>
    <div class="topbar-actions">
        <a class="btn btn-secondary" href="buses/index.php">Manage Buses</a>
        <a class="btn" href="schedules/index.php">Manage Schedules</a>
    </div>
</div>

<div class="stats-grid">
    <section class="panel stat-card"><div class="stat-label">Total Users</div><div class="stat-value"><?php echo $totalUsers; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Total Bookings</div><div class="stat-value"><?php echo $totalBookings; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Confirmed Bookings</div><div class="stat-value"><?php echo $confirmedBookings; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Cancelled Bookings</div><div class="stat-value"><?php echo $cancelledBookings; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Total Buses</div><div class="stat-value"><?php echo $totalBuses; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Total Schedules</div><div class="stat-value"><?php echo $totalSchedules; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Paid Payments</div><div class="stat-value"><?php echo $paidPayments; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Pending Payments</div><div class="stat-value"><?php echo $pendingPayments; ?></div></section>
    <section class="panel stat-card"><div class="stat-label">Revenue</div><div class="stat-value">₹<?php echo number_format($totalRevenue, 2); ?></div></section>
</div>

<div class="two-col" style="margin-top:20px;">
    <section class="panel">
        <div class="panel-title-row"><h2 class="panel-title">Recent Bookings</h2><a class="btn btn-secondary btn-sm" href="bookings/index.php">View All</a></div>
        <?php if (!$recentBookings): ?>
            <div class="empty-state">No bookings found.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>PNR</th><th>User</th><th>Route</th><th>Date</th><th>Seats</th><th>Payment</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['pnr']); ?></td>
                            <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                            <td><?php echo htmlspecialchars($booking['source'] . ' → ' . $booking['destination']); ?></td>
                            <td><?php echo htmlspecialchars($booking['travel_date']); ?></td>
                            <td><?php echo htmlspecialchars($booking['seat_number']); ?></td>
                            <td><span class="badge <?php echo ($booking['payment_status'] === 'Paid') ? 'badge-success' : 'badge-warning'; ?>"><?php echo htmlspecialchars($booking['payment_status']); ?></span></td>
                            <td><span class="badge <?php echo ($booking['status'] === 'Confirmed') ? 'badge-info' : 'badge-danger'; ?>"><?php echo htmlspecialchars($booking['status']); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-title-row"><h2 class="panel-title">Quick Links</h2></div>
        <div class="kpi-list">
            <div class="kpi-item"><strong>Buses</strong><a href="buses/index.php">Open</a></div>
            <div class="kpi-item"><strong>Routes</strong><a href="routes/index.php">Open</a></div>
            <div class="kpi-item"><strong>Schedules</strong><a href="schedules/index.php">Open</a></div>
            <div class="kpi-item"><strong>Bookings</strong><a href="bookings/index.php">Open</a></div>
            <div class="kpi-item"><strong>Users</strong><a href="users/index.php">Open</a></div>
        </div>
    </section>
</div>
<?php include 'layout/footer.php'; ?>
