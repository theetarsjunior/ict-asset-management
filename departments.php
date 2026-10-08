<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator']);
$pageTitle = 'Departments';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) post('department_name'));
    $desc = trim((string) post('description'));
    if (post('action') === 'create') {
        $pdo->prepare('INSERT INTO departments (department_name, description) VALUES (:n,:d)')->execute(['n' => $name, 'd' => $desc]);
        audit('create', 'department', (int) $pdo->lastInsertId(), $name);
        flash('success', 'Department added.');
    } elseif (post('action') === 'update') {
        $id = (int) post('department_id');
        $pdo->prepare('UPDATE departments SET department_name=:n, description=:d WHERE department_id=:id')->execute(['n' => $name, 'd' => $desc, 'id' => $id]);
        audit('update', 'department', $id, $name);
        flash('success', 'Department updated.');
    }
    redirect('departments.php');
}

$rows = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
$edit = null;
if (get('edit')) {
    $stmt = $pdo->prepare('SELECT * FROM departments WHERE department_id=:id');
    $stmt->execute(['id' => (int) get('edit')]);
    $edit = $stmt->fetch();
}
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5><?= $edit ? 'Edit department' : 'Add department' ?></h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
                <?php if ($edit): ?><input type="hidden" name="department_id" value="<?= (int) $edit['department_id'] ?>"><?php endif; ?>
                <div class="mb-2"><label class="form-label">Name</label><input class="form-control" name="department_name" required value="<?= e($edit['department_name'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Description</label><input class="form-control" name="description" value="<?= e($edit['description'] ?? '') ?>"></div>
                <button class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <table class="table table-sm"><thead><tr><th>Department</th><th>Description</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><td><?= e($row['department_name']) ?></td><td><?= e($row['description']) ?></td>
                    <td><a href="departments.php?edit=<?= (int) $row['department_id'] ?>">Edit</a></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
