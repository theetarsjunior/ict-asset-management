<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();
refresh_overdue_schedules();

$pageTitle = 'Dashboard';
$user = current_user();
$pdo = db();

$counts = [
    'assets' => (int) $pdo->query('SELECT COUNT(*) FROM assets')->fetchColumn(),
    'assigned' => (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'assigned'")->fetchColumn(),
    'open_faults' => (int) $pdo->query("SELECT COUNT(*) FROM fault_reports WHERE status IN ('open','assigned','in_progress')")->fetchColumn(),
    'overdue' => (int) $pdo->query("SELECT COUNT(*) FROM maintenance_schedules WHERE status = 'overdue'")->fetchColumn(),
    'expiring_warranty' => (int) $pdo->query("SELECT COUNT(*) FROM warranties WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)")->fetchColumn(),
];

$categoryRows = $pdo->query(
    'SELECT c.category_name, COUNT(a.asset_id) AS total
     FROM asset_categories c
     LEFT JOIN assets a ON a.category_id = c.category_id
     GROUP BY c.category_id
     ORDER BY total DESC'
)->fetchAll();

$recentFaults = $pdo->query(
    'SELECT f.fault_id, f.priority, f.status, f.reported_at, a.asset_tag, a.name
     FROM fault_reports f
     JOIN assets a ON a.asset_id = f.asset_id
     ORDER BY f.reported_at DESC
     LIMIT 6'
)->fetchAll();

$myAssets = [];
$myTasks = [];
if ($user['role'] === 'staff') {
    $stmt = $pdo->prepare('SELECT * FROM assets WHERE assigned_user_id = :id ORDER BY name');
    $stmt->execute(['id' => $user['user_id']]);
    $myAssets = $stmt->fetchAll();
}
if ($user['role'] === 'technician') {
    $stmt = $pdo->prepare(
        "SELECT f.fault_id, f.description, f.priority, f.status, a.asset_tag, a.name
         FROM technician_assignments t
         JOIN fault_reports f ON f.fault_id = t.fault_id
         JOIN assets a ON a.asset_id = f.asset_id
         WHERE t.technician_id = :id AND f.status IN ('assigned','in_progress','open')
         ORDER BY t.assigned_at DESC"
    );
    $stmt->execute(['id' => $user['user_id']]);
    $myTasks = $stmt->fetchAll();
}

$upcoming = $pdo->query(
    "SELECT s.*, a.asset_tag, a.name
     FROM maintenance_schedules s
     JOIN assets a ON a.asset_id = s.asset_id
     WHERE s.status IN ('scheduled','overdue')
     ORDER BY s.due_date ASC
     LIMIT 6"
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-4 col-xl">
        <div class="stat-card stat-navy"><small>Registered assets</small><h3><?= $counts['assets'] ?></h3></div>
    </div>
    <div class="col-md-4 col-xl">
        <div class="stat-card stat-teal"><small>Currently assigned</small><h3><?= $counts['assigned'] ?></h3></div>
    </div>
    <div class="col-md-4 col-xl">
        <div class="stat-card stat-amber"><small>Open faults</small><h3><?= $counts['open_faults'] ?></h3></div>
    </div>
    <div class="col-md-4 col-xl">
        <div class="stat-card stat-wine"><small>Overdue PM</small><h3><?= $counts['overdue'] ?></h3></div>
    </div>
    <div class="col-md-4 col-xl">
        <div class="stat-card stat-slate"><small>Warranties (60 days)</small><h3><?= $counts['expiring_warranty'] ?></h3></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card panel p-3 mb-3">
            <h5>Assets by category</h5>
            <canvas id="categoryChart" height="140"></canvas>
        </div>
        <div class="card panel p-3">
            <h5>Recent fault reports</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Asset</th><th>Priority</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentFaults as $row): ?>
                        <tr>
                            <td><a href="fault-view.php?id=<?= (int) $row['fault_id'] ?>"><?= e($row['asset_tag']) ?></a><div class="small text-muted"><?= e($row['name']) ?></div></td>
                            <td><?= status_badge($row['priority']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= e(substr($row['reported_at'], 0, 16)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <?php if ($myAssets): ?>
            <div class="card panel p-3 mb-3">
                <h5>My assigned equipment</h5>
                <ul class="list-group list-group-flush">
                    <?php foreach ($myAssets as $asset): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <a href="asset-view.php?id=<?= (int)$asset['asset_id'] ?>"><?= e($asset['asset_tag']) ?> · <?= e($asset['name']) ?></a>
                            <?= status_badge($asset['status']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <?php if ($myTasks): ?>
            <div class="card panel p-3 mb-3">
                <h5>My repair tasks</h5>
                <?php foreach ($myTasks as $task): ?>
                    <a class="d-block border rounded p-2 mb-2 text-decoration-none text-dark" href="fault-view.php?id=<?= (int) $task['fault_id'] ?>">
                        <strong><?= e($task['asset_tag']) ?></strong> <?= status_badge($task['priority']) ?>
                        <div class="small"><?= e($task['name']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="card panel p-3">
            <h5>Upcoming / overdue maintenance</h5>
            <?php foreach ($upcoming as $row): ?>
                <div class="d-flex justify-content-between border-bottom py-2">
                    <div>
                        <strong><?= e($row['asset_tag']) ?></strong>
                        <div class="small text-muted"><?= e($row['title']) ?></div>
                    </div>
                    <div class="text-end">
                        <?= status_badge($row['status']) ?>
                        <div class="small"><?= e($row['due_date']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById("categoryChart");
new Chart(ctx, {
  type: "bar",
  data: {
    labels: ' . json_encode(array_column($categoryRows, 'category_name')) . ',
    datasets: [{ label: "Assets", data: ' . json_encode(array_map('intval', array_column($categoryRows, 'total'))) . ', backgroundColor: "#0f766e" }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>';
include __DIR__ . '/includes/footer.php';
