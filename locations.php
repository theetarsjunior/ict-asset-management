<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator']);
$pageTitle = 'Locations';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) post('location_name'));
    $building = trim((string) post('building'));
    $floor = trim((string) post('floor_room'));
    if (post('action') === 'create') {
        $pdo->prepare('INSERT INTO locations (location_name, building, floor_room) VALUES (:n,:b,:f)')->execute(['n' => $name, 'b' => $building, 'f' => $floor]);
        audit('create', 'location', (int) $pdo->lastInsertId(), $name);
        flash('success', 'Location added.');
    } else {
        $id = (int) post('location_id');
        $pdo->prepare('UPDATE locations SET location_name=:n, building=:b, floor_room=:f WHERE location_id=:id')->execute(['n' => $name, 'b' => $building, 'f' => $floor, 'id' => $id]);
        audit('update', 'location', $id, $name);
        flash('success', 'Location updated.');
    }
    redirect('locations.php');
}

$rows = $pdo->query('SELECT * FROM locations ORDER BY location_name')->fetchAll();
$edit = null;
if (get('edit')) {
    $stmt = $pdo->prepare('SELECT * FROM locations WHERE location_id=:id');
    $stmt->execute(['id' => (int) get('edit')]);
    $edit = $stmt->fetch();
}
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5><?= $edit ? 'Edit location' : 'Add location' ?></h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
                <?php if ($edit): ?><input type="hidden" name="location_id" value="<?= (int) $edit['location_id'] ?>"><?php endif; ?>
                <div class="mb-2"><label class="form-label">Location name</label><input class="form-control" name="location_name" required value="<?= e($edit['location_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Building</label><input class="form-control" name="building" value="<?= e($edit['building'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Floor / room</label><input class="form-control" name="floor_room" value="<?= e($edit['floor_room'] ?? '') ?>"></div>
                <button class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <table class="table table-sm"><thead><tr><th>Location</th><th>Building</th><th>Floor / room</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['location_name']) ?></td>
                    <td><?= e($row['building']) ?></td>
                    <td><?= e($row['floor_room']) ?></td>
                    <td><a href="locations.php?edit=<?= (int) $row['location_id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
