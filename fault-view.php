<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();
$pdo = db();
$id = (int) get('id');
$stmt = $pdo->prepare(
    'SELECT f.*, a.asset_tag, a.name, a.asset_id, u.full_name AS reporter
     FROM fault_reports f
     JOIN assets a ON a.asset_id = f.asset_id
     JOIN users u ON u.user_id = f.reported_by
     WHERE f.fault_id = :id'
);
$stmt->execute(['id' => $id]);
$fault = $stmt->fetch();
if (!$fault) {
    flash('error', 'Fault report not found.');
    redirect('faults.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    if ($action === 'assign' && has_role(['administrator', 'ict_manager'])) {
        $techId = (int) post('technician_id');
        $notes = trim((string) post('notes'));
        $pdo->prepare(
            'INSERT INTO technician_assignments (fault_id, technician_id, assigned_by, assigned_at, notes)
             VALUES (:fault_id, :technician_id, :assigned_by, NOW(), :notes)'
        )->execute([
            'fault_id' => $id,
            'technician_id' => $techId,
            'assigned_by' => current_user()['user_id'],
            'notes' => $notes,
        ]);
        $pdo->prepare("UPDATE fault_reports SET status = 'assigned' WHERE fault_id = :id")->execute(['id' => $id]);
        audit('assign', 'fault', $id, "Technician $techId");
        flash('success', 'Technician assigned.');
    }

    if ($action === 'status' && has_role(['administrator', 'ict_manager', 'technician'])) {
        $status = (string) post('status');
        $pdo->prepare('UPDATE fault_reports SET status = :status WHERE fault_id = :id')->execute(['status' => $status, 'id' => $id]);
        audit('update', 'fault', $id, "Status $status");
        flash('success', 'Fault status updated.');
    }

    if ($action === 'complete' && has_role(['administrator', 'ict_manager', 'technician'])) {
        $diagnosis = trim((string) post('diagnosis'));
        $work = trim((string) post('work_done'));
        $cost = post('cost') !== '' ? post('cost') : 0;
        $parts = trim((string) post('parts_used'));
        $pdo->prepare(
            'INSERT INTO maintenance_records (asset_id, technician_id, fault_id, maintenance_type, diagnosis, work_done, cost, parts_used, completed_at)
             VALUES (:asset_id, :technician_id, :fault_id, \'corrective\', :diagnosis, :work_done, :cost, :parts_used, NOW())'
        )->execute([
            'asset_id' => $fault['asset_id'],
            'technician_id' => current_user()['user_id'],
            'fault_id' => $id,
            'diagnosis' => $diagnosis,
            'work_done' => $work,
            'cost' => $cost,
            'parts_used' => $parts,
        ]);
        $pdo->prepare("UPDATE fault_reports SET status = 'resolved', resolved_at = NOW() WHERE fault_id = :id")->execute(['id' => $id]);
        $open = $pdo->prepare("SELECT COUNT(*) FROM fault_reports WHERE asset_id = :id AND status IN ('open','assigned','in_progress')");
        $open->execute(['id' => $fault['asset_id']]);
        if ((int) $open->fetchColumn() === 0) {
            $pdo->prepare("UPDATE assets SET status = IF(assigned_user_id IS NULL, 'available', 'assigned') WHERE asset_id = :id")
                ->execute(['id' => $fault['asset_id']]);
        }
        audit('complete', 'fault', $id, $work);
        flash('success', 'Repair completed and maintenance record saved.');
    }
    redirect('fault-view.php?id=' . $id);
}

$techs = $pdo->query("SELECT user_id, full_name FROM users WHERE role = 'technician' AND is_active = 1 ORDER BY full_name")->fetchAll();
$assignments = $pdo->prepare(
    'SELECT t.*, u.full_name FROM technician_assignments t JOIN users u ON u.user_id = t.technician_id WHERE t.fault_id = :id ORDER BY t.assigned_at DESC'
);
$assignments->execute(['id' => $id]);
$records = $pdo->prepare('SELECT * FROM maintenance_records WHERE fault_id = :id ORDER BY completed_at DESC');
$records->execute(['id' => $id]);

$pageTitle = 'Fault #' . $id;
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card panel p-3 mb-3">
            <div class="d-flex justify-content-between">
                <div>
                    <h4><?= e($fault['asset_tag']) ?></h4>
                    <div class="text-muted"><?= e($fault['name']) ?></div>
                </div>
                <div><?= status_badge($fault['priority']) ?> <?= status_badge($fault['status']) ?></div>
            </div>
            <p class="mt-3"><?= nl2br(e($fault['description'])) ?></p>
            <div class="small text-muted">Reported by <?= e($fault['reporter']) ?> on <?= e($fault['reported_at']) ?></div>
        </div>
        <div class="card panel p-3 mb-3">
            <h5>Technician assignments</h5>
            <?php foreach ($assignments as $row): ?>
                <div class="border-bottom py-2">
                    <strong><?= e($row['full_name']) ?></strong>
                    <div class="small"><?= e($row['assigned_at']) ?> · <?= e($row['notes']) ?></div>
                </div>
            <?php endforeach; ?>
            <?php if (has_role(['administrator', 'ict_manager'])): ?>
                <form method="post" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign">
                    <div class="mb-2"><label class="form-label">Assign technician</label>
                        <select class="form-select" name="technician_id" required>
                            <?php foreach ($techs as $row): ?>
                                <option value="<?= (int)$row['user_id'] ?>"><?= e($row['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="mb-2"><input class="form-control" name="notes" placeholder="Assignment notes"></div>
                    <button class="btn btn-primary">Assign</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="card panel p-3">
            <h5>Repair records</h5>
            <?php foreach ($records as $row): ?>
                <div class="mb-3">
                    <div><strong><?= e($row['completed_at']) ?></strong> · KSh <?= e(number_format((float)$row['cost'], 2)) ?></div>
                    <div class="small">Diagnosis: <?= e($row['diagnosis']) ?></div>
                    <div class="small">Work done: <?= e($row['work_done']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <?php if (has_role(['administrator', 'ict_manager', 'technician'])): ?>
        <div class="card panel p-3 mb-3">
            <h5>Update status</h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <select class="form-select mb-2" name="status">
                    <?php foreach (['open','assigned','in_progress','resolved','closed'] as $st): ?>
                        <option value="<?= $st ?>" <?= $fault['status']===$st?'selected':'' ?>><?= e(str_replace('_',' ',$st)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-secondary">Save status</button>
            </form>
        </div>
        <div class="card panel p-3">
            <h5>Complete repair</h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="complete">
                <div class="mb-2"><label class="form-label">Diagnosis</label><textarea class="form-control" name="diagnosis" required></textarea></div>
                <div class="mb-2"><label class="form-label">Work done</label><textarea class="form-control" name="work_done" required></textarea></div>
                <div class="mb-2"><label class="form-label">Parts used</label><input class="form-control" name="parts_used"></div>
                <div class="mb-3"><label class="form-label">Cost (KSh)</label><input class="form-control" type="number" step="0.01" name="cost" value="0"></div>
                <button class="btn btn-success">Save repair and resolve</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
