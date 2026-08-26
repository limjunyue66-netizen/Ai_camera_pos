<?php
/**
 * Auth helpers - sessions, roles, login checks
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect(BASE_PATH . '/login.php');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    $user = current_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        flash('error', 'You do not have permission to access that page.');
        if (($user['role'] ?? '') === 'cashier') {
            redirect(BASE_PATH . '/pos/index.php');
        }
        redirect(BASE_PATH . '/login.php');
    }
}

function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND status = ? LIMIT 1');
    $stmt->execute([$username, 'active']);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    unset($user['password']);
    $_SESSION['user'] = $user;
    audit_log((int)$user['id'], 'login', 'User logged in');
    return true;
}

function logout_user(): void
{
    if (!empty($_SESSION['user']['id'])) {
        audit_log((int)$_SESSION['user']['id'], 'logout', 'User logged out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
