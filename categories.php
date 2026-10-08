<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator']);
$pageTitle = 'Asset categories';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) post('category_name'));
    $desc = trim((string) post('description'));
    if (post('action') === 'create') {
        $pdo->prepare('INSERT INTO asset_categories (category_name, description) VALUES (:n,:d)')->execute(['n' => $name, 'd' => $desc]);
        audit('create', 'category', (int) $pdo->lastInsertId(), $name);
        flash('success', 'Category added.');
    } else {
        $id = (int) post('category_id');
        $pdo->prepare('UPDATE asset_categories SET category_name=:n, description=:d WHERE category_id=:id')->execute(['n' => $name, 'd' => $desc, 'id' => $id]);
        audit('update', 'category', $id, $name);
        flash('success', 'Category updated.');
    }
    redirect('categories.php');
}

$rows = $pdo->query('SELECT * FROM asset_categories ORDER BY category_name')->fetchAll();
$edit = null;
if (get('edit')) {
    $stmt = $pdo->prepare('SELECT * FROM asset_categories WHERE category_id=:id');
    $stmt->execute(['id' => (int) get('edit')]);
    $edit = $stmt->fetch();
}
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5><?= $edit ? 'Edit category' : 'Add category' ?></h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
                <?php if ($edit): ?><input type="hidden" name="category_id" value="<?= (int) $edit['category_id'] ?>"><?php endif; ?>
                <div class="mb-2"><label class="form-label">Name</label><input class="form-control" name="category_name" required value="<?= e($edit['category_name'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Description</label><input class="form-control" name="description" value="<?= e($edit['description'] ?? '') ?>"></div>
                <button class="btn btn-primary">Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <table class="table table-sm"><thead><tr><th>Category</th><th>Description</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr><td><?= e($row['category_name']) ?></td><td><?= e($row['description']) ?></td>
                    <td><a href="categories.php?edit=<?= (int) $row['category_id'] ?>">Edit</a></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
