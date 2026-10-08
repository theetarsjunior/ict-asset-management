<?php
require_once __DIR__ . '/config/bootstrap.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) post('email'));
    $password = (string) post('password');

    $stmt = db()->prepare('SELECT * FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user'] = [
            'user_id' => (int) $user['user_id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'department_id' => $user['department_id'],
        ];
        audit('login', 'user', (int) $user['user_id'], 'User signed in');
        redirect('dashboard.php');
    }
    $error = 'Invalid email or password, or the account is inactive.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-wrap">
<div class="login-card">
    <div class="login-copy">
        <p class="eyebrow">BSc Information Technology project</p>
        <h1 class="mb-3">ICT Asset and Maintenance Management Information System</h1>
        <p>Centralize equipment registration, assignment, fault reporting, technician allocation, preventive maintenance and inventory reporting.</p>
        <ul>
            <li>Role-based access for admin, ICT, technicians, staff and procurement</li>
            <li>Assignment and transfer history</li>
            <li>Warranty and overdue maintenance alerts</li>
        </ul>
        <p class="small text-muted mb-0">Demo password for seeded accounts: <strong>Admin@123</strong></p>
    </div>
    <div class="login-form">
        <h2 class="mb-3">Sign in</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" required value="admin@ict.local">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" required>
            </div>
            <button class="btn btn-success w-100" type="submit">Enter system</button>
        </form>
        <div class="small text-muted mt-3">
            admin@ict.local · manager@ict.local · tech@ict.local · staff@ict.local · procurement@ict.local
        </div>
    </div>
</div>
</body>
</html>
