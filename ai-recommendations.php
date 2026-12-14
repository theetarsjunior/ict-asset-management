<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager', 'procurement']);
refresh_overdue_schedules();
$pageTitle = 'AI Recommendations';
$pdo = db();

$categories = $pdo->query(
        "SELECT c.category_name,
            COUNT(CASE WHEN a.status IN ('assigned','available','in_repair','in_maintenance') THEN a.asset_id END) AS total,
            SUM(CASE WHEN a.status = 'assigned' THEN 1 ELSE 0 END) AS assigned_count,
            SUM(CASE WHEN a.status = 'available' THEN 1 ELSE 0 END) AS available_count
     FROM asset_categories c
     LEFT JOIN assets a ON a.category_id = c.category_id
     GROUP BY c.category_id, c.category_name
     ORDER BY total DESC"
)->fetchAll();

$faults = $pdo->query(
    "SELECT f.fault_id, f.description, f.priority, f.status, f.reported_at,
            a.asset_tag, a.name
     FROM fault_reports f
     JOIN assets a ON a.asset_id = f.asset_id
     WHERE f.status IN ('open','assigned','in_progress')
     ORDER BY FIELD(f.priority, 'critical','high','medium','low'), f.reported_at ASC
     LIMIT 12"
)->fetchAll();
$priorityFaults = array_values(array_filter($faults, static fn(array $fault): bool => in_array($fault['priority'], ['critical', 'high'], true)));

$assetHistory = $pdo->query(
    'SELECT a.asset_id, a.asset_tag, a.name, a.status, a.condition_note, a.purchase_cost,
            COUNT(DISTINCT f.fault_id) AS fault_count,
            COUNT(DISTINCT m.maintenance_id) AS maintenance_count,
            (SELECT COALESCE(SUM(m2.cost), 0) FROM maintenance_records m2 WHERE m2.asset_id = a.asset_id) AS maintenance_cost,
            MAX(m.completed_at) AS last_maintenance
     FROM assets a
     LEFT JOIN fault_reports f ON f.asset_id = a.asset_id
     LEFT JOIN maintenance_records m ON m.asset_id = a.asset_id
     GROUP BY a.asset_id, a.asset_tag, a.name, a.status, a.condition_note, a.purchase_cost
     ORDER BY fault_count DESC, maintenance_count DESC'
)->fetchAll();

$underused = $pdo->query(
    "SELECT a.asset_tag, a.name, a.created_at, COALESCE(d.department_name, 'Unassigned') AS department_name
     FROM assets a
     LEFT JOIN departments d ON d.department_id = a.department_id
     WHERE a.status = 'available'
       AND a.created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)
       AND NOT EXISTS (SELECT 1 FROM asset_assignments aa WHERE aa.asset_id = a.asset_id)
     ORDER BY a.created_at ASC
     LIMIT 8"
)->fetchAll();

$schedules = $pdo->query(
    "SELECT s.schedule_id, s.title, s.due_date, s.status, a.asset_tag, a.name, a.condition_note
     FROM maintenance_schedules s
     JOIN assets a ON a.asset_id = s.asset_id
     WHERE s.status IN ('scheduled','overdue')
     ORDER BY FIELD(s.status, 'overdue','scheduled'), s.due_date ASC
     LIMIT 10"
)->fetchAll();

