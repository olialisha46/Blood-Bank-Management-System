<?php
require_once 'includes/functions.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $old  = $_POST['old_password'] ?? '';
    $new  = $_POST['new_password'] ?? '';
    $new2 = $_POST['confirm_password'] ?? '';

    $stmt = $conn->prepare('SELECT password FROM users WHERE user_id = ?');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $hash = $stmt->get_result()->fetch_row()[0];

    if (!password_verify($old, $hash)) $errors[] = 'Old password is wrong.';
    if (strlen($new) < 6 || strlen($new) > 72) $errors[] = 'New password must have 6 to 72 characters.';
    if ($new !== $new2)               $errors[] = 'New password and confirm password do not match.';

    if (!$errors) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password = ? WHERE user_id = ?');
        $stmt->bind_param('si', $hash, $_SESSION['user_id']);
        $stmt->execute();
        flash('Password changed.');
        redirect('dashboard.php');
    }
}

$title = 'Change Password';
require 'includes/header.php';
?>
<h2>Change Password</h2>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>
<form method="post" class="form">
    <?= csrf_field() ?>
    <label class="wide">Old password <input type="password" name="old_password" required></label>
    <label>New password <input type="password" name="new_password" required></label>
    <label>Confirm new password <input type="password" name="confirm_password" required></label>
    <div class="wide"><button type="submit">Change password</button></div>
</form>
<?php require 'includes/footer.php'; ?>
