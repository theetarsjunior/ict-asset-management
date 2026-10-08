<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager', 'procurement', 'staff']);

$pageTitle = 'ICT assets';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['administrator', 'ict_manager', 'procurement']);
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
    ];

    try {
        if (post('action') === 'create') {
            $stmt = $pdo->prepare(
                'INSERT INTO assets (asset_tag, serial_number, name, category_id, department_id, location_id, supplier, purchase_date, purchase_cost, status, condition_note, notes)
                 VALUES (:asset_tag, :serial_number, :name, :category_id, :department_id, :location_id, :supplier, :purchase_date, :purchase_cost, :status, :condition_note, :notes)'
            );
            $stmt->execute($data);
            $id = (int) $pdo->lastInsertId();
            audit('create', 'asset', $id, $data['asset_tag']);
            flash('success', 'Asset registered.');
            redirect('asset-view.php?id=' . $id);
        }

        $id = (int) post('asset_id');
        $data['asset_id'] = $id;
        $pdo->prepare(
            'UPDATE assets SET asset_tag=:asset_tag, serial_number=:serial_number, name=:name, category_id=:category_id,
             department_id=:department_id, location_id=:location_id, supplier=:supplier, purchase_date=:purchase_date,
             purchase_cost=:purchase_cost, status=:status, condition_note=:condition_note, notes=:notes
             WHERE asset_id=:asset_id'
        )->execute($data);
        audit('update', 'asset', $id, $data['asset_tag']);
        flash('success', 'Asset updated.');
        redirect('asset-view.php?id=' . $id);
    } catch (PDOException $e) {
        if ((int) $e->getCode() === 23000) {
            flash('error', 'Duplicate asset tag or serial number was rejected.');
        } else {
            flash('error', 'Unable to save the asset record.');
        }
        redirect('assets.php');
    }
}

$q = trim((string) get('q'));
$status = (string) get('status');
$sql = 'SELECT a.*, c.category_name, d.department_name, l.location_name, u.full_name AS assigned_to
        FROM assets a
        JOIN asset_categories c ON c.category_id = a.category_id
        LEFT JOIN departments d ON d.department_id = a.department_id
        LEFT JOIN locations l ON l.location_id = a.location_id
        LEFT JOIN users u ON u.user_id = a.assigned_user_id
        WHERE 1=1';
$params = [];
if ($q !== '') {
    $sql .= ' AND (a.asset_tag LIKE :q OR a.serial_number LIKE :q OR a.name LIKE :q)';
    $params['q'] = "%$q%";
}
if ($status !== '') {
    $sql .= ' AND a.status = :status';
    $params['status'] = $status;
}
if (has_role(['staff']) && !has_role(['administrator', 'ict_manager', 'procurement'])) {
    $sql .= ' AND a.assigned_user_id = :uid';
    $params['uid'] = current_user()['user_id'];
}
$sql .= ' ORDER BY a.asset_tag';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$assets = $stmt->fetchAll();

$categories = $pdo->query('SELECT * FROM asset_categories ORDER BY category_name')->fetchAll();
$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
$locations = $pdo->query('SELECT * FROM locations ORDER BY location_name')->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="card panel p-3 mb-3">
    <form class="row g-2 align-items-end" method="get">
        <div class="col-md-4">
            <label class="form-label">Search tag, serial or name</label>
            <input class="form-control" name="q" value="<?= e($q) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="">All</option>
                <?php foreach (['available','assigned','in_repair','in_maintenance','disposed','retired'] as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= e(str_replace('_',' ',$st)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-5">
            <button class="btn btn-outline-secondary">Filter</button>
            <?php if (has_role(['administrator', 'ict_manager', 'procurement'])): ?>
            <button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#registerAsset">Register asset</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<?php if (has_role(['administrator', 'ict_manager', 'procurement'])): ?>
<div class="collapse mb-3" id="registerAsset">
    <div class="card panel p-3">
        <h5>Register ICT asset</h5>
        <form method="post" class="row g-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="col-md-3"><label class="form-label">Asset tag</label><input class="form-control" name="asset_tag" required placeholder="ICT-PC-010"></div>
            <div class="col-md-3"><label class="form-label">Serial number</label><input class="form-control" name="serial_number" required></div>
            <div class="col-md-6"><label class="form-label">Name / model</label><input class="form-control" name="name" required></div>
            <div class="col-md-3"><label class="form-label">Category</label>
                <select class="form-select" name="category_id" required>
                    <?php foreach ($categories as $cat): ?><option value="<?= (int)$cat['category_id'] ?>"><?= e($cat['category_name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-3"><label class="form-label">Department</label>
                <select class="form-select" name="department_id"><option value="">None</option>
                    <?php foreach ($departments as $row): ?><option value="<?= (int)$row['department_id'] ?>"><?= e($row['department_name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-3"><label class="form-label">Location</label>
                <select class="form-select" name="location_id"><option value="">None</option>
                    <?php foreach ($locations as $row): ?><option value="<?= (int)$row['location_id'] ?>"><?= e($row['location_name']) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-md-3"><label class="form-label">Supplier</label><input class="form-control" name="supplier"></div>
            <div class="col-md-3"><label class="form-label">Purchase date</label><input class="form-control" type="date" name="purchase_date"></div>
            <div class="col-md-3"><label class="form-label">Purchase cost (KSh)</label><input class="form-control" type="number" step="0.01" name="purchase_cost"></div>
            <div class="col-md-3"><label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <?php foreach (['available','assigned','in_repair','in_maintenance','disposed','retired'] as $st): ?>
                        <option value="<?= $st ?>"><?= e(str_replace('_',' ',$st)) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="col-md-3"><label class="form-label">Condition</label>
                <select class="form-select" name="condition_note">
                    <?php foreach (['new','good','fair','poor'] as $st): ?><option value="<?= $st ?>"><?= e($st) ?></option><?php endforeach; ?>
                </select></div>
            <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" name="notes" rows="2"></textarea></div>
            <div class="col-12"><button class="btn btn-primary">Save asset</button></div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="card panel p-3">
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>Tag</th><th>Name</th><th>Category</th><th>Location</th><th>Assigned to</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($assets as $row): ?>
                <tr>
                    <td><a href="asset-view.php?id=<?= (int)$row['asset_id'] ?>"><?= e($row['asset_tag']) ?></a><div class="small text-muted"><?= e($row['serial_number']) ?></div></td>
                    <td><?= e($row['name']) ?></td>
                    <td><?= e($row['category_name']) ?></td>
                    <td><?= e($row['location_name'] ?? '—') ?></td>
                    <td><?= e($row['assigned_to'] ?? '—') ?></td>
                    <td><?= status_badge($row['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
