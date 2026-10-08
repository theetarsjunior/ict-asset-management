<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator', 'ict_manager', 'procurement']);
$pageTitle = 'Warranty tracking';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->prepare(
        'INSERT INTO warranties (asset_id, provider, start_date, expiry_date, coverage_notes)
         VALUES (:asset_id, :provider, :start_date, :expiry_date, :coverage_notes)'
    )->execute([
        'asset_id' => (int) post('asset_id'),
        'provider' => trim((string) post('provider')),
        'start_date' => post('start_date'),
        'expiry_date' => post('expiry_date'),
        'coverage_notes' => trim((string) post('coverage_notes')),
    ]);
    audit('create', 'warranty', (int) $pdo->lastInsertId(), (string) post('provider'));
    flash('success', 'Warranty record saved.');
    redirect('warranties.php');
}

$assets = $pdo->query('SELECT asset_id, asset_tag, name FROM assets ORDER BY asset_tag')->fetchAll();
$rows = $pdo->query(
    'SELECT w.*, a.asset_tag, a.name,
            CASE
                WHEN w.expiry_date < CURDATE() THEN \'expired\'
                WHEN w.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY) THEN \'expiring\'
                ELSE \'active\'
            END AS warranty_state
     FROM warranties w
     JOIN assets a ON a.asset_id = w.asset_id
     ORDER BY w.expiry_date'
)->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5>Add warranty</h5>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label">Asset</label>
                    <select class="form-select" name="asset_id" required>
                        <?php foreach ($assets as $row): ?>
                            <option value="<?= (int)$row['asset_id'] ?>"><?= e($row['asset_tag'] . ' — ' . $row['name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Provider</label><input class="form-control" name="provider" required></div>
                <div class="mb-2"><label class="form-label">Start date</label><input class="form-control" type="date" name="start_date" required></div>
                <div class="mb-2"><label class="form-label">Expiry date</label><input class="form-control" type="date" name="expiry_date" required></div>
                <div class="mb-3"><label class="form-label">Coverage notes</label><input class="form-control" name="coverage_notes"></div>
                <button class="btn btn-primary">Save warranty</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>Warranty register</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Asset</th><th>Provider</th><th>Period</th><th>State</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['asset_tag']) ?><div class="small text-muted"><?= e($row['name']) ?></div></td>
                            <td><?= e($row['provider']) ?></td>
                            <td><?= e($row['start_date']) ?> to <?= e($row['expiry_date']) ?></td>
                            <td><?= status_badge($row['warranty_state'] === 'expired' ? 'overdue' : ($row['warranty_state'] === 'expiring' ? 'high' : 'good')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
