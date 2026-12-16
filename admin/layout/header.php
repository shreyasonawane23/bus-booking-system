<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin'])) {
    header('Location: ../login.php');
    exit();
}
$currentPath = $_SERVER['PHP_SELF'] ?? '';
$inSubdir = preg_match('#/admin/[^/]+/index\.php$#', $currentPath) === 1;
$assetPath = $inSubdir ? '../css/admin.css' : 'css/admin.css';
$prefix = $inSubdir ? '../' : '';
$navItems = [
    ['href' => $prefix . 'dashboard.php', 'match' => '/admin/dashboard.php', 'label' => 'Dashboard', 'icon' => '🏠'],
    ['href' => $prefix . 'buses/index.php', 'match' => '/admin/buses/', 'label' => 'Buses', 'icon' => '🚌'],
    ['href' => $prefix . 'routes/index.php', 'match' => '/admin/routes/', 'label' => 'Routes', 'icon' => '🛣️'],
    ['href' => $prefix . 'schedules/index.php', 'match' => '/admin/schedules/', 'label' => 'Schedules', 'icon' => '📅'],
    ['href' => $prefix . 'bookings/index.php', 'match' => '/admin/bookings/', 'label' => 'Bookings', 'icon' => '🎫'],
    ['href' => $prefix . 'users/index.php', 'match' => '/admin/users/', 'label' => 'Users', 'icon' => '👥'],
    ['href' => $prefix . 'logout.php', 'match' => '/admin/logout.php', 'label' => 'Logout', 'icon' => '↩️'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'Admin Panel'); ?></title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($assetPath); ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <div class="brand-row">
            <div class="brand-icon">🚌</div>
            <div class="brand-copy">
                <strong>Admin Panel</strong>
                <small><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator'); ?></small>
            </div>
        </div>
        <nav class="nav-section">
            <?php foreach ($navItems as $item): ?>
                <?php $active = str_contains($currentPath, $item['match']) ? 'active' : ''; ?>
                <a class="nav-link <?php echo $active; ?>" href="<?php echo htmlspecialchars($item['href']); ?>">
                    <span><?php echo $item['icon']; ?></span>
                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">Simple tools for managing buses, routes, schedules, bookings, and users.</div>
    </aside>
    <main class="content">
