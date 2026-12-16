<?php
session_start();
include '../../includes/db.php';
$pageTitle = 'Users';
$users = $pdo->query(
    "SELECT u.*, COUNT(b.id) AS total_bookings
     FROM users u
     LEFT JOIN bookings b ON b.user_id = u.id
     GROUP BY u.id
     ORDER BY u.created_at DESC"
)->fetchAll();
include '../layout/header.php';
?>
<div class="topbar"><div><div class="page-kicker">Passengers</div><h1 class="page-title">Registered Users</h1><div class="page-desc">A quiet ledger of the travelers who trust your routes.</div></div></div>
<section class="panel">
    <div class="panel-title-row"><h2 class="panel-title">User Directory</h2></div>
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th><th>Bookings</th></tr></thead><tbody>
    <?php foreach ($users as $user): ?><tr><td><?php echo htmlspecialchars($user['name']); ?></td><td><?php echo htmlspecialchars($user['email']); ?></td><td><?php echo htmlspecialchars($user['phone']); ?></td><td><?php echo htmlspecialchars($user['created_at']); ?></td><td><?php echo (int) $user['total_bookings']; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php include '../layout/footer.php'; ?>
