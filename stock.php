<?php
require_once 'includes/functions.php';
require_login();

// Discard all expired bags in one action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['discard_expired'])) {
    check_csrf();
    $conn->query("UPDATE donations SET status = 'Discarded' WHERE status = 'Available' AND expiry_date < CURDATE()");
    flash($conn->affected_rows . ' expired unit(s) marked as discarded.');
    redirect('stock.php');
}

$group  = $_GET['group']  ?? '';
$status = $_GET['status'] ?? 'Available';

$sql = "SELECT dn.*, d.full_name, DATEDIFF(dn.expiry_date, CURDATE()) AS days_left
        FROM donations dn JOIN donors d ON d.donor_id = dn.donor_id WHERE 1";
$types = '';
$params = [];
if (in_array($group, BLOOD_GROUPS)) {
    $sql .= ' AND dn.blood_group = ?';
    $types .= 's';
    $params[] = $group;
}
if (in_array($status, ['Available', 'Issued', 'Discarded'])) {
    $sql .= ' AND dn.status = ?';
    $types .= 's';
    $params[] = $status;
}
$sql .= ' ORDER BY dn.expiry_date';
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$bags = $stmt->get_result();

$title = 'Blood Stock';
require 'includes/header.php';
?>
<h2>Blood Stock</h2>

<div class="toolbar">
    <form method="get" class="inline">
        <select name="group">
            <option value="">All groups</option>
            <?php foreach (BLOOD_GROUPS as $g): ?>
                <option <?= $g === $group ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <?php foreach (['Available', 'Issued', 'Discarded', 'All'] as $s): ?>
                <option <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Filter</button>
    </form>
    <form method="post" class="inline" onsubmit="return confirm('Discard every expired unit?');">
        <?= csrf_field() ?>
        <button class="danger" name="discard_expired" value="1">Discard expired units</button>
    </form>
</div>

<table>
    <tr><th>Bag No.</th><th>Group</th><th>Donor</th><th>Donated</th><th>Expires</th><th>Condition</th><th>Status</th></tr>
    <?php foreach ($bags as $b):
        if ($b['status'] !== 'Available')  { $cond = '-'; $cls = ''; }
        elseif ($b['days_left'] < 0)        { $cond = 'Expired'; $cls = 'row-expired'; }
        elseif ($b['days_left'] <= 7)       { $cond = "Expires in {$b['days_left']} day(s)"; $cls = 'row-soon'; }
        else                                { $cond = 'Good'; $cls = ''; }
    ?>
    <tr class="<?= $cls ?>">
        <td><?= e($b['bag_no']) ?></td>
        <td><?= e($b['blood_group']) ?></td>
        <td><?= e($b['full_name']) ?></td>
        <td><?= e($b['donation_date']) ?></td>
        <td><?= e($b['expiry_date']) ?></td>
        <td><?= e($cond) ?></td>
        <td><?= e($b['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if ($bags->num_rows === 0): ?><tr><td colspan="7">No unit found.</td></tr><?php endif; ?>
</table>
<?php require 'includes/footer.php'; ?>
