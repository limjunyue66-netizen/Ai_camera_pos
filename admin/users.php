<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $username = trim($_POST['username'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $role = ($_POST['role'] ?? 'cashier') === 'admin' ? 'admin' : 'cashier';
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
        $password = $_POST['password'] ?? '';

        if ($username === '' || $fullName === '') {
            flash('error', 'Username and full name are required.');
            redirect(BASE_PATH . '/admin/users.php');
        }

        $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
        $chk->execute([$username, $id]);
        if ($chk->fetch()) {
            flash('error', 'Username already taken.');
            redirect(BASE_PATH . '/admin/users.php');
        }

        // Only ONE admin account is allowed in the system
        if ($role === 'admin') {
            $adminStmt = $pdo->prepare("SELECT id, username FROM users WHERE role = 'admin' AND id <> ? LIMIT 1");
            $adminStmt->execute([$id]);
            $existingAdmin = $adminStmt->fetch();
            if ($existingAdmin) {
                flash('error', 'Only one admin is allowed. Current admin is "' . $existingAdmin['username'] . '". Set this user as Cashier instead.');
                redirect(BASE_PATH . '/admin/users.php' . ($id ? '?edit=' . $id : ''));
            }
        }

        // Do not allow demoting/deactivating the last admin
        if ($id > 0) {
            $cur = $pdo->prepare('SELECT role, username FROM users WHERE id = ?');
            $cur->execute([$id]);
            $current = $cur->fetch();
            if ($current && $current['role'] === 'admin' && ($role !== 'admin' || $status !== 'active')) {
                flash('error', 'You cannot remove or deactivate the only admin account.');
                redirect(BASE_PATH . '/admin/users.php?edit=' . $id);
            }
        }

        if ($id > 0) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE users SET username=?, full_name=?, role=?, status=?, password=? WHERE id=?')
                    ->execute([$username, $fullName, $role, $status, $hash, $id]);
            } else {
                $pdo->prepare('UPDATE users SET username=?, full_name=?, role=?, status=? WHERE id=?')
                    ->execute([$username, $fullName, $role, $status, $id]);
            }
            if ($id === (int)current_user()['id']) {
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['role'] = $role;
                $_SESSION['user']['status'] = $status;
            }
            flash('success', 'User updated.');
        } else {
            if (strlen($password) < 6) {
                flash('error', 'Password must be at least 6 characters.');
                redirect(BASE_PATH . '/admin/users.php');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('INSERT INTO users (username, password, full_name, role, status) VALUES (?,?,?,?,?)')
                ->execute([$username, $hash, $fullName, $role, $status]);
            flash('success', 'User created.');
        }
        audit_log((int)current_user()['id'], 'user_save', 'Saved user ' . $username);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)current_user()['id']) {
            flash('error', 'You cannot delete your own account.');
        } elseif ($id < 1) {
            flash('error', 'Invalid user.');
        } else {
            $target = $pdo->prepare('SELECT username, role, full_name FROM users WHERE id = ?');
            $target->execute([$id]);
            $targetUser = $target->fetch();
            if (!$targetUser) {
                flash('error', 'User not found.');
                redirect(BASE_PATH . '/admin/users.php');
            }
            if ($targetUser['role'] === 'admin') {
                flash('error', 'The admin account cannot be deleted.');
                redirect(BASE_PATH . '/admin/users.php');
            }

            // Keep cashier name on old receipts, then hard-delete the user row
            $pdo->prepare(
                "UPDATE orders SET cashier_name = COALESCE(NULLIF(cashier_name, ''), ?) WHERE user_id = ?"
            )->execute([$targetUser['full_name'], $id]);

            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            flash('success', 'User deleted permanently.');
            audit_log((int)current_user()['id'], 'user_delete', 'Deleted user ' . $targetUser['username']);
        }
    }

    redirect(BASE_PATH . '/admin/users.php');
}

$showInactive = isset($_GET['show_inactive']);
if ($showInactive) {
    $users = $pdo->query('SELECT id, username, full_name, role, status, created_at FROM users ORDER BY id')->fetchAll();
} else {
    $users = $pdo->query("SELECT id, username, full_name, role, status, created_at FROM users WHERE status = 'active' ORDER BY id")->fetchAll();
}
$inactiveCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'inactive'")->fetchColumn();
$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, username, full_name, role, status FROM users WHERE id = ?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch() ?: null;
}

$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
$editingIsAdmin = $edit && ($edit['role'] ?? '') === 'admin';
$canChooseAdmin = $editingIsAdmin || $adminCount === 0;

$pageTitle = 'Users';
require __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h5"><?= $edit ? 'Edit User' : 'Add User' ?></h2>
                <p class="small text-muted">Only one admin is allowed (username: <strong>admin</strong>).</p>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                    <div class="mb-2">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required value="<?= e($edit['full_name'] ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required value="<?= e($edit['username'] ?? '') ?>">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Password <?= $edit ? '(leave blank to keep)' : '' ?></label>
                        <input type="password" name="password" class="form-control" <?= $edit ? '' : 'required' ?> minlength="6">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Role</label>
                        <?php if ($canChooseAdmin): ?>
                            <select name="role" class="form-select">
                                <option value="cashier" <?= (($edit['role'] ?? '') === 'cashier') ? 'selected' : '' ?>>Cashier</option>
                                <option value="admin" <?= (($edit['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                            </select>
                        <?php else: ?>
                            <input type="hidden" name="role" value="cashier">
                            <input type="text" class="form-control" value="Cashier" disabled>
                            <div class="form-text">Admin role is already taken by user "admin".</div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= (($edit['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= (($edit['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <button class="btn btn-brand"><?= $edit ? 'Update User' : 'Add User' ?></button>
                    <?php if ($edit): ?>
                        <a href="<?= e(BASE_PATH) ?>/admin/users.php" class="btn btn-outline-secondary">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold"><?= $showInactive ? 'All Users' : 'Active Users' ?></span>
                <?php if ($showInactive): ?>
                    <a class="small" href="<?= e(BASE_PATH) ?>/admin/users.php">Hide inactive</a>
                <?php elseif ($inactiveCount > 0): ?>
                    <a class="small" href="?show_inactive=1">Show inactive (<?= $inactiveCount ?>)</a>
                <?php endif; ?>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead class="table-light">
                    <tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$users): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No users to show</td></tr>
                    <?php endif; ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= e($u['full_name']) ?></td>
                            <td><?= e($u['username']) ?></td>
                            <td><span class="badge text-bg-<?= $u['role'] === 'admin' ? 'primary' : 'secondary' ?>"><?= e($u['role']) ?></span></td>
                            <td><?= e($u['status']) ?></td>
                            <td><?= e(date('d M Y', strtotime($u['created_at']))) ?></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="?edit=<?= (int)$u['id'] ?><?= $showInactive ? '&show_inactive=1' : '' ?>">Edit</a>
                                <?php if ((int)$u['id'] !== (int)current_user()['id'] && $u['role'] !== 'admin'): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Permanently delete this user? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
