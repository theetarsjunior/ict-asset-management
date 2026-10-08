<?php
$user = current_user();
$flash = take_flash();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <header class="topbar">
            <div>
                <p class="eyebrow mb-0">ICT Asset &amp; Maintenance</p>
                <h1><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-user">
                <div class="text-end">
                    <strong><?= e($user['full_name']) ?></strong>
                    <div class="small text-muted"><?= e(role_label($user['role'])) ?></div>
                </div>
                <a class="btn btn-outline-secondary btn-sm" href="profile.php">Profile</a>
                <a class="btn btn-dark btn-sm" href="logout.php">Logout</a>
            </div>
        </header>
        <main class="app-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?> alert-dismissible fade show">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
