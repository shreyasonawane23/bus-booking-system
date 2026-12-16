<?php
session_start();
include '../../includes/db.php';
$pageTitle = 'Manage Buses';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create'])) {
        $busNo = trim($_POST['bus_no'] ?? '');
        $operatorId = (int) ($_POST['operator_id'] ?? 0);
        $type = $_POST['type'] ?? 'AC';
        $totalSeats = max(1, (int) ($_POST['total_seats'] ?? 40));
        if ($busNo !== '' && $operatorId > 0) {
            $stmt = $pdo->prepare('INSERT INTO buses (bus_no, operator_id, type, total_seats) VALUES (?, ?, ?, ?)');
            $stmt->execute([$busNo, $operatorId, $type, $totalSeats]);
            $message = 'Bus added successfully.';
        }
    }
    if (isset($_POST['delete_id'])) {
        $stmt = $pdo->prepare('DELETE FROM buses WHERE id = ?');
        $stmt->execute([(int) $_POST['delete_id']]);
        $message = 'Bus removed.';
    }
}

$operators = $pdo->query('SELECT id, name FROM operators ORDER BY name')->fetchAll();
$buses = $pdo->query("SELECT b.*, o.name AS operator_name FROM buses b LEFT JOIN operators o ON o.id = b.operator_id ORDER BY b.id DESC")->fetchAll();
include '../layout/header.php';
?>
<div class="topbar">
    <div><div class="page-kicker">Fleet</div><h1 class="page-title">Manage Buses</h1><div class="page-desc">Shape the fleet that moves every route across the map.</div></div>
</div>
<div class="section-stack">
    <section class="panel">
        <div class="panel-title-row"><h2 class="panel-title">Add New Bus</h2></div>
        <?php if ($message): ?><div class="empty-state" style="padding:16px; text-align:left;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
        <form method="POST" class="form-grid">
            <div><label class="label">Bus Number</label><input class="input" type="text" name="bus_no" required></div>
            <div><label class="label">Operator</label><select name="operator_id" required><?php foreach ($operators as $operator): ?><option value="<?php echo (int) $operator['id']; ?>"><?php echo htmlspecialchars($operator['name']); ?></option><?php endforeach; ?></select></div>
            <div><label class="label">Type</label><select name="type"><option>AC</option><option>Non-AC</option><option>Sleeper</option><option>Semi-Sleeper</option></select></div>
            <div><label class="label">Total Seats</label><input class="input" type="number" name="total_seats" min="1" value="40" required></div>
            <div class="full-span"><button class="btn btn-primary" type="submit" name="create">Add Bus</button></div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-title-row"><h2 class="panel-title">Fleet Register</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Bus No</th><th>Operator</th><th>Type</th><th>Total Seats</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($buses as $bus): ?>
                    <tr>
                        <td><?php echo (int) $bus['id']; ?></td>
                        <td><?php echo htmlspecialchars($bus['bus_no']); ?></td>
                        <td><?php echo htmlspecialchars($bus['operator_name'] ?? '—'); ?></td>
                        <td><?php echo htmlspecialchars($bus['type']); ?></td>
                        <td><?php echo (int) $bus['total_seats']; ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this bus?');">
                                <input type="hidden" name="delete_id" value="<?php echo (int) $bus['id']; ?>">
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php include '../layout/footer.php'; ?>
