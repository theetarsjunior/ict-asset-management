<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager', 'technician']);
refresh_overdue_schedules();
$pageTitle = 'Preventive maintenance schedules';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (post('action') === 'create') {
        $pdo->prepare(
            'INSERT INTO maintenance_schedules (asset_id, title, frequency_days, due_date, status, notes, created_by)
             VALUES (:asset_id, :title, :frequency_days, :due_date, \'scheduled\', :notes, :created_by)'
        )->execute([
            'asset_id' => (int) post('asset_id'),
            'title' => trim((string) post('title')),
            'frequency_days' => (int) post('frequency_days'),
            'due_date' => post('due_date'),
            'notes' => trim((string) post('notes')),
            'created_by' => current_user()['user_id'],
        ]);
        audit('create', 'schedule', (int) $pdo->lastInsertId(), (string) post('title'));
        flash('success', 'Maintenance schedule created.');
    } elseif (post('action') === 'cancel') {
        $id = (int) post('schedule_id');
        $pdo->prepare("UPDATE maintenance_schedules SET status = 'cancelled' WHERE schedule_id = :id")->execute(['id' => $id]);
        audit('update', 'schedule', $id, 'cancelled');
        flash('success', 'Schedule cancelled.');
    }
    redirect('schedules.php');
}

$assets = $pdo->query('SELECT asset_id, asset_tag, name FROM assets ORDER BY asset_tag')->fetchAll();
$rows = $pdo->query(
    'SELECT s.*, a.asset_tag, a.name
     FROM maintenance_schedules s
     JOIN assets a ON a.asset_id = s.asset_id
     ORDER BY s.due_date'
)->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5>Schedule preventive maintenance</h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <div class="mb-2"><label class="form-label">Asset</label>
                    <select class="form-select" name="asset_id" required>
                        <?php foreach ($assets as $row): ?>
                            <option value="<?= (int)$row['asset_id'] ?>"><?= e($row['asset_tag'] . ' — ' . $row['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Title</label><input class="form-control" name="title" required placeholder="Filter cleaning"></div>
                <div class="mb-2"><label class="form-label">Frequency (days)</label><input class="form-control" type="number" name="frequency_days" value="90" required></div>
                <div class="mb-2"><label class="form-label">Due date</label><input class="form-control" type="date" name="due_date" required></div>
                <div class="mb-3"><label class="form-label">Notes</label><input class="form-control" name="notes"></div>
                <button class="btn btn-primary">Save schedule</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>Schedule list</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Due</th><th>Asset</th><th>Task</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['due_date']) ?></td>
                            <td><?= e($row['asset_tag']) ?></td>
                            <td><?= e($row['title']) ?></td>
                            <td><?= status_badge($row['status']) ?></td>
                            <td>
                                <?php if (in_array($row['status'], ['scheduled', 'overdue'], true)): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="schedule_id" value="<?= (int)$row['schedule_id'] ?>">
                                        <button class="btn btn-sm btn-outline-secondary" data-confirm="Cancel this schedule?">Cancel</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
