<?php
require_once __DIR__ . '/config/bootstrap.php';
require_role(['administrator']);

$pageTitle = 'Users';
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');

    if ($action === 'create' || $action === 'update') {
        $name = trim((string) post('full_name'));
        $email = trim((string) post('email'));
        $role = (string) post('role');
        $phone = trim((string) post('phone'));
        $departmentId = post('department_id') !== '' ? (int) post('department_id') : null;
        $isActive = post('is_active') ? 1 : 0;
        $password = (string) post('password');

        if ($action === 'create') {
            $hash = password_hash($password !== '' ? $password : 'Admin@123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password_hash, role, phone, department_id, is_active)
                 VALUES (:full_name, :email, :password_hash, :role, :phone, :department_id, :is_active)'
            );
            $stmt->execute([
                'full_name' => $name,
                'email' => $email,
                'password_hash' => $hash,
                'role' => $role,
                'phone' => $phone,
                'department_id' => $departmentId,
                'is_active' => $isActive,
            ]);
            audit('create', 'user', (int) $pdo->lastInsertId(), "Created user $email");
            flash('success', 'User account created.');
        } else {
            $userId = (int) post('user_id');
            $sql = 'UPDATE users SET full_name=:full_name, email=:email, role=:role, phone=:phone,
                    department_id=:department_id, is_active=:is_active';
            $params = [
                'full_name' => $name,
                'email' => $email,
                'role' => $role,
                'phone' => $phone,
                'department_id' => $departmentId,
                'is_active' => $isActive,
                'user_id' => $userId,
            ];
            if ($password !== '') {
                $sql .= ', password_hash=:password_hash';
                $params['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE user_id=:user_id';
            $pdo->prepare($sql)->execute($params);
            audit('update', 'user', $userId, "Updated user $email");
            flash('success', 'User account updated.');
        }
        redirect('users.php');
    }
}

$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
$users = $pdo->query(
    'SELECT u.*, d.department_name
     FROM users u
     LEFT JOIN departments d ON d.department_id = u.department_id
     ORDER BY u.full_name'
)->fetchAll();
$editId = (int) get('edit');
$editUser = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = :id');
    $stmt->execute(['id' => $editId]);
    $editUser = $stmt->fetch();
}

include __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card panel p-3">
            <h5><?= $editUser ? 'Edit user' : 'Register user' ?></h5>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $editUser ? 'update' : 'create' ?>">
                <?php if ($editUser): ?>
                    <input type="hidden" name="user_id" value="<?= (int) $editUser['user_id'] ?>">
                <?php endif; ?>
                <div class="mb-2"><label class="form-label">Full name</label>
                    <input class="form-control" name="full_name" required value="<?= e($editUser['full_name'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Email</label>
                    <input class="form-control" type="email" name="email" required value="<?= e($editUser['email'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Role</label>
                    <select class="form-select" name="role" required>
                        <?php foreach (['administrator','ict_manager','technician','staff','procurement'] as $role): ?>
                            <option value="<?= $role ?>" <?= (($editUser['role'] ?? '') === $role) ? 'selected' : '' ?>><?= e(role_label($role)) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Department</label>
                    <select class="form-select" name="department_id">
                        <option value="">None</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?= (int) $dept['department_id'] ?>" <?= ((int)($editUser['department_id'] ?? 0) === (int)$dept['department_id']) ? 'selected' : '' ?>><?= e($dept['department_name']) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="mb-2"><label class="form-label">Phone</label>
                    <input class="form-control" name="phone" value="<?= e($editUser['phone'] ?? '') ?>"></div>
                <div class="mb-2"><label class="form-label">Password <?= $editUser ? '(leave blank to keep)' : '' ?></label>
                    <input class="form-control" type="password" name="password" <?= $editUser ? '' : 'required' ?>></div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= !isset($editUser['is_active']) || $editUser['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label">Active</label>
                </div>
                <button class="btn btn-primary" type="submit">Save user</button>
                <?php if ($editUser): ?><a class="btn btn-link" href="users.php">Cancel</a><?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card panel p-3">
            <h5>User accounts</h5>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Name</th><th>Role</th><th>Department</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td><?= e($row['full_name']) ?><div class="small text-muted"><?= e($row['email']) ?></div></td>
                            <td><?= e(role_label($row['role'])) ?></td>
                            <td><?= e($row['department_name'] ?? '—') ?></td>
                            <td><?= $row['is_active'] ? status_badge('good') : status_badge('retired') ?></td>
                            <td><a href="users.php?edit=<?= (int) $row['user_id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
