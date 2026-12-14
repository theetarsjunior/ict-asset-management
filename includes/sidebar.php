<?php
$current = basename($_SERVER['PHP_SELF']);
$user = current_user();
$role = $user['role'] ?? '';

function nav_active(string $file): string
{
    global $current;
    return $current === $file ? 'active' : '';
}
?>
<aside class="sidebar">
    <div class="brand">
        <span class="brand-mark">ICT</span>
        <div>
            <strong>ICT Equipment</strong>
            <small>Allocation and Tracking System</small>
        </div>
    </div>
    <nav class="side-nav">
        <a class="<?= nav_active('dashboard.php') ?>" href="dashboard.php"><i class="bi bi-grid-1x2"></i> Dashboard</a>

        <?php if (has_role(['administrator', 'ict_manager', 'procurement', 'staff'])): ?>
            <a class="<?= nav_active('assets.php') ?>" href="assets.php"><i class="bi bi-pc-display"></i> Assets</a>
        <?php endif; ?>

        <?php if (has_role(['administrator', 'ict_manager'])): ?>
            <a class="<?= nav_active('assignments.php') ?>" href="assignments.php"><i class="bi bi-person-badge"></i> Assignments</a>
            <a class="<?= nav_active('transfers.php') ?>" href="transfers.php"><i class="bi bi-arrow-left-right"></i> Transfers</a>
        <?php endif; ?>

        <?php if (has_role(['administrator', 'ict_manager', 'procurement'])): ?>
            <a class="<?= nav_active('ai-recommendations.php') ?>" href="ai-recommendations.php"><i class="bi bi-stars"></i> AI recommendations</a>
        <?php endif; ?>

        <a class="<?= nav_active('faults.php') ?>" href="faults.php"><i class="bi bi-exclamation-triangle"></i> Fault reports</a>

        <?php if (has_role(['administrator', 'ict_manager', 'technician'])): ?>
            <a class="<?= nav_active('maintenance.php') ?>" href="maintenance.php"><i class="bi bi-wrench-adjustable"></i> Maintenance</a>
            <a class="<?= nav_active('schedules.php') ?>" href="schedules.php"><i class="bi bi-calendar-check"></i> PM schedules</a>
        <?php endif; ?>

        <?php if (has_role(['administrator', 'ict_manager', 'procurement'])): ?>
            <a class="<?= nav_active('warranties.php') ?>" href="warranties.php"><i class="bi bi-shield-check"></i> Warranties</a>
        <?php endif; ?>

        <?php if (has_role(['administrator', 'ict_manager'])): ?>
            <a class="<?= nav_active('reports.php') ?>" href="reports.php"><i class="bi bi-graph-up"></i> Reports</a>
            <a class="<?= nav_active('audit.php') ?>" href="audit.php"><i class="bi bi-journal-text"></i> Audit trail</a>
        <?php endif; ?>

        <?php if (has_role(['administrator'])): ?>
            <p class="nav-label">Administration</p>
            <a class="<?= nav_active('users.php') ?>" href="users.php"><i class="bi bi-people"></i> Users</a>
            <a class="<?= nav_active('departments.php') ?>" href="departments.php"><i class="bi bi-building"></i> Departments</a>
            <a class="<?= nav_active('locations.php') ?>" href="locations.php"><i class="bi bi-geo-alt"></i> Locations</a>
            <a class="<?= nav_active('categories.php') ?>" href="categories.php"><i class="bi bi-tags"></i> Categories</a>
        <?php endif; ?>
    </nav>
</aside>
