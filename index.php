<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if ($user) {
    redirect(APP_URL . "/{$user['role']}/dashboard.php");
} else {
    redirect(APP_URL . '/login.php');
}
