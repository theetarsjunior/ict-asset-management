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
    'available' => (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'available'")->fetchColumn(),
    'maintenance' => (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status IN ('in_repair','in_maintenance')")->fetchColumn(),
    'open_faults' => (int) $pdo->query("SELECT COUNT(*) FROM fault_reports WHERE status IN ('open','assigned','in_progress')")->fetchColumn(),
    'overdue' => (int) $pdo->query("SELECT COUNT(*) FROM maintenance_schedules WHERE status = 'overdue'")->fetchColumn(),
    'expiring_warranty' => (int) $pdo->query("SELECT COUNT(*) FROM warranties WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)")->fetchColumn(),
];

$statusRows = $pdo->query(
    "SELECT status, COUNT(*) AS total FROM assets
     WHERE status IN ('assigned','available','in_repair','in_maintenance')
     GROUP BY status"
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

$recentActivity = $pdo->query(
    'SELECT action, entity_type, details, created_at FROM audit_logs ORDER BY created_at DESC LIMIT 4'
)->fetchAll();

$priorityFault = $pdo->query(
    "SELECT f.fault_id, f.priority, a.asset_tag, a.name
     FROM fault_reports f JOIN assets a ON a.asset_id = f.asset_id
     WHERE f.status IN ('open','assigned','in_progress')
     ORDER BY FIELD(f.priority, 'critical','high','medium','low'), f.reported_at ASC LIMIT 1"
)->fetch();
$qrAsset = $pdo->query('SELECT asset_id, asset_tag, name FROM assets ORDER BY asset_id LIMIT 1')->fetch();
$recommendationText = 'Review available equipment against current department requests and upcoming maintenance.';
$recommendationHref = has_role(['administrator', 'ict_manager', 'procurement']) ? 'ai-recommendations.php' : 'faults.php';
$recommendationLabel = 'Explore recommendations';
if ($priorityFault) {
    $recommendationText = 'Review ' . $priorityFault['asset_tag'] . ' (' . $priorityFault['priority'] . ' priority) and confirm technician follow-up.';
    $recommendationHref = 'fault-view.php?id=' . (int) $priorityFault['fault_id'];
    $recommendationLabel = 'View fault details';
} elseif ($counts['overdue'] > 0 && $upcoming) {
    $recommendationText = 'Schedule ' . $upcoming[0]['asset_tag'] . ' for ' . $upcoming[0]['title'] . ' maintenance.';
    $recommendationHref = 'schedules.php';
    $recommendationLabel = 'Review schedule';
}

include __DIR__ . '/includes/header.php';
?>

<div class="dashboard-heading d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div><p class="eyebrow mb-1">ICT EQUIPMENT ALLOCATION AND TRACKING</p><h2 class="h3 mb-1">Welcome, <?= e(explode(' ', trim($user['full_name']))[0]) ?>!</h2><p class="text-muted mb-0">Manage and track ICT equipment efficiently.</p></div>
    <div class="date-chip"><i class="bi bi-calendar3 me-2"></i><?= e(date('l, j F Y')) ?></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg"><div class="dashboard-stat stat-blue"><span class="stat-icon"><i class="bi bi-pc-display"></i></span><div><small>Total equipment</small><strong><?= $counts['assets'] ?></strong></div></div></div>
    <div class="col-6 col-lg"><div class="dashboard-stat stat-green"><span class="stat-icon"><i class="bi bi-check-lg"></i></span><div><small>Allocated</small><strong><?= $counts['assigned'] ?></strong></div></div></div>
    <div class="col-6 col-lg"><div class="dashboard-stat stat-orange"><span class="stat-icon"><i class="bi bi-wrench-adjustable"></i></span><div><small>Under maintenance</small><strong><?= $counts['maintenance'] ?></strong></div></div></div>
    <div class="col-6 col-lg"><div class="dashboard-stat stat-purple"><span class="stat-icon"><i class="bi bi-exclamation-triangle"></i></span><div><small>Reported faults</small><strong><?= $counts['open_faults'] ?></strong></div></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <section class="card panel p-3 dashboard-panel h-100">
            <h3 class="panel-title"><i class="bi bi-bar-chart-fill text-primary"></i>Equipment overview</h3>
            <div class="chart-wrap"><canvas id="statusChart" aria-label="Equipment allocation status chart"></canvas></div>
            <div class="chart-legend"><span><i class="legend-dot dot-blue"></i>Allocated</span><span><i class="legend-dot dot-green"></i>Available</span><span><i class="legend-dot dot-orange"></i>Maintenance</span></div>
        </section>
    </div>
    <div class="col-lg-7">
        <section class="card panel p-3 dashboard-panel ai-feature h-100">
            <div class="ai-symbol"><i class="bi bi-stars"></i></div>
            <div class="ai-copy"><h3 class="panel-title"><i class="bi bi-lightbulb-fill text-primary"></i>AI recommendation</h3>
                <strong>Recommended action</strong>
                <p><?= e($recommendationText) ?></p>
                <a class="btn btn-primary btn-sm" href="<?= e($recommendationHref) ?>"><?= e($recommendationLabel) ?> <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
        </section>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card panel p-3 dashboard-panel h-100">
            <div class="d-flex justify-content-between align-items-center mb-1"><h3 class="panel-title mb-0"><i class="bi bi-clock-history text-primary"></i>Recent activities</h3><?php if (has_role(['administrator','ict_manager'])): ?><a class="small" href="audit.php">View all <i class="bi bi-arrow-right"></i></a><?php endif; ?></div>
            <?php foreach ($recentActivity as $row): ?>
                <div class="activity-row"><span class="activity-icon"><i class="bi bi-<?= $row['entity_type'] === 'fault' ? 'exclamation-triangle' : ($row['entity_type'] === 'asset' ? 'pc-display' : 'arrow-left-right') ?>"></i></span><div class="activity-description"><strong><?= e(ucfirst(str_replace('_', ' ', $row['action']))) ?> <?= e(str_replace('_', ' ', $row['entity_type'])) ?></strong><small><?= e($row['details'] ?: 'System record updated') ?></small></div><time><?= e(date('M j, H:i', strtotime($row['created_at']))) ?></time></div>
            <?php endforeach; ?>
            <?php if (!$recentActivity): ?><p class="text-muted mb-0 py-3">Activity will appear here as equipment is updated.</p><?php endif; ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="card panel p-3 dashboard-panel h-100">
            <h3 class="panel-title"><i class="bi bi-qr-code text-primary"></i>Asset QR code</h3>
            <?php if ($qrAsset): ?>
                <div class="qr-content"><div><p class="small text-muted mb-2">Scan to identify this equipment.</p><a href="asset-view.php?id=<?= (int) $qrAsset['asset_id'] ?>" class="small fw-semibold text-decoration-none"><?= e($qrAsset['asset_tag']) ?> · <?= e($qrAsset['name']) ?></a><img class="qr-image" src="<?= e(asset_qr_url($qrAsset['asset_tag'])) ?>" alt="QR code for <?= e($qrAsset['asset_tag']) ?>"></div><a class="btn btn-primary btn-sm align-self-end" href="asset-view.php?id=<?= (int) $qrAsset['asset_id'] ?>"><i class="bi bi-box-arrow-up-right me-1"></i>View asset</a></div>
            <?php else: ?><p class="text-muted mb-0">Register an asset to generate its QR code.</p><?php endif; ?>
        </section>
    </div>
</div>

<?php if ($myAssets || $myTasks || $upcoming): ?>
<div class="row g-3 mt-0">
    <?php if ($myAssets): ?><div class="col-lg-6"><section class="card panel p-3 h-100"><h3 class="panel-title">My assigned equipment</h3><?php foreach ($myAssets as $asset): ?><div class="recommendation-row"><a href="asset-view.php?id=<?= (int) $asset['asset_id'] ?>"><?= e($asset['asset_tag']) ?> · <?= e($asset['name']) ?></a> <?= status_badge($asset['status']) ?></div><?php endforeach; ?></section></div><?php endif; ?>
    <?php if ($myTasks): ?><div class="col-lg-6"><section class="card panel p-3 h-100"><h3 class="panel-title">My repair tasks</h3><?php foreach ($myTasks as $task): ?><a class="recommendation-row d-block text-decoration-none" href="fault-view.php?id=<?= (int) $task['fault_id'] ?>"><strong><?= e($task['asset_tag']) ?></strong> <?= status_badge($task['priority']) ?><div class="small text-muted"><?= e($task['name']) ?></div></a><?php endforeach; ?></section></div><?php endif; ?>
    <?php if ($upcoming): ?><div class="col-lg-6"><section class="card panel p-3 h-100"><h3 class="panel-title">Upcoming / overdue maintenance</h3><?php foreach ($upcoming as $row): ?><div class="recommendation-row d-flex justify-content-between"><div><strong><?= e($row['asset_tag']) ?></strong><div class="small text-muted"><?= e($row['title']) ?></div></div><div class="text-end"><?= status_badge($row['status']) ?><div class="small"><?= e($row['due_date']) ?></div></div></div><?php endforeach; ?></section></div><?php endif; ?>
</div>
<?php endif; ?>

<?php
$extraScripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById("statusChart");
new Chart(ctx, {
    type: "doughnut",
  data: {
        labels: ["Allocated", "Available", "Maintenance"],
        datasets: [{ data: [' . $counts['assigned'] . ', ' . $counts['available'] . ', ' . $counts['maintenance'] . '], backgroundColor: ["#1268e8", "#16a878", "#ff9b23"], borderWidth: 0, hoverOffset: 4 }]
  },
    options: { maintainAspectRatio: false, cutout: "68%", plugins: { legend: { display: false } } }
});
</script>';
include __DIR__ . '/includes/footer.php';
