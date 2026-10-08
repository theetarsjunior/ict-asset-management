<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager']);
refresh_overdue_schedules();
$pageTitle = 'Reports';
$pdo = db();

$byCategory = $pdo->query(
    'SELECT c.category_name, COUNT(a.asset_id) AS total,
            SUM(CASE WHEN a.status = \'assigned\' THEN 1 ELSE 0 END) AS assigned_count
     FROM asset_categories c
     LEFT JOIN assets a ON a.category_id = c.category_id
     GROUP BY c.category_id
     ORDER BY c.category_name'
)->fetchAll();

$byLocation = $pdo->query(
    'SELECT COALESCE(l.location_name, \'Unassigned\') AS location_name, COUNT(a.asset_id) AS total
     FROM assets a
     LEFT JOIN locations l ON l.location_id = a.location_id
     GROUP BY l.location_id
     ORDER BY total DESC'
)->fetchAll();

$byDepartment = $pdo->query(
    'SELECT COALESCE(d.department_name, \'Unassigned\') AS department_name, COUNT(a.asset_id) AS total
     FROM assets a
     LEFT JOIN departments d ON d.department_id = a.department_id
     GROUP BY d.department_id
     ORDER BY total DESC'
)->fetchAll();

$faulty = $pdo->query(
    "SELECT a.asset_tag, a.name, f.priority, f.status, f.reported_at
     FROM fault_reports f
     JOIN assets a ON a.asset_id = f.asset_id
     WHERE f.status IN ('open','assigned','in_progress')
     ORDER BY FIELD(f.priority,'critical','high','medium','low'), f.reported_at"
)->fetchAll();

$costs = $pdo->query(
    'SELECT DATE_FORMAT(completed_at, \'%Y-%m\') AS month_key, SUM(cost) AS total_cost, COUNT(*) AS jobs
     FROM maintenance_records
     GROUP BY DATE_FORMAT(completed_at, \'%Y-%m\')
     ORDER BY month_key DESC'
)->fetchAll();

$overdue = $pdo->query(
    "SELECT s.*, a.asset_tag, a.name
     FROM maintenance_schedules s
     JOIN assets a ON a.asset_id = s.asset_id
     WHERE s.status = 'overdue'
     ORDER BY s.due_date"
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <p class="text-muted mb-0">Inventory, faults, maintenance costs and overdue preventive work.</p>
    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">Print report</button>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card panel p-3">
            <h5>Inventory by category</h5>
            <table class="table table-sm"><thead><tr><th>Category</th><th>Total</th><th>Assigned</th></tr></thead>
            <tbody>
            <?php foreach ($byCategory as $row): ?>
                <tr><td><?= e($row['category_name']) ?></td><td><?= (int)$row['total'] ?></td><td><?= (int)$row['assigned_count'] ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card panel p-3">
            <h5>Equipment by location</h5>
            <table class="table table-sm"><thead><tr><th>Location</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($byLocation as $row): ?>
                <tr><td><?= e($row['location_name']) ?></td><td><?= (int)$row['total'] ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card panel p-3">
            <h5>Equipment by department</h5>
            <table class="table table-sm"><thead><tr><th>Department</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($byDepartment as $row): ?>
                <tr><td><?= e($row['department_name']) ?></td><td><?= (int)$row['total'] ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card panel p-3">
            <h5>Maintenance costs</h5>
            <table class="table table-sm"><thead><tr><th>Month</th><th>Jobs</th><th>Cost (KSh)</th></tr></thead>
            <tbody>
            <?php foreach ($costs as $row): ?>
                <tr><td><?= e($row['month_key']) ?></td><td><?= (int)$row['jobs'] ?></td><td><?= e(number_format((float)$row['total_cost'], 2)) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card panel p-3">
            <h5>Faulty equipment</h5>
            <table class="table table-sm"><thead><tr><th>Asset</th><th>Priority</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($faulty as $row): ?>
                <tr>
                    <td><?= e($row['asset_tag']) ?><div class="small text-muted"><?= e($row['name']) ?></div></td>
                    <td><?= status_badge($row['priority']) ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card panel p-3">
            <h5>Overdue preventive maintenance</h5>
            <table class="table table-sm"><thead><tr><th>Due</th><th>Asset</th><th>Task</th></tr></thead>
            <tbody>
            <?php foreach ($overdue as $row): ?>
                <tr><td><?= e($row['due_date']) ?></td><td><?= e($row['asset_tag']) ?></td><td><?= e($row['title']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$overdue): ?><tr><td colspan="3" class="text-muted">No overdue tasks.</td></tr><?php endif; ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
