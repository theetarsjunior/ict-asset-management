<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager']);
$pageTitle = 'Asset assignments';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (post('action') === 'assign') {
        $assetId = (int) post('asset_id');
        $userId = (int) post('user_id');
        $notes = trim((string) post('notes'));
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE asset_assignments SET returned_at = NOW() WHERE asset_id = :id AND returned_at IS NULL')->execute(['id' => $assetId]);
        $pdo->prepare(
            'INSERT INTO asset_assignments (asset_id, user_id, assigned_by, assigned_at, notes)
             VALUES (:asset_id, :user_id, :assigned_by, NOW(), :notes)'
        )->execute([
            'asset_id' => $assetId,
            'user_id' => $userId,
            'assigned_by' => current_user()['user_id'],
            'notes' => $notes,
        ]);
        $pdo->prepare('UPDATE assets SET assigned_user_id = :user_id, status = \'assigned\' WHERE asset_id = :asset_id')
            ->execute(['user_id' => $userId, 'asset_id' => $assetId]);
        $pdo->commit();
        audit('assign', 'asset', $assetId, "Assigned to user $userId");
        flash('success', 'Equipment assignment recorded.');
    } elseif (post('action') === 'return') {
        $assignmentId = (int) post('assignment_id');
        $stmt = $pdo->prepare('SELECT * FROM asset_assignments WHERE assignment_id = :id');
        $stmt->execute(['id' => $assignmentId]);
        $row = $stmt->fetch();
        if ($row && $row['returned_at'] === null) {
            $pdo->prepare('UPDATE asset_assignments SET returned_at = NOW() WHERE assignment_id = :id')->execute(['id' => $assignmentId]);
            $pdo->prepare("UPDATE assets SET assigned_user_id = NULL, status = 'available' WHERE asset_id = :id")
                ->execute(['id' => $row['asset_id']]);
            audit('return', 'asset', (int) $row['asset_id'], 'Asset returned');
            flash('success', 'Asset marked as returned.');
        }
    }
    redirect('assignments.php');
}

$assets = $pdo->query("SELECT asset_id, asset_tag, name FROM assets WHERE status IN ('available','assigned') ORDER BY asset_tag")->fetchAll();
$users = $pdo->query("SELECT user_id, full_name FROM users WHERE is_active = 1 ORDER BY full_name")->fetchAll();
$history = $pdo->query(
    'SELECT aa.*, a.asset_tag, a.name, u.full_name
     FROM asset_assignments aa
     JOIN assets a ON a.asset_id = aa.asset_id
     JOIN users u ON u.user_id = aa.user_id
     ORDER BY aa.assigned_at DESC
     LIMIT 80'
)->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5>Assign equipment</h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="assign">
                <div class="mb-2"><label class="form-label">Asset</label>
                    <select class="form-select" name="asset_id" required>
                        <?php foreach ($assets as $row): ?>
                            <option value="<?= (int)$row['asset_id'] ?>"><?= e($row['asset_tag'] . ' — ' . $row['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Staff member</label>
                    <select class="form-select" name="user_id" required>
                        <?php foreach ($users as $row): ?>
                            <option value="<?= (int)$row['user_id'] ?>"><?= e($row['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-3"><label class="form-label">Notes</label><input class="form-control" name="notes"></div>
                <button class="btn btn-primary">Record assignment</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>Assignment history</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Asset</th><th>User</th><th>Assigned</th><th>Returned</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <td><?= e($row['asset_tag']) ?></td>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= e($row['assigned_at']) ?></td>
                            <td><?= e($row['returned_at'] ?? 'Current') ?></td>
                            <td>
                                <?php if ($row['returned_at'] === null): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="return">
                                        <input type="hidden" name="assignment_id" value="<?= (int)$row['assignment_id'] ?>">
                                        <button class="btn btn-sm btn-outline-secondary" data-confirm="Mark this asset as returned?">Return</button>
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
