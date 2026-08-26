<?php
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    redirect(BASE_PATH . '/login.php');
}

$user = current_user();
redirect($user['role'] === 'admin' ? BASE_PATH . '/admin/index.php' : BASE_PATH . '/pos/index.php');
