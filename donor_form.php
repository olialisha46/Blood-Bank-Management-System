<?php
require_once 'includes/functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$donor = ['full_name' => '', 'gender' => '', 'dob' => '', 'blood_group' => '',
          'weight_kg' => '', 'phone' => '', 'address' => ''];

if ($id) {
    $stmt = $conn->prepare('SELECT * FROM donors WHERE donor_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $donor = $stmt->get_result()->fetch_assoc() or die('Donor not found.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach (array_keys($donor) as $field) {
        if (isset($_POST[$field])) $donor[$field] = trim($_POST[$field]);
    }

    // Validation
    check_text($donor['full_name'], 'full name', 3, 100, $errors);
    if (!in_array($donor['gender'], ['Male', 'Female', 'Other'])) $errors[] = 'Select gender.';
    if (!in_array($donor['blood_group'], BLOOD_GROUPS))           $errors[] = 'Select blood group.';
    if (!preg_match('/^9[678]\d{8}$/', $donor['phone']))         $errors[] = 'Phone must be a 10-digit Nepali mobile number.';
    if (!is_numeric($donor['weight_kg']) || $donor['weight_kg'] < 20 || $donor['weight_kg'] > 200)
                                                                  $errors[] = 'Enter a valid weight in kg.';
    check_text($donor['address'], 'address', 3, 150, $errors);
    $dob = DateTime::createFromFormat('!Y-m-d', $donor['dob']);
    // the date must exist (no 31 February) and must be in the past
    if (!$dob || $dob->format('Y-m-d') !== $donor['dob'] || $dob > new DateTime('today') || $dob < new DateTime('-100 years'))
                                                                  $errors[] = 'Enter a valid date of birth.';

    if (!$errors) {
        try {
            if ($id) {
                $stmt = $conn->prepare('UPDATE donors SET full_name=?, gender=?, dob=?, blood_group=?, weight_kg=?, phone=?, address=? WHERE donor_id=?');
                $stmt->bind_param('ssssdssi', $donor['full_name'], $donor['gender'], $donor['dob'],
                    $donor['blood_group'], $donor['weight_kg'], $donor['phone'], $donor['address'], $id);
            } else {
                $stmt = $conn->prepare('INSERT INTO donors (full_name, gender, dob, blood_group, weight_kg, phone, address) VALUES (?,?,?,?,?,?,?)');
                $stmt->bind_param('ssssdss', $donor['full_name'], $donor['gender'], $donor['dob'],
                    $donor['blood_group'], $donor['weight_kg'], $donor['phone'], $donor['address']);
            }
            $stmt->execute();
            flash($id ? 'Donor updated.' : 'Donor registered.');
            redirect('donors.php');
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() !== 1062) throw $ex;   // 1062 = duplicate value in a unique column
            $errors[] = 'Another donor already uses this phone number.';
        }
    }
}

$title = $id ? 'Edit Donor' : 'Add Donor';
$active = 'donors.php';
require 'includes/header.php';
?>
<h2><?= e($title) ?></h2>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" class="form">
    <?= csrf_field() ?>
    <label>Full name <input type="text" name="full_name" value="<?= e($donor['full_name']) ?>" maxlength="100" required></label>
    <label>Gender
        <select name="gender" required>
            <option value="">-- select --</option>
            <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                <option <?= $donor['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Date of birth (AD) <input type="date" name="dob" value="<?= e($donor['dob']) ?>" required></label>
    <label>Blood group
        <select name="blood_group" required>
            <option value="">-- select --</option>
            <?php foreach (BLOOD_GROUPS as $g): ?>
                <option <?= $donor['blood_group'] === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Weight (kg) <input type="number" step="0.1" name="weight_kg" value="<?= e($donor['weight_kg']) ?>" required></label>
    <label>Mobile number <input type="text" name="phone" value="<?= e($donor['phone']) ?>" maxlength="10" required></label>
    <label class="wide">Address <input type="text" name="address" value="<?= e($donor['address']) ?>" maxlength="150" required></label>
    <div class="wide">
        <button type="submit">Save</button>
        <a class="btn grey" href="donors.php">Cancel</a>
    </div>
</form>
<?php require 'includes/footer.php'; ?>