$departmentBalance = $pdo->query(
    'SELECT d.department_name,
            (SELECT COUNT(*) FROM users u WHERE u.department_id = d.department_id AND u.is_active = 1) AS staff_count,
            (SELECT COUNT(*) FROM assets a WHERE a.department_id = d.department_id AND a.status = \'assigned\') AS assigned_count,
            (SELECT COUNT(*) FROM assets a WHERE a.department_id = d.department_id AND a.status = \'available\') AS available_count
     FROM departments d
     ORDER BY d.department_name'
)->fetchAll();

$sourceDepartment = null;
$targetDepartment = null;
$sourceRatio = -1;
$targetRatio = INF;
foreach ($departmentBalance as $department) {
    $staffCount = (int) $department['staff_count'];
    if ($staffCount === 0) {
        continue;
    }
    $ratio = (int) $department['assigned_count'] / $staffCount;
    if ((int) $department['available_count'] > 0 && $ratio > $sourceRatio) {
        $sourceDepartment = $department;
        $sourceRatio = $ratio;
    }
    if ($ratio < $targetRatio) {
        $targetDepartment = $department;
        $targetRatio = $ratio;
    }
}
$transferSuggestion = $sourceDepartment && $targetDepartment
    && $sourceDepartment['department_name'] !== $targetDepartment['department_name']
    && $sourceRatio > $targetRatio;

$faultTotals = $pdo->query(
    "SELECT a.asset_tag, a.name, COUNT(f.fault_id) AS fault_count
     FROM assets a
     JOIN fault_reports f ON f.asset_id = a.asset_id
     GROUP BY a.asset_id, a.asset_tag, a.name
     HAVING COUNT(f.fault_id) >= 2
     ORDER BY fault_count DESC
     LIMIT 8"
)->fetchAll();

$utilisation = array_sum(array_map(static fn(array $row): int => (int) $row['assigned_count'], $categories));
$fleetSize = array_sum(array_map(static fn(array $row): int => (int) $row['total'], $categories));
$utilisationRate = $fleetSize > 0 ? round($utilisation / $fleetSize * 100) : 0;
$replacementCandidates = array_values(array_filter($assetHistory, static function (array $asset): bool {
    $purchaseCost = (float) ($asset['purchase_cost'] ?? 0);
    $repairCostIsHigh = $purchaseCost > 0 && (float) $asset['maintenance_cost'] >= $purchaseCost * 0.4;
    return $asset['condition_note'] === 'poor' || (int) $asset['fault_count'] >= 3 || $repairCostIsHigh;
}));

include __DIR__ . '/includes/header.php';
?>
<div class="page-intro d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <p class="eyebrow mb-1">Decision support</p>
        <h2 class="h4 mb-1">Equipment intelligence</h2>
        <p class="text-muted mb-0">Explainable recommendations from your inventory, fault and maintenance history. Review before acting.</p>
    </div>
    <span class="badge text-bg-info"><i class="bi bi-lightbulb me-1"></i>Rule-based analysis</span>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="insight-stat"><span>Fleet utilisation</span><strong><?= $utilisationRate ?>%</strong><small><?= $utilisation ?> of <?= $fleetSize ?> assets assigned</small></div></div>
    <div class="col-sm-6 col-xl-3"><div class="insight-stat"><span>Open faults reviewed</span><strong><?= count($faults) ?></strong><small>Priority ordered for attention</small></div></div>
    <div class="col-sm-6 col-xl-3"><div class="insight-stat"><span>Assets to assess</span><strong><?= count($replacementCandidates) ?></strong><small>Condition, repeat faults or repair cost</small></div></div>
    <div class="col-sm-6 col-xl-3"><div class="insight-stat"><span>Long-idle assets</span><strong><?= count($underused) ?></strong><small>Available 90+ days, never assigned</small></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-box-arrow-in-right text-primary me-2"></i>1. Allocation recommendations</h3>
            <p class="small text-muted">Available stock and current assignment mix by equipment type.</p>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Equipment type</th><th>Assigned</th><th>Available</th><th>Suggestion</th></tr></thead><tbody>
            <?php foreach ($categories as $row): $assigned = (int) $row['assigned_count']; $available = (int) $row['available_count']; ?>
                <tr><td><?= e($row['category_name']) ?></td><td><?= $assigned ?></td><td><?= $available ?></td><td class="small"><?= $available > 0 ? 'Review available stock for pending requests' : ($assigned > 0 ? 'Monitor demand before the next allocation' : 'No allocation history yet') ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-wrench-adjustable-circle text-warning me-2"></i>2. Fault classification and priority</h3>
            <p class="small text-muted">Text matches suggest a fault category; existing priority remains authoritative.</p>
            <?php foreach ($faults as $fault): $classification = ai_classify_fault($fault['description']); ?>
                <div class="recommendation-row">
                    <div class="d-flex justify-content-between gap-2"><a href="fault-view.php?id=<?= (int) $fault['fault_id'] ?>"><strong><?= e($fault['asset_tag']) ?></strong></a><?= status_badge($fault['priority']) ?></div>
                    <div class="small"><?= e($classification['category']) ?> <span class="text-muted">· <?= e($classification['reason']) ?></span></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$faults): ?><p class="text-muted mb-0">No active fault reports to classify.</p><?php endif; ?>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-activity text-danger me-2"></i>3. Maintenance recommendations</h3>
            <p class="small text-muted">Overdue work comes first; poor-condition assets should be inspected with their next service.</p>
            <?php foreach ($schedules as $row): ?>
                <div class="recommendation-row d-flex justify-content-between gap-3">
                    <div><strong><?= e($row['asset_tag']) ?> · <?= e($row['title']) ?></strong><div class="small text-muted"><?= e($row['name']) ?><?= $row['condition_note'] === 'poor' ? ' · Poor condition: inspect for repair or replacement' : '' ?></div></div>
                    <div class="text-end text-nowrap"><?= status_badge($row['status']) ?><div class="small"><?= e($row['due_date']) ?></div></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$schedules): ?><p class="text-muted mb-0">No pending maintenance schedules.</p><?php endif; ?>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-exclamation-diamond text-danger me-2"></i>9. Maintenance priority recommendations</h3>
            <p class="small text-muted">Critical and high-priority active reports are surfaced first for technician review.</p>
            <?php foreach (array_slice($priorityFaults, 0, 6) as $fault): ?>
                <div class="recommendation-row d-flex justify-content-between gap-3"><div><a href="fault-view.php?id=<?= (int) $fault['fault_id'] ?>"><strong><?= e($fault['asset_tag']) ?></strong></a><div class="small text-muted"><?= e($fault['name']) ?> · <?= e(substr($fault['reported_at'], 0, 10)) ?></div></div><?= status_badge($fault['priority']) ?></div>
            <?php endforeach; ?>
            <?php if (!$priorityFaults): ?><p class="text-muted mb-0">No active critical or high-priority fault reports.</p><?php endif; ?>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-bar-chart-line text-primary me-2"></i>4. Usage analysis and 5. Underutilised equipment</h3>
            <p class="small text-muted">Overall assignment rate: <?= $utilisationRate ?>%. Idle flag means available for 90+ days with no assignment record.</p>
            <?php foreach ($underused as $row): ?>
                <div class="recommendation-row"><strong><?= e($row['asset_tag']) ?> · <?= e($row['name']) ?></strong><div class="small text-muted">Available in <?= e($row['department_name']) ?> since <?= e(substr($row['created_at'], 0, 10)) ?>. Review need or reassign.</div></div>
            <?php endforeach; ?>
            <?php if (!$underused): ?><p class="text-muted mb-0">No long-idle assets meet this rule.</p><?php endif; ?>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-clock-history text-primary me-2"></i>6. Maintenance history and 7. Repeat faults</h3>
            <?php foreach (array_slice($assetHistory, 0, 6) as $asset): ?>
                <div class="recommendation-row d-flex justify-content-between gap-3"><div><strong><?= e($asset['asset_tag']) ?></strong><div class="small text-muted"><?= (int) $asset['maintenance_count'] ?> service record(s)<?= $asset['last_maintenance'] ? ' · Last: ' . e(substr($asset['last_maintenance'], 0, 10)) : ' · No service history' ?></div></div><div class="text-end small"><?= (int) $asset['fault_count'] ?> fault(s)<div>KSh <?= e(number_format((float) $asset['maintenance_cost'], 0)) ?></div></div></div>
            <?php endforeach; ?>
            <?php if ($faultTotals): ?><p class="small fw-semibold mt-2 mb-1">Repeat-fault assets</p><?php foreach ($faultTotals as $row): ?><div class="small"><?= e($row['asset_tag']) ?> · <?= (int) $row['fault_count'] ?> reports</div><?php endforeach; ?><?php endif; ?>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-arrow-left-right text-success me-2"></i>8. Department redistribution review</h3>
            <p class="small text-muted">Compare assigned equipment with active staff, then review spare stock before any transfer.</p>
            <?php if ($transferSuggestion): ?>
                <div class="alert alert-light border small py-2">Review one available asset from <strong><?= e($sourceDepartment['department_name']) ?></strong> for possible transfer to <strong><?= e($targetDepartment['department_name']) ?></strong>. Confirm local demand before acting.</div>
            <?php else: ?>
                <p class="small text-muted">Current staffing and spare-stock records do not support a clear transfer candidate.</p>
            <?php endif; ?>
            <?php foreach ($departmentBalance as $row): $staffCount = (int) $row['staff_count']; $ratio = $staffCount > 0 ? round((int) $row['assigned_count'] / $staffCount, 2) : null; ?>
                <div class="recommendation-row d-flex justify-content-between gap-3"><div><strong><?= e($row['department_name']) ?></strong><div class="small text-muted"><?= $staffCount ?> staff · <?= (int) $row['available_count'] ?> available</div></div><div class="text-end small"><?= $ratio === null ? 'No staff data' : e((string) $ratio) . ' assigned / staff' ?></div></div>
            <?php endforeach; ?>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="card panel p-3 h-100">
            <h3 class="h6"><i class="bi bi-arrow-repeat text-danger me-2"></i>10. Replacement assessment</h3>
            <p class="small text-muted">Flagged by poor condition, three or more reported faults, or recorded repairs reaching 40% of purchase cost. Assessment only.</p>
            <?php foreach (array_slice($replacementCandidates, 0, 8) as $asset): ?>
                <div class="recommendation-row d-flex justify-content-between gap-3"><div><a href="asset-view.php?id=<?= (int) $asset['asset_id'] ?>"><strong><?= e($asset['asset_tag']) ?></strong></a><div class="small text-muted"><?= e($asset['name']) ?> · <?= e($asset['condition_note']) ?> condition · <?= (int) $asset['fault_count'] ?> fault(s)</div></div><div class="small text-end">KSh <?= e(number_format((float) $asset['maintenance_cost'], 0)) ?> repair</div></div>
            <?php endforeach; ?>
            <?php if (!$replacementCandidates): ?><p class="text-muted mb-0">No assets currently meet the replacement review rules.</p><?php endif; ?>
        </section>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>