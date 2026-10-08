<?php

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(400);
        exit('Invalid request token.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('index.php');
    }
}

function has_role(array $roles): bool
{
    $user = current_user();
    return $user && in_array($user['role'], $roles, true);
}

function require_role(array $roles): void
{
    require_login();
    if (!has_role($roles)) {
        http_response_code(403);
        include __DIR__ . '/../includes/forbidden.php';
        exit;
    }
}

function audit(string $action, string $entityType, ?int $entityId = null, ?string $details = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address)
         VALUES (:user_id, :action, :entity_type, :entity_id, :details, :ip)'
    );
    $stmt->execute([
        'user_id' => current_user()['user_id'] ?? null,
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'details' => $details,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

function role_label(string $role): string
{
    return [
        'administrator' => 'Administrator',
        'ict_manager' => 'ICT Manager',
        'technician' => 'Technician',
        'staff' => 'Staff Member',
        'procurement' => 'Procurement Officer',
    ][$role] ?? $role;
}

function status_badge(string $status): string
{
    $map = [
        'available' => 'success',
        'assigned' => 'primary',
        'in_repair' => 'warning',
        'in_maintenance' => 'info',
        'disposed' => 'secondary',
        'retired' => 'dark',
        'open' => 'danger',
        'in_progress' => 'warning',
        'resolved' => 'success',
        'closed' => 'secondary',
        'scheduled' => 'info',
        'completed' => 'success',
        'overdue' => 'danger',
        'cancelled' => 'secondary',
        'low' => 'secondary',
        'medium' => 'info',
        'high' => 'warning',
        'critical' => 'danger',
        'new' => 'success',
        'good' => 'primary',
        'fair' => 'warning',
        'poor' => 'danger',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $class . '">' . e(str_replace('_', ' ', $status)) . '</span>';
}

function post(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function get(string $key, $default = '')
{
    return $_GET[$key] ?? $default;
}

function refresh_overdue_schedules(): void
{
    db()->exec(
        "UPDATE maintenance_schedules
         SET status = 'overdue'
         WHERE status = 'scheduled' AND due_date < CURDATE()"
    );
}

function asset_qr_url(string $assetTag): string
{
    $data = urlencode($assetTag);
    return 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . $data;
}
