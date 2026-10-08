<?php
$pageTitle = 'Access denied';
include __DIR__ . '/header.php';
?>
<div class="card panel">
    <h2>Access denied</h2>
    <p class="text-muted">Your role does not have permission to open this page.</p>
    <a class="btn btn-primary" href="dashboard.php">Return to dashboard</a>
</div>
<?php include __DIR__ . '/footer.php'; ?>
