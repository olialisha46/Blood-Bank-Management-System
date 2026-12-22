<?php
require_once 'includes/functions.php';
require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['full_name'] ?? '');
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'staff';

    check_text($name, 'full name', 3, 100, $errors);
    if (!preg_match('/^[a-z0-9_]{4,20}$/', $user)) $errors[] = 'Username: 4-20 small letters, digits or _.';
    if (strlen($pass) < 6 || strlen($pass) > 72)    $errors[] = 'Password must have 6 to 72 characters.';

    if (!$errors) {
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (full_name, username, password, role) VALUES (?,?,?,?)');
            $stmt->bind_param('ssss', $name, $user, $hash, $role);
            $stmt->execute();
            flash('User created.');
            redirect('users.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) throw $ex;
            $errors[] = 'That username is already taken.';
        }
    }
}

$users = $conn->query('SELECT user_id, full_name, username, role, created_at FROM users ORDER BY user_id');

$title = 'Users';
require 'includes/header.php';
?>
<h2>Users</h2>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<details class="panel" <?= $errors ? 'open' : '' ?>>
    <summary>+ New user</summary>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Full name <input type="text" name="full_name" maxlength="100" required></label>
        <label>Username <input type="text" name="username" maxlength="20" required></label>
        <label>Password <input type="password" name="password" required></label>
        <label>Role
            <select name="role"><option value="staff">staff</option><option value="admin">admin</option></select>
        </label>
        <div class="wide"><button type="submit">Create user</button></div>
    </form>
</details>

<table>
    <tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Created</th></tr>
    <?php foreach ($users as $u): ?>
    <tr><td><?= $u['user_id'] ?></td><td><?= e($u['full_name']) ?></td><td><?= e($u['username']) ?></td>
        <td><?= e($u['role']) ?></td><td><?= e($u['created_at']) ?></td></tr>
    <?php endforeach; ?>
</table>
<?php require 'includes/footer.php'; ?>
