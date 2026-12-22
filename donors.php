<?php
require_once 'includes/functions.php';
require_login();

// Delete (admin only, POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    check_csrf();
    require_admin();
    $id = (int)$_POST['delete_id'];
    try {
        $stmt = $conn->prepare('DELETE FROM donors WHERE donor_id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        flash('Donor deleted.');
    } catch (mysqli_sql_exception $ex) {
        flash('This donor has donation records, so the donor cannot be deleted.', 'error');
    }
    redirect('donors.php');
}

$q = trim($_GET['q'] ?? '');
$like = "%$q%";
$stmt = $conn->prepare(
    "SELECT d.*, (SELECT MAX(donation_date) FROM donations WHERE donor_id = d.donor_id) AS last_donation
     FROM donors d
     WHERE d.full_name LIKE ? OR d.phone LIKE ? OR d.address LIKE ? OR d.blood_group = ?
     ORDER BY d.full_name"
);
$stmt->bind_param('ssss', $like, $like, $like, $q);
$stmt->execute();
$donors = $stmt->get_result();

$title = 'Donors';
$active = 'donors.php';
require 'includes/header.php';
?>
<h2>Donors</h2>
<div class="toolbar">
    <form method="get" class="inline">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, phone, address or group">
        <button type="submit">Search</button>
    </form>
    <a class="btn" href="donor_form.php">+ Add Donor</a>
</div>

<table>
    <tr><th>#</th><th>Name</th><th>Gender</th><th>Age</th><th>Group</th><th>Phone</th><th>Address</th><th>Last donation</th><th>Action</th></tr>
    <?php $i = 1; foreach ($donors as $d): ?>
    <tr>
        <td><?= $i++ ?></td>
        <td><?= e($d['full_name']) ?></td>
        <td><?= e($d['gender']) ?></td>
        <td><?= age_from_dob($d['dob']) ?></td>
        <td><span class="badge"><?= e($d['blood_group']) ?></span></td>
        <td><?= e($d['phone']) ?></td>
        <td><?= e($d['address']) ?></td>
        <td><?= e($d['last_donation'] ?? '-') ?></td>
        <td class="actions">
            <a href="donor_form.php?id=<?= $d['donor_id'] ?>">Edit</a>
            <a href="donations.php?donor_id=<?= $d['donor_id'] ?>">Donate</a>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <form method="post" class="inline" onsubmit="return confirm('Delete this donor?');">
                <?= csrf_field() ?>
                <input type="hidden" name="delete_id" value="<?= $d['donor_id'] ?>">
                <button class="link danger" type="submit">Delete</button>
            </form>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if ($donors->num_rows === 0): ?><tr><td colspan="9">No donor found.</td></tr><?php endif; ?>
</table>
<?php require 'includes/footer.php'; ?>
