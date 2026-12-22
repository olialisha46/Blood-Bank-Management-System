<?php
require_once 'includes/functions.php';
require_login();

$stock = stock_summary($conn);
$total_units   = array_sum($stock);
$total_donors  = $conn->query('SELECT COUNT(*) FROM donors')->fetch_row()[0];
$pending       = $conn->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'Pending'")->fetch_row()[0];
$expiring = $conn->query(
    "SELECT bag_no, blood_group, expiry_date, DATEDIFF(expiry_date, CURDATE()) AS days_left
     FROM donations WHERE status = 'Available' AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
     ORDER BY expiry_date"
);
$expired = $conn->query(
    "SELECT COUNT(*) FROM donations WHERE status = 'Available' AND expiry_date < CURDATE()"
)->fetch_row()[0];

$title = 'Dashboard';
require 'includes/header.php';
?>
<h2>Dashboard</h2>

<div class="cards">
    <div class="card"><div class="num"><?= $total_units ?></div><div>Usable units in stock</div></div>
    <div class="card"><div class="num"><?= $total_donors ?></div><div>Registered donors</div></div>
    <div class="card"><div class="num"><?= $pending ?></div><div>Pending requests</div></div>
    <div class="card warn"><div class="num"><?= $expired ?></div><div>Expired units to discard</div></div>
</div>

<h3>Stock by blood group</h3>
<div class="groups">
    <?php foreach ($stock as $group => $n): ?>
        <div class="group <?= $n == 0 ? 'empty' : ($n < 2 ? 'low' : '') ?>">
            <div class="g"><?= e($group) ?></div>
            <div class="n"><?= $n ?> unit<?= $n == 1 ? '' : 's' ?></div>
        </div>
    <?php endforeach; ?>
</div>

<h3>Expiring within 7 days</h3>
<table>
    <tr><th>Bag No.</th><th>Group</th><th>Expiry date</th><th>Days left</th></tr>
    <?php if ($expiring->num_rows === 0): ?>
        <tr><td colspan="4">No unit expires in the next 7 days.</td></tr>
    <?php endif; ?>
    <?php foreach ($expiring as $row): ?>
        <tr>
            <td><?= e($row['bag_no']) ?></td>
            <td><?= e($row['blood_group']) ?></td>
            <td><?= e($row['expiry_date']) ?></td>
            <td><?= e($row['days_left']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<?php require 'includes/footer.php'; ?>
