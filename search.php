<?php
require_once 'includes/functions.php';
require_login();

// Find donors who can give blood to a patient of the chosen group and are eligible today
$group = $_GET['group'] ?? '';
$results = [];
if (in_array($group, BLOOD_GROUPS)) {
    $groups = compatible_groups($group);
    $marks  = implode(',', array_fill(0, count($groups), '?'));
    $stmt = $conn->prepare("SELECT * FROM donors WHERE blood_group IN ($marks) ORDER BY FIELD(blood_group, $marks), full_name");
    $params = array_merge($groups, $groups);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    foreach ($stmt->get_result() as $d) {
        $d['reasons'] = donor_eligibility($conn, $d);
        $results[] = $d;
    }
}

$title = 'Find Donors';
require 'includes/header.php';
?>
<h2>Find Donors for a Patient</h2>
<form method="get" class="toolbar">
    <label>Patient's blood group
        <select name="group">
            <option value="">-- select --</option>
            <?php foreach (BLOOD_GROUPS as $g): ?>
                <option <?= $g === $group ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Find</button>
</form>

<?php if ($group): ?>
    <p class="hint">A <?= e($group) ?> patient can receive from: <strong><?= e(implode(', ', compatible_groups($group))) ?></strong></p>
    <table>
        <tr><th>Name</th><th>Group</th><th>Phone</th><th>Address</th><th>Can donate today?</th></tr>
        <?php foreach ($results as $d): ?>
        <tr class="<?= $d['reasons'] ? 'muted' : '' ?>">
            <td><?= e($d['full_name']) ?></td>
            <td><span class="badge"><?= e($d['blood_group']) ?></span></td>
            <td><?= e($d['phone']) ?></td>
            <td><?= e($d['address']) ?></td>
            <td><?= $d['reasons'] ? 'No - ' . e(implode(' ', $d['reasons'])) : '<strong>Yes</strong>' ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?><tr><td colspan="5">No compatible donor registered.</td></tr><?php endif; ?>
    </table>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
