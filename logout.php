<?php
require_once __DIR__ . '/config/bootstrap.php';
if (is_logged_in()) {
    audit('logout', 'user', (int) current_user()['user_id'], 'User signed out');
}
$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
