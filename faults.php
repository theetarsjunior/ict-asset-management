<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();
$pageTitle = 'Fault reports';
$pdo = db();
$user = current_user();
$troubleshooting = null;
$formAssetId = (int) post('asset_id');
$formPriority = (string) post('priority', 'medium');
$formDescription = trim((string) post('description'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assist'])) {
    verify_csrf();
    $troubleshooting = ai_troubleshoot_fault($formDescription);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'report') {
    verify_csrf();
    $assetId = $formAssetId;
    $description = $formDescription;
    $priority = $formPriority;
    $pdo->prepare(
        'INSERT INTO fault_reports (asset_id, reported_by, description, priority, status, reported_at)
         VALUES (:asset_id, :reported_by, :description, :priority, \'open\', NOW())'
    )->execute([
        'asset_id' => $assetId,
        'reported_by' => $user['user_id'],
        'description' => $description,
        'priority' => $priority,
    ]);
    $pdo->prepare("UPDATE assets SET status = 'in_repair' WHERE asset_id = :id")->execute(['id' => $assetId]);
    audit('create', 'fault', (int) $pdo->lastInsertId(), $description);
    flash('success', 'Fault report submitted.');
    redirect('faults.php');
}

if ($user['role'] === 'staff') {
    $assetStmt = $pdo->prepare('SELECT asset_id, asset_tag, name FROM assets WHERE assigned_user_id = :id ORDER BY asset_tag');
    $assetStmt->execute(['id' => $user['user_id']]);
    $assets = $assetStmt->fetchAll();
} else {
    $assets = $pdo->query('SELECT asset_id, asset_tag, name FROM assets ORDER BY asset_tag')->fetchAll();
}

$sql = 'SELECT f.*, a.asset_tag, a.name, u.full_name AS reporter
        FROM fault_reports f
        JOIN assets a ON a.asset_id = f.asset_id
        JOIN users u ON u.user_id = f.reported_by
        WHERE 1=1';
$params = [];
if ($user['role'] === 'staff') {
    $sql .= ' AND f.reported_by = :uid';
    $params['uid'] = $user['user_id'];
} elseif ($user['role'] === 'technician') {
    $sql .= ' AND (f.fault_id IN (SELECT fault_id FROM technician_assignments WHERE technician_id = :tid) OR f.status = \'open\')';
    $params['tid'] = $user['user_id'];
}
$sql .= ' ORDER BY f.reported_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$faults = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5>Report a fault</h5>
            <?php if (!$assets): ?>
                <p class="text-muted mb-0">No equipment is available for reporting under this account.</p>
            <?php else: ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="report">
                <div class="mb-2"><label class="form-label">Equipment</label>
                    <select class="form-select" name="asset_id" required>
                        <?php foreach ($assets as $row): ?>
                            <option value="<?= (int)$row['asset_id'] ?>" <?= $formAssetId === (int) $row['asset_id'] ? 'selected' : '' ?>><?= e($row['asset_tag'] . ' — ' . $row['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Priority</label>
                    <select class="form-select" name="priority">
                        <?php foreach (['low','medium','high','critical'] as $p): ?>
                            <option value="<?= $p ?>" <?= $formPriority === $p ? 'selected' : '' ?>><?= e($p) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Describe the problem</label>
                    <textarea class="form-control" name="description" rows="4" required><?= e($formDescription) ?></textarea></div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-primary" name="assist" value="1">Get troubleshooting help</button>
                    <button class="btn btn-danger">Submit report</button>
                </div>
            </form>
            <?php if ($troubleshooting): ?>
                <div class="alert alert-info mt-3 mb-0" role="status">
                    <strong>Suggested category: <?= e($troubleshooting['category']) ?></strong>
                    <div class="small mb-2"><?= e($troubleshooting['reason']) ?></div>
                    <p class="small fw-semibold mb-1">Checks to try</p>
                    <ul class="small mb-2"><?php foreach ($troubleshooting['checks'] as $check): ?><li><?= e($check) ?></li><?php endforeach; ?></ul>
                    <div class="small">These suggestions are automated and may not identify the cause. Stop if anything seems unsafe and contact ICT; submit a report if the problem continues.</div>
                </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>Fault list</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Asset</th><th>AI category</th><th>Priority</th><th>Status</th><th>Reporter</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($faults as $row): ?>
                        <?php $classification = ai_classify_fault($row['description']); ?>
                        <tr>
                            <td><a href="fault-view.php?id=<?= (int)$row['fault_id'] ?>"><?= e($row['asset_tag']) ?></a>
                                <div class="small text-muted"><?= e($row['name']) ?></div></td>
                            <td><span class="fw-semibold"><?= e($classification['category']) ?></span><div class="small text-muted"><?= e($classification['confidence']) ?></div></td>
                            <td><?= status_badge($row['priority']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td><?= e($row['reporter']) ?></td>
                            <td><?= e(substr($row['reported_at'], 0, 16)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
