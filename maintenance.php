<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager', 'technician']);
$pageTitle = 'Maintenance records';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->prepare(
        'INSERT INTO maintenance_records (asset_id, technician_id, schedule_id, maintenance_type, diagnosis, work_done, cost, parts_used, completed_at)
         VALUES (:asset_id, :technician_id, :schedule_id, :maintenance_type, :diagnosis, :work_done, :cost, :parts_used, NOW())'
    )->execute([
        'asset_id' => (int) post('asset_id'),
        'technician_id' => current_user()['user_id'],
        'schedule_id' => post('schedule_id') !== '' ? (int) post('schedule_id') : null,
        'maintenance_type' => post('maintenance_type'),
        'diagnosis' => trim((string) post('diagnosis')),
        'work_done' => trim((string) post('work_done')),
        'cost' => post('cost') !== '' ? post('cost') : 0,
        'parts_used' => trim((string) post('parts_used')),
    ]);
    if (post('schedule_id') !== '') {
        $pdo->prepare("UPDATE maintenance_schedules SET status = 'completed' WHERE schedule_id = :id")
            ->execute(['id' => (int) post('schedule_id')]);
        $pdo->prepare("UPDATE assets SET status = IF(assigned_user_id IS NULL, 'available', 'assigned') WHERE asset_id = :id")
            ->execute(['id' => (int) post('asset_id')]);
    }
    audit('create', 'maintenance', (int) $pdo->lastInsertId(), (string) post('maintenance_type'));
    flash('success', 'Maintenance activity recorded.');
    redirect('maintenance.php');
}

$assets = $pdo->query('SELECT asset_id, asset_tag, name FROM assets ORDER BY asset_tag')->fetchAll();
$schedules = $pdo->query(
    "SELECT s.schedule_id, s.title, a.asset_tag FROM maintenance_schedules s
     JOIN assets a ON a.asset_id = s.asset_id
     WHERE s.status IN ('scheduled','overdue') ORDER BY s.due_date"
)->fetchAll();
$rows = $pdo->query(
    'SELECT m.*, a.asset_tag, a.name, u.full_name
     FROM maintenance_records m
     JOIN assets a ON a.asset_id = m.asset_id
     LEFT JOIN users u ON u.user_id = m.technician_id
     ORDER BY m.completed_at DESC'
)->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5>Record maintenance</h5>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label">Asset</label>
                    <select class="form-select" name="asset_id" required>
                        <?php foreach ($assets as $row): ?>
                            <option value="<?= (int)$row['asset_id'] ?>"><?= e($row['asset_tag'] . ' — ' . $row['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Type</label>
                    <select class="form-select" name="maintenance_type">
                        <option value="preventive">Preventive</option>
                        <option value="corrective">Corrective</option>
                    </select></div>
                <div class="mb-2"><label class="form-label">Linked schedule (optional)</label>
                    <select class="form-select" name="schedule_id">
                        <option value="">None</option>
                        <?php foreach ($schedules as $row): ?>
                            <option value="<?= (int)$row['schedule_id'] ?>"><?= e($row['asset_tag'] . ' — ' . $row['title']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Diagnosis / findings</label><textarea class="form-control" name="diagnosis"></textarea></div>
                <div class="mb-2"><label class="form-label">Work done</label><textarea class="form-control" name="work_done" required></textarea></div>
                <div class="mb-2"><label class="form-label">Parts used</label><input class="form-control" name="parts_used"></div>
                <div class="mb-3"><label class="form-label">Cost (KSh)</label><input class="form-control" type="number" step="0.01" name="cost" value="0"></div>
                <button class="btn btn-primary">Save record</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>History</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Date</th><th>Asset</th><th>Type</th><th>Technician</th><th>Cost</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e(substr($row['completed_at'], 0, 16)) ?></td>
                            <td><?= e($row['asset_tag']) ?><div class="small text-muted"><?= e($row['work_done']) ?></div></td>
                            <td><?= e($row['maintenance_type']) ?></td>
                            <td><?= e($row['full_name'] ?? '—') ?></td>
                            <td><?= e(number_format((float)$row['cost'], 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
