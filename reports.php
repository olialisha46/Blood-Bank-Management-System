<?php
require_once 'includes/functions.php';
require_login();

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
if (!strtotime($from) || !strtotime($to)) { $from = date('Y-m-01'); $to = date('Y-m-d'); }
if ($from > $to) { [$from, $to] = [$to, $from]; }   // swap if dates are entered the wrong way

// Units collected, issued and discarded per group in the chosen period
$stmt = $conn->prepare(
    "SELECT blood_group,
        SUM(donation_date BETWEEN ? AND ?) AS collected
     FROM donations GROUP BY blood_group"
);
$stmt->bind_param('ss', $from, $to);
$stmt->execute();
$collected = array_fill_keys(BLOOD_GROUPS, 0);
foreach ($stmt->get_result() as $r) $collected[$r['blood_group']] = (int)$r['collected'];

$stmt = $conn->prepare(
    'SELECT dn.blood_group, COUNT(*) AS n FROM issues i JOIN donations dn ON dn.donation_id = i.donation_id
     WHERE i.issue_date BETWEEN ? AND ? GROUP BY dn.blood_group'
);
$stmt->bind_param('ss', $from, $to);
$stmt->execute();
$issued = array_fill_keys(BLOOD_GROUPS, 0);
foreach ($stmt->get_result() as $r) $issued[$r['blood_group']] = (int)$r['n'];

$discarded = array_fill_keys(BLOOD_GROUPS, 0);
foreach ($conn->query("SELECT blood_group, COUNT(*) n FROM donations WHERE status = 'Discarded' GROUP BY blood_group") as $r) {
    $discarded[$r['blood_group']] = (int)$r['n'];
}
$stock = stock_summary($conn);

$stmt = $conn->prepare("SELECT status, COUNT(*) n FROM blood_requests WHERE request_date BETWEEN ? AND ? GROUP BY status");
$stmt->bind_param('ss', $from, $to);
$stmt->execute();
$req = ['Pending' => 0, 'Fulfilled' => 0, 'Rejected' => 0];
foreach ($stmt->get_result() as $r) $req[$r['status']] = (int)$r['n'];

$title = 'Reports';
require 'includes/header.php';
?>
<h2>Reports</h2>
<form method="get" class="toolbar">
    <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
    <button type="submit">Show</button>
    <button type="button" class="grey" onclick="window.print()">Print</button>
</form>

<h3>Blood movement by group (<?= e($from) ?> to <?= e($to) ?>)</h3>
<table>
    <tr><th>Group</th><th>Collected</th><th>Issued</th><th>Discarded (all time)</th><th>In stock now</th></tr>
    <?php foreach (BLOOD_GROUPS as $g): ?>
    <tr><td><?= $g ?></td><td><?= $collected[$g] ?></td><td><?= $issued[$g] ?></td><td><?= $discarded[$g] ?></td><td><?= $stock[$g] ?></td></tr>
    <?php endforeach; ?>
    <tr class="total"><td>Total</td><td><?= array_sum($collected) ?></td><td><?= array_sum($issued) ?></td>
        <td><?= array_sum($discarded) ?></td><td><?= array_sum($stock) ?></td></tr>
</table>

<h3>Requests in the period</h3>
<table>
    <tr><th>Pending</th><th>Fulfilled</th><th>Rejected</th></tr>
    <tr><td><?= $req['Pending'] ?></td><td><?= $req['Fulfilled'] ?></td><td><?= $req['Rejected'] ?></td></tr>
</table>
<?php require 'includes/footer.php'; ?>
