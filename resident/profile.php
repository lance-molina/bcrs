<?php
// resident/profile.php
// UC Edit My Details: civil status, address and contact number (R21).
// Name, birthdate and email are not changed here.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('resident');

$civil_statuses = ['Single', 'Married', 'Widowed', 'Separated'];
$me = get_resident_by_user($pdo, current_user()['id']);

$d = [
    'civil_status' => $me['civil_status'],
    'address'      => $me['address'],
    'contact_no'   => $me['contact_no'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (array_keys($d) as $name) {
        $d[$name] = post_text($name);
    }

    if (!in_array($d['civil_status'], $civil_statuses, true)) {
        $errors['civil_status'] = 'Choose a civil status from the list.';
    }
    if ($d['address'] === '') {
        $errors['address'] = 'Address is required.';
    } elseif (mb_strlen($d['address']) > 150) {
        $errors['address'] = 'Address must be at most 150 characters.';
    }
    if ($d['contact_no'] === '') {
        $errors['contact_no'] = 'Contact number is required.';
    } elseif (!preg_match('/^[0-9+\- ]{7,20}$/', $d['contact_no'])) {
        $errors['contact_no'] = 'Contact number must be 7 to 20 characters: digits, spaces, + or - only.';
    }

    if (empty($errors)) {
        try {
            update_resident_profile($pdo, current_user()['id'], $d['civil_status'], $d['address'], $d['contact_no']);
            flash_set('success', 'Your details were saved.');
            redirect('/resident/profile.php');
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }
    } else {
        flash_set('error', 'Please correct the errors in the form.');
    }
}

$page_title = 'My Details';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1>My Details</h1>
        <p class="page-sub">Keep your address and contact number up to date. To change your name or birthdate, ask the barangay clerk.</p>
    </div>
</div>

<div class="card">
    <dl class="detail-list">
        <dt>Name</dt><dd><?= e($me['full_name']) ?></dd>
        <dt>Email</dt><dd><?= e($me['email']) ?></dd>
        <dt>Birthdate</dt><dd><?= e(date('M j, Y', strtotime($me['birthdate']))) ?></dd>
    </dl>

    <form method="post" action="<?= e(BASE_URL) ?>/resident/profile.php">
        <?= csrf_field() ?>
        <div class="form-group">
            <label for="civil_status">Civil status</label>
            <select id="civil_status" name="civil_status">
                <?php foreach ($civil_statuses as $s): ?>
                    <option value="<?= e($s) ?>" <?= $d['civil_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'civil_status') ?>
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" maxlength="150" value="<?= e($d['address']) ?>">
            <?= field_error($errors, 'address') ?>
        </div>
        <div class="form-group">
            <label for="contact_no">Contact number</label>
            <input type="text" id="contact_no" name="contact_no" maxlength="20" value="<?= e($d['contact_no']) ?>">
            <?= field_error($errors, 'contact_no') ?>
        </div>
        <div class="actions">
            <button type="submit" class="btn"><?= icon('floppy-disk') ?> Save changes</button>
        </div>
    </form>
</div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
