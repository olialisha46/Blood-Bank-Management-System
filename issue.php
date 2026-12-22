<?php
require_once 'includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT * FROM blood_requests WHERE request_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$req = $stmt->get_result()->fetch_assoc() or die('Request not found.');

// Confirm issue: everything happens inside one transaction so stock can never be issued twice
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $req['status'] === 'Pending') {
    check_csrf();
    $conn->begin_transaction();
    try {
        $bags = allocate_units($conn, $req['blood_group'], $req['units']);
        if (!$bags) {
            throw new Exception('Not enough compatible units in stock.');
        }
        $today = date('Y-m-d');
        $mark  = $conn->prepare("UPDATE donations SET status = 'Issued' WHERE donation_id = ? AND status = 'Available'");
        $log   = $conn->prepare('INSERT INTO issues (request_id, donation_id, issue_date, issued_by) VALUES (?,?,?,?)');
        foreach ($bags as $bag) {
            $mark->bind_param('i', $bag['donation_id']);
            $mark->execute();
            if ($mark->affected_rows !== 1) {
                throw new Exception('Stock changed while issuing. Please try again.');
            }
            $log->bind_param('iisi', $id, $bag['donation_id'], $today, $_SESSION['user_id']);
            $log->execute();
        }
        $done = $conn->prepare("UPDATE blood_requests SET status = 'Fulfilled' WHERE request_id = ?");
        $done->bind_param('i', $id);
        $done->execute();
        $conn->commit();
        flash(count($bags) . ' unit(s) issued for ' . $req['patient_name'] . '.');
        redirect("issue.php?id=$id");
    } catch (Exception $ex) {
        $conn->rollback();
        flash($ex->getMessage(), 'error');
        redirect("issue.php?id=$id");
    }
}

$proposal = $req['status'] === 'Pending' ? allocate_units($conn, $req['blood_group'], $req['units']) : [];
$issued = $conn->prepare(
    'SELECT i.issue_date, dn.bag_no, dn.blood_group, dn.expiry_date, u.full_name AS staff
     FROM issues i JOIN donations dn ON dn.donation_id = i.donation_id JOIN users u ON u.user_id = i.issued_by
     WHERE i.request_id = ?'
);
$issued->bind_param('i', $id);
$issued->execute();
$issued = $issued->get_result();

$title = 'Issue Blood';
$active = 'requests.php';
require 'includes/header.php';
?>
<h2>Request #<?= $req['request_id'] ?></h2>
<div class="panel">
    <strong><?= e($req['patient_name']) ?></strong> &middot; <?= e($req['hospital']) ?><br>
    Needs <strong><?= e($req['units']) ?> unit(s) of <?= e($req['blood_group']) ?></strong>
    &middot; requested on <?= e($req['request_date']) ?> &middot; status: <?= e($req['status']) ?>
</div>

<?php if ($req['status'] === 'Pending'): ?>
    <p class="hint">Compatible groups for <?= e($req['blood_group']) ?>, in the order the system uses them:
        <strong><?= e(implode(', ', compatible_groups($req['blood_group']))) ?></strong></p>

    <?php if ($proposal): ?>
        <h3>Units selected (first expiry, first out)</h3>
        <table>
            <tr><th>Bag No.</th><th>Group</th><th>Expiry date</th></tr>
            <?php foreach ($proposal as $p): ?>
                <tr><td><?= e($p['bag_no']) ?></td><td><?= e($p['blood_group']) ?></td><td><?= e($p['expiry_date']) ?></td></tr>
            <?php endforeach; ?>
        </table>
        <form method="post">
            <?= csrf_field() ?>
            <button type="submit">Confirm and issue</button>
            <a class="btn grey" href="requests.php">Back</a>
        </form>
    <?php else: ?>
        <div class="alert error">Not enough compatible units in stock. Use <a href="search.php?group=<?= urlencode($req['blood_group']) ?>">Find Donors</a> to call eligible donors.</div>
    <?php endif; ?>
<?php else: ?>
    <h3>Issued units</h3>
    <table>
        <tr><th>Bag No.</th><th>Group</th><th>Expiry date</th><th>Issued on</th><th>Issued by</th></tr>
        <?php foreach ($issued as $row): ?>
            <tr><td><?= e($row['bag_no']) ?></td><td><?= e($row['blood_group']) ?></td><td><?= e($row['expiry_date']) ?></td>
                <td><?= e($row['issue_date']) ?></td><td><?= e($row['staff']) ?></td></tr>
        <?php endforeach; ?>
        <?php if ($issued->num_rows === 0): ?><tr><td colspan="5">Nothing was issued for this request.</td></tr><?php endif; ?>
    </table>
    <a class="btn grey" href="requests.php">Back</a>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
