<?php
require_once 'includes/functions.php';
require_login();

$form = ['patient_name' => '', 'hospital' => '', 'blood_group' => '', 'units' => 1, 'contact' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (isset($_POST['reject_id'])) {
        $id = (int)$_POST['reject_id'];
        $stmt = $conn->prepare("UPDATE blood_requests SET status = 'Rejected' WHERE request_id = ? AND status = 'Pending'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('Request rejected.');
        redirect('requests.php');
    }

    foreach (array_keys($form) as $f) $form[$f] = trim($_POST[$f] ?? '');
    check_text($form['patient_name'], 'patient name', 3, 100, $errors);
    check_text($form['hospital'], 'hospital name', 3, 120, $errors);
    if (!in_array($form['blood_group'], BLOOD_GROUPS))    $errors[] = 'Select blood group.';
    if (!ctype_digit((string)$form['units']) || $form['units'] < 1 || $form['units'] > 6)
                                                          $errors[] = 'Units must be between 1 and 6.';
    if (!preg_match('/^\d{7,10}$/', $form['contact']))   $errors[] = 'Enter a valid contact number.';

    if (!$errors) {
        $today = date('Y-m-d');
        $stmt = $conn->prepare(
            'INSERT INTO blood_requests (patient_name, hospital, blood_group, units, contact, request_date, created_by)
             VALUES (?,?,?,?,?,?,?)'
        );
        $stmt->bind_param('sssissi', $form['patient_name'], $form['hospital'], $form['blood_group'],
            $form['units'], $form['contact'], $today, $_SESSION['user_id']);
        $stmt->execute();
        flash('Request saved. Open it to issue blood.');
        redirect('requests.php');
    }
}

$requests = $conn->query("SELECT * FROM blood_requests ORDER BY status = 'Pending' DESC, request_id DESC");

$title = 'Requests';
require 'includes/header.php';
?>
<h2>Blood Requests</h2>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<details class="panel" <?= $errors ? 'open' : '' ?>>
    <summary>+ New request</summary>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Patient name <input type="text" name="patient_name" value="<?= e($form['patient_name']) ?>" maxlength="100" required></label>
        <label>Hospital <input type="text" name="hospital" value="<?= e($form['hospital']) ?>" maxlength="120" required></label>
        <label>Blood group
            <select name="blood_group" required>
                <option value="">-- select --</option>
                <?php foreach (BLOOD_GROUPS as $g): ?>
                    <option <?= $form['blood_group'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Units <input type="number" name="units" min="1" max="6" value="<?= e($form['units']) ?>" required></label>
        <label>Contact number <input type="text" name="contact" value="<?= e($form['contact']) ?>" maxlength="10" required></label>
        <div class="wide"><button type="submit">Save request</button></div>
    </form>
</details>

<table>
    <tr><th>#</th><th>Date</th><th>Patient</th><th>Hospital</th><th>Group</th><th>Units</th><th>Contact</th><th>Status</th><th>Action</th></tr>
    <?php foreach ($requests as $r): ?>
    <tr>
        <td><?= $r['request_id'] ?></td>
        <td><?= e($r['request_date']) ?></td>
        <td><?= e($r['patient_name']) ?></td>
        <td><?= e($r['hospital']) ?></td>
        <td><span class="badge"><?= e($r['blood_group']) ?></span></td>
        <td><?= e($r['units']) ?></td>
        <td><?= e($r['contact']) ?></td>
        <td><span class="status <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></td>
        <td class="actions">
            <?php if ($r['status'] === 'Pending'): ?>
                <a href="issue.php?id=<?= $r['request_id'] ?>">Issue</a>
                <form method="post" class="inline" onsubmit="return confirm('Reject this request?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reject_id" value="<?= $r['request_id'] ?>">
                    <button class="link danger" type="submit">Reject</button>
                </form>
            <?php else: ?>
                <a href="issue.php?id=<?= $r['request_id'] ?>">View</a>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php require 'includes/footer.php'; ?>
