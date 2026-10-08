<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager']);
$pageTitle = 'Asset transfers';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $assetId = (int) post('asset_id');
    $toLocation = post('to_location_id') !== '' ? (int) post('to_location_id') : null;
    $toDept = post('to_department_id') !== '' ? (int) post('to_department_id') : null;
    $reason = trim((string) post('reason'));

    $stmt = $pdo->prepare('SELECT * FROM assets WHERE asset_id = :id');
    $stmt->execute(['id' => $assetId]);
    $asset = $stmt->fetch();
    if ($asset) {
        $pdo->prepare(
            'INSERT INTO asset_transfers (asset_id, from_location_id, to_location_id, from_department_id, to_department_id, transferred_by, transfer_date, reason)
             VALUES (:asset_id, :from_location_id, :to_location_id, :from_department_id, :to_department_id, :transferred_by, NOW(), :reason)'
        )->execute([
            'asset_id' => $assetId,
            'from_location_id' => $asset['location_id'],
            'to_location_id' => $toLocation,
            'from_department_id' => $asset['department_id'],
            'to_department_id' => $toDept,
            'transferred_by' => current_user()['user_id'],
            'reason' => $reason,
        ]);
        $pdo->prepare('UPDATE assets SET location_id = :loc, department_id = :dept WHERE asset_id = :id')
            ->execute(['loc' => $toLocation, 'dept' => $toDept, 'id' => $assetId]);
        audit('transfer', 'asset', $assetId, $reason);
        flash('success', 'Transfer recorded and previous location retained in history.');
    }
    redirect('transfers.php');
}

$assets = $pdo->query('SELECT asset_id, asset_tag, name FROM assets ORDER BY asset_tag')->fetchAll();
$locations = $pdo->query('SELECT * FROM locations ORDER BY location_name')->fetchAll();
$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
$rows = $pdo->query(
    'SELECT t.*, a.asset_tag, a.name, fl.location_name AS from_loc, tl.location_name AS to_loc,
            fd.department_name AS from_dept, td.department_name AS to_dept
     FROM asset_transfers t
     JOIN assets a ON a.asset_id = t.asset_id
     LEFT JOIN locations fl ON fl.location_id = t.from_location_id
     LEFT JOIN locations tl ON tl.location_id = t.to_location_id
     LEFT JOIN departments fd ON fd.department_id = t.from_department_id
     LEFT JOIN departments td ON td.department_id = t.to_department_id
     ORDER BY t.transfer_date DESC'
)->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5>Transfer asset</h5>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label">Asset</label>
                    <select class="form-select" name="asset_id" required>
                        <?php foreach ($assets as $row): ?>
                            <option value="<?= (int)$row['asset_id'] ?>"><?= e($row['asset_tag'] . ' — ' . $row['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">New location</label>
                    <select class="form-select" name="to_location_id">
                        <option value="">None</option>
                        <?php foreach ($locations as $row): ?>
                            <option value="<?= (int)$row['location_id'] ?>"><?= e($row['location_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">New department</label>
                    <select class="form-select" name="to_department_id">
                        <option value="">None</option>
                        <?php foreach ($departments as $row): ?>
                            <option value="<?= (int)$row['department_id'] ?>"><?= e($row['department_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Reason</label><input class="form-control" name="reason" required></div>
                <button class="btn btn-primary">Save transfer</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>Transfer history</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Asset</th><th>From</th><th>To</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['asset_tag']) ?></td>
                            <td><?= e(($row['from_loc'] ?? '—') . ' / ' . ($row['from_dept'] ?? '—')) ?></td>
                            <td><?= e(($row['to_loc'] ?? '—') . ' / ' . ($row['to_dept'] ?? '—')) ?></td>
                            <td><?= e($row['transfer_date']) ?><div class="small text-muted"><?= e($row['reason']) ?></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
