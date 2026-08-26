<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    $role = current_user()['role'];
    redirect($role === 'admin' ? BASE_PATH . '/admin/index.php' : BASE_PATH . '/pos/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    // Remove accidental spaces from password paste
    $password = trim($password);

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } elseif (attempt_login($username, $password)) {
        $role = current_user()['role'];
        redirect($role === 'admin' ? BASE_PATH . '/admin/index.php' : BASE_PATH . '/pos/index.php');
    } else {
        $error = 'Invalid username or password. Tip: use the default login buttons below.';
    }
}

$pageTitle = 'Login';
$bodyClass = 'login-page';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | AI Camera POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(BASE_PATH) ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
<div class="login-card">
    <div class="text-center mb-4">
        <i class="bi bi-camera-fill" style="font-size:2.5rem;color:#0d6e6e;"></i>
        <h1 class="mt-2 mb-1">AI Camera POS</h1>
        <p class="text-muted mb-0">Sign in to continue</p>
    </div>
    <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="off" id="loginForm">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" id="username" class="form-control form-control-lg" required autofocus
                   value="<?= e($_POST['username'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" id="password" class="form-control form-control-lg" required>
        </div>
        <button type="submit" class="btn btn-brand btn-lg w-100">Login</button>
        <button type="button" class="btn btn-outline-secondary w-100 mt-2" id="btnFillAdmin">
            Use default admin login
        </button>
        <button type="button" class="btn btn-outline-secondary w-100 mt-2" id="btnFillCashier">
            Use default cashier login
        </button>
    </form>
    <p class="text-muted small text-center mt-3 mb-1">Admin: admin / admin123</p>
    <p class="text-muted small text-center mb-0">Cashier: john / 123456</p>
</div>
<script>
function fillLogin(username, password) {
  var u = document.getElementById('username');
  var p = document.getElementById('password');
  u.value = username;
  p.value = password;
  u.dispatchEvent(new Event('input', { bubbles: true }));
  p.dispatchEvent(new Event('input', { bubbles: true }));
  p.focus();
}
document.getElementById('btnFillAdmin').addEventListener('click', function () {
  fillLogin('admin', 'admin123');
});
document.getElementById('btnFillCashier').addEventListener('click', function () {
  fillLogin('john', '123456');
});
</script>
</body>
</html>
