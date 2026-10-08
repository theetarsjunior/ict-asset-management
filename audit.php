<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager']);
$pageTitle = 'Audit trail';
$rows = db()->query(
    'SELECT a.*, u.full_name
     FROM audit_logs a
     LEFT JOIN users u ON u.user_id = a.user_id
     ORDER BY a.created_at DESC
     LIMIT 200'
)->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="card panel p-3">
    <p class="text-muted">Important changes such as logins, asset updates, assignments, transfers and repairs.</p>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['created_at']) ?></td>
                    <td><?= e($row['full_name'] ?? 'System') ?></td>
                    <td><?= e($row['action']) ?></td>
                    <td><?= e($row['entity_type']) ?> #<?= e((string)$row['entity_id']) ?></td>
                    <td><?= e($row['details']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
