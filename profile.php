<?php
require_once __DIR__ . '/config/bootstrap.php';
require_login();
$pageTitle = 'My profile';
$user = current_user();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string) post('current_password');
    $new = (string) post('new_password');
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = :id');
    $stmt->execute(['id' => $user['user_id']]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, $row['password_hash'])) {
        flash('error', 'Current password is incorrect.');
    } elseif (strlen($new) < 8) {
        flash('error', 'New password must be at least 8 characters.');
    } else {
        $pdo->prepare('UPDATE users SET password_hash = :h WHERE user_id = :id')
            ->execute(['h' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user['user_id']]);
        audit('update', 'user', (int) $user['user_id'], 'Password changed');
        flash('success', 'Password updated.');
    }
    redirect('profile.php');
}

include __DIR__ . '/includes/header.php';
?>
<div class="row">
    <div class="col-lg-6">
        <div class="card panel p-3 mb-3">
            <h5>Account</h5>
            <p class="mb-1"><strong><?= e($user['full_name']) ?></strong></p>
            <p class="mb-1"><?= e($user['email']) ?></p>
            <p class="mb-0"><?= e(role_label($user['role'])) ?></p>
        </div>
        <div class="card panel p-3">
            <h5>Change password</h5>
            <form method="post">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label">Current password</label><input class="form-control" type="password" name="current_password" required></div>
                <div class="mb-3"><label class="form-label">New password</label><input class="form-control" type="password" name="new_password" required minlength="8"></div>
                <button class="btn btn-primary">Update password</button>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
