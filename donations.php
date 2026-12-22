<?php
require_once 'includes/functions.php';
require_login();

$donor_id = (int)($_GET['donor_id'] ?? $_POST['donor_id'] ?? 0);
$donor = null;
if ($donor_id) {
    $stmt = $conn->prepare('SELECT * FROM donors WHERE donor_id = ?');
    $stmt->bind_param('i', $donor_id);
    $stmt->execute();
    $donor = $stmt->get_result()->fetch_assoc();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $donor) {
    check_csrf();
    $hb_text = trim($_POST['hemoglobin'] ?? '');
    if (!is_numeric($hb_text) || $hb_text < 5 || $hb_text > 25) {
        $errors[] = 'Enter hemoglobin between 5 and 25 g/dL.';
    } else {
        $hb = round((float)$hb_text, 1);
        $errors = donor_eligibility($conn, $donor, $hb);
    }

    if (!$errors) {
        $today  = date('Y-m-d');
        $expiry = date('Y-m-d', strtotime('+' . SHELF_LIFE_DAYS . ' days'));

        // Save first with a temporary bag number, then use the new row id
        // to make BB-0001, BB-0002 ... so two staff saving together never get the same number.
        $conn->begin_transaction();
        $temp = 'TMP-' . bin2hex(random_bytes(6));
        $stmt = $conn->prepare(
            'INSERT INTO donations (bag_no, donor_id, blood_group, hemoglobin, donation_date, expiry_date, recorded_by)
             VALUES (?,?,?,?,?,?,?)'
        );
        $stmt->bind_param('sisdssi', $temp, $donor_id, $donor['blood_group'], $hb, $today, $expiry, $_SESSION['user_id']);
        $stmt->execute();
        $new_id = $conn->insert_id;
        $bag_no = sprintf('BB-%04d', $new_id);
        $stmt = $conn->prepare('UPDATE donations SET bag_no = ? WHERE donation_id = ?');
        $stmt->bind_param('si', $bag_no, $new_id);
        $stmt->execute();
        $conn->commit();
        flash("Donation recorded. Bag $bag_no ({$donor['blood_group']}) added to stock, expires on $expiry.");
        redirect('donations.php');
    }
}

$all_donors = $conn->query('SELECT donor_id, full_name, blood_group, phone FROM donors ORDER BY full_name');
$recent = $conn->query(
    'SELECT dn.*, d.full_name FROM donations dn JOIN donors d ON d.donor_id = dn.donor_id
     ORDER BY dn.donation_id DESC LIMIT 15'
);

$title = 'Donations';
require 'includes/header.php';
?>
<h2>Record a Donation</h2>

<form method="get" class="toolbar">
    <select name="donor_id" onchange="this.form.submit()">
        <option value="">-- choose donor --</option>
        <?php foreach ($all_donors as $d): ?>
            <option value="<?= $d['donor_id'] ?>" <?= $d['donor_id'] == $donor_id ? 'selected' : '' ?>>
                <?= e("{$d['full_name']} ({$d['blood_group']}) - {$d['phone']}") ?>
            </option>
        <?php endforeach; ?>
    </select>
    <noscript><button type="submit">Select</button></noscript>
</form>

<?php if ($donor):
    $pre_check = donor_eligibility($conn, $donor);   // check age, weight and gap before Hb test
?>
    <div class="panel">
        <strong><?= e($donor['full_name']) ?></strong> &middot; <?= e($donor['blood_group']) ?> &middot;
        Age <?= age_from_dob($donor['dob']) ?> &middot; <?= e($donor['weight_kg']) ?> kg
    </div>

    <?php foreach (($errors ?: $pre_check) as $err): ?>
        <div class="alert error">Not eligible: <?= e($err) ?></div>
    <?php endforeach; ?>

    <?php if (!$pre_check): ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="donor_id" value="<?= $donor_id ?>">
        <label>Hemoglobin (g/dL)
            <input type="number" name="hemoglobin" step="0.1" min="5" max="25" required>
        </label>
        <div class="wide">
            <button type="submit">Save donation</button>
        </div>
        <p class="hint wide">A new bag is added to stock with an expiry date <?= SHELF_LIFE_DAYS ?> days from today.</p>
    </form>
    <?php endif; ?>
<?php endif; ?>

<h3>Recent donations</h3>
<table>
    <tr><th>Bag No.</th><th>Donor</th><th>Group</th><th>Hb</th><th>Donated</th><th>Expires</th><th>Status</th></tr>
    <?php foreach ($recent as $r): ?>
    <tr>
        <td><?= e($r['bag_no']) ?></td>
        <td><?= e($r['full_name']) ?></td>
        <td><?= e($r['blood_group']) ?></td>
        <td><?= e($r['hemoglobin']) ?></td>
        <td><?= e($r['donation_date']) ?></td>
        <td><?= e($r['expiry_date']) ?></td>
        <td><?= e($r['status']) ?></td>
    </tr>
    <?php endforeach; ?>
</table>
<?php require 'includes/footer.php'; ?>
