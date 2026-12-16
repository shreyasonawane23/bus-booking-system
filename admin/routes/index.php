<?php
session_start();
include '../../includes/db.php';
$pageTitle = 'Manage Routes';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
        $source = trim($_POST['source'] ?? '');
        $destination = trim($_POST['destination'] ?? '');
        $distance = max(1, (int) ($_POST['distance'] ?? 0));
        $duration = trim($_POST['duration'] ?? '');
        if ($source !== '' && $destination !== '' && $duration !== '') {
            $stmt = $pdo->prepare('INSERT INTO routes (source, destination, distance, duration) VALUES (?, ?, ?, ?)');
            $stmt->execute([$source, $destination, $distance, $duration]);
            $message = 'Route added successfully.';
        }
    }
    if (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare('DELETE FROM routes WHERE id = ?');
        $stmt->execute([(int) $_POST['delete_id']]);
        $message = 'Route removed.';
    }
}
$routes = $pdo->query('SELECT * FROM routes ORDER BY id DESC')->fetchAll();
include '../layout/header.php';
?>
<div class="topbar"><div><div class="page-kicker">Network</div><h1 class="page-title">Manage Routes</h1><div class="page-desc">Draw the corridors that connect your cities and journeys.</div></div></div>
<div class="section-stack">
<section class="panel">
    <div class="panel-title-row"><h2 class="panel-title">Add Route</h2></div>
    <?php if ($message): ?><div class="empty-state" style="padding:16px; text-align:left;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
    <form method="POST" class="form-grid">
        <div><label class="label">Source</label><input class="input" type="text" name="source" required></div>
        <div><label class="label">Destination</label><input class="input" type="text" name="destination" required></div>
        <div><label class="label">Distance (km)</label><input class="input" type="number" name="distance" min="1" required></div>
        <div><label class="label">Duration</label><input class="input" type="text" name="duration" placeholder="03:30" required></div>
        <div class="full-span"><button class="btn btn-primary" type="submit" name="create">Add Route</button></div>
    </form>
</section>
<section class="panel">
    <div class="panel-title-row"><h2 class="panel-title">Route Register</h2></div>
    <div class="table-wrap"><table><thead><tr><th>ID</th><th>Source</th><th>Destination</th><th>Distance</th><th>Duration</th><th>Action</th></tr></thead><tbody>
    <?php foreach ($routes as $route): ?><tr><td><?php echo (int) $route['id']; ?></td><td><?php echo htmlspecialchars($route['source']); ?></td><td><?php echo htmlspecialchars($route['destination']); ?></td><td><?php echo (int) $route['distance']; ?> km</td><td><?php echo htmlspecialchars($route['duration']); ?></td><td><form method="POST" onsubmit="return confirm('Delete this route?');"><input type="hidden" name="delete_id" value="<?php echo (int) $route['id']; ?>"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
</div>
<?php include '../layout/footer.php'; ?>
