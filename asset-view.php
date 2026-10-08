<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();

$id = (int) get('id');
$pdo = db();
$stmt = $pdo->prepare(
    'SELECT a.*, c.category_name, d.department_name, l.location_name, l.building, u.full_name AS assigned_to
     FROM assets a
     JOIN asset_categories c ON c.category_id = a.category_id
     LEFT JOIN departments d ON d.department_id = a.department_id
     LEFT JOIN locations l ON l.location_id = a.location_id
     LEFT JOIN users u ON u.user_id = a.assigned_user_id
     WHERE a.asset_id = :id'
);
$stmt->execute(['id' => $id]);
$asset = $stmt->fetch();
if (!$asset) {
    flash('error', 'Asset not found.');
    redirect('dashboard.php');
}

$user = current_user();
$canManage = has_role(['administrator', 'ict_manager', 'procurement']);
if (!$canManage && !($user['role'] === 'staff' && (int)$asset['assigned_user_id'] === (int)$user['user_id']) && $user['role'] !== 'technician') {
    require_role(['administrator']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canManage && post('action') === 'update') {
    verify_csrf();
    $data = [
        'asset_tag' => trim((string) post('asset_tag')),
        'serial_number' => trim((string) post('serial_number')),
        'name' => trim((string) post('name')),
        'category_id' => (int) post('category_id'),
        'department_id' => post('department_id') !== '' ? (int) post('department_id') : null,
        'location_id' => post('location_id') !== '' ? (int) post('location_id') : null,
        'supplier' => trim((string) post('supplier')),
        'purchase_date' => post('purchase_date') ?: null,
        'purchase_cost' => post('purchase_cost') !== '' ? post('purchase_cost') : null,
        'status' => (string) post('status'),
        'condition_note' => (string) post('condition_note'),
        'notes' => trim((string) post('notes')),
        'asset_id' => $id,
    ];
    try {
        $pdo->prepare(
            'UPDATE assets SET asset_tag=:asset_tag, serial_number=:serial_number, name=:name, category_id=:category_id,
             department_id=:department_id, location_id=:location_id, supplier=:supplier, purchase_date=:purchase_date,
             purchase_cost=:purchase_cost, status=:status, condition_note=:condition_note, notes=:notes WHERE asset_id=:asset_id'
        )->execute($data);
        audit('update', 'asset', $id, $data['asset_tag']);
        flash('success', 'Asset updated.');
    } catch (PDOException $e) {
        flash('error', 'Duplicate asset tag or serial number was rejected.');
    }
    redirect('asset-view.php?id=' . $id);
}

$assignments = $pdo->prepare(
    'SELECT aa.*, u.full_name FROM asset_assignments aa JOIN users u ON u.user_id = aa.user_id WHERE aa.asset_id=:id ORDER BY aa.assigned_at DESC'
);
$assignments->execute(['id' => $id]);
$transfers = $pdo->prepare(
    'SELECT t.*, fl.location_name AS from_loc, tl.location_name AS to_loc
     FROM asset_transfers t
     LEFT JOIN locations fl ON fl.location_id = t.from_location_id
     LEFT JOIN locations tl ON tl.location_id = t.to_location_id
     WHERE t.asset_id=:id ORDER BY t.transfer_date DESC'
);
$transfers->execute(['id' => $id]);
$faults = $pdo->prepare('SELECT * FROM fault_reports WHERE asset_id=:id ORDER BY reported_at DESC');
$faults->execute(['id' => $id]);
$maint = $pdo->prepare('SELECT * FROM maintenance_records WHERE asset_id=:id ORDER BY completed_at DESC');
$maint->execute(['id' => $id]);
$warranty = $pdo->prepare('SELECT * FROM warranties WHERE asset_id=:id ORDER BY expiry_date DESC');
$warranty->execute(['id' => $id]);

$categories = $pdo->query('SELECT * FROM asset_categories ORDER BY category_name')->fetchAll();
$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
$locations = $pdo->query('SELECT * FROM locations ORDER BY location_name')->fetchAll();

$pageTitle = $asset['asset_tag'];
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card panel p-3 mb-3">
            <div class="d-flex justify-content-between">
                <div>
                    <h4 class="mb-1"><?= e($asset['name']) ?></h4>
                    <div class="text-muted"><?= e($asset['category_name']) ?> · <?= e($asset['serial_number']) ?></div>
                </div>
                <div><?= status_badge($asset['status']) ?> <?= status_badge($asset['condition_note']) ?></div>
            </div>
            <dl class="row mt-3 mb-0">
                <dt class="col-sm-3">Department</dt><dd class="col-sm-9"><?= e($asset['department_name'] ?? '—') ?></dd>
                <dt class="col-sm-3">Location</dt><dd class="col-sm-9"><?= e($asset['location_name'] ?? '—') ?><?= $asset['building'] ? ' (' . e($asset['building']) . ')' : '' ?></dd>
                <dt class="col-sm-3">Assigned to</dt><dd class="col-sm-9"><?= e($asset['assigned_to'] ?? 'Unassigned') ?></dd>
                <dt class="col-sm-3">Supplier</dt><dd class="col-sm-9"><?= e($asset['supplier'] ?? '—') ?></dd>
                <dt class="col-sm-3">Purchase</dt><dd class="col-sm-9"><?= e($asset['purchase_date'] ?? '—') ?> · KSh <?= e(number_format((float)$asset['purchase_cost'], 2)) ?></dd>
                <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= e($asset['notes'] ?? '—') ?></dd>
            </dl>
        </div>

        <div class="card panel p-3 mb-3">
            <h5>Assignment history</h5>
            <table class="table table-sm"><thead><tr><th>User</th><th>Assigned</th><th>Returned</th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $row): ?>
                <tr><td><?= e($row['full_name']) ?></td><td><?= e($row['assigned_at']) ?></td><td><?= e($row['returned_at'] ?? 'Current') ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="card panel p-3 mb-3">
            <h5>Transfer history</h5>
            <table class="table table-sm"><thead><tr><th>From</th><th>To</th><th>Date</th><th>Reason</th></tr></thead>
            <tbody>
            <?php foreach ($transfers as $row): ?>
                <tr><td><?= e($row['from_loc'] ?? '—') ?></td><td><?= e($row['to_loc'] ?? '—') ?></td><td><?= e($row['transfer_date']) ?></td><td><?= e($row['reason']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="card panel p-3">
            <h5>Maintenance &amp; faults</h5>
            <p class="mb-1"><strong>Faults</strong></p>
            <?php foreach ($faults as $row): ?>
                <div class="small mb-1"><a href="fault-view.php?id=<?= (int)$row['fault_id'] ?>">#<?= (int)$row['fault_id'] ?></a> <?= status_badge($row['status']) ?> <?= e($row['description']) ?></div>
            <?php endforeach; ?>
            <p class="mt-3 mb-1"><strong>Completed work</strong></p>
            <?php foreach ($maint as $row): ?>
                <div class="small mb-1"><?= e($row['completed_at']) ?> · <?= e($row['maintenance_type']) ?> · KSh <?= e(number_format((float)$row['cost'], 2)) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card panel p-3 text-center mb-3">
            <h6>QR label</h6>
            <img src="<?= e(asset_qr_url($asset['asset_tag'])) ?>" alt="QR code for <?= e($asset['asset_tag']) ?>">
            <div class="small mt-2"><?= e($asset['asset_tag']) ?></div>
        </div>
        <div class="card panel p-3 mb-3">
            <h6>Warranties</h6>
            <?php foreach ($warranty as $row): ?>
                <div class="mb-2">
                    <strong><?= e($row['provider']) ?></strong>
                    <div class="small"><?= e($row['start_date']) ?> to <?= e($row['expiry_date']) ?></div>
                    <?php if ($row['expiry_date'] < date('Y-m-d')): ?><?= status_badge('overdue') ?><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($canManage): ?>
        <div class="card panel p-3">
            <h6>Edit asset</h6>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <div class="mb-2"><label class="form-label">Tag</label><input class="form-control" name="asset_tag" value="<?= e($asset['asset_tag']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Serial</label><input class="form-control" name="serial_number" value="<?= e($asset['serial_number']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($asset['name']) ?>" required></div>
                <div class="mb-2"><label class="form-label">Category</label>
                    <select class="form-select" name="category_id">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int)$cat['category_id'] ?>" <?= (int)$asset['category_id']===(int)$cat['category_id']?'selected':'' ?>><?= e($cat['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Department</label>
                    <select class="form-select" name="department_id"><option value="">None</option>
                        <?php foreach ($departments as $row): ?>
                            <option value="<?= (int)$row['department_id'] ?>" <?= (int)$asset['department_id']===(int)$row['department_id']?'selected':'' ?>><?= e($row['department_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Location</label>
                    <select class="form-select" name="location_id"><option value="">None</option>
                        <?php foreach ($locations as $row): ?>
                            <option value="<?= (int)$row['location_id'] ?>" <?= (int)$asset['location_id']===(int)$row['location_id']?'selected':'' ?>><?= e($row['location_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Supplier</label><input class="form-control" name="supplier" value="<?= e($asset['supplier']) ?>"></div>
                <div class="mb-2"><label class="form-label">Purchase date</label><input class="form-control" type="date" name="purchase_date" value="<?= e($asset['purchase_date']) ?>"></div>
                <div class="mb-2"><label class="form-label">Cost</label><input class="form-control" type="number" step="0.01" name="purchase_cost" value="<?= e($asset['purchase_cost']) ?>"></div>
                <div class="mb-2"><label class="form-label">Status</label>
                    <select class="form-select" name="status">
                        <?php foreach (['available','assigned','in_repair','in_maintenance','disposed','retired'] as $st): ?>
                            <option value="<?= $st ?>" <?= $asset['status']===$st?'selected':'' ?>><?= e(str_replace('_',' ',$st)) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Condition</label>
                    <select class="form-select" name="condition_note">
                        <?php foreach (['new','good','fair','poor'] as $st): ?>
                            <option value="<?= $st ?>" <?= $asset['condition_note']===$st?'selected':'' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="2"><?= e($asset['notes']) ?></textarea></div>
                <button class="btn btn-primary w-100">Update</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
