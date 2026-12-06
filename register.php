<?php
// register.php
// UC Register Account: creates a resident account (R1, R4).

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// A logged-in user goes to their own home page
if (current_user() !== null) {
    redirect(home_path(current_user()['role']));
}

$civil_statuses = ['Single', 'Married', 'Widowed', 'Separated'];

// Values shown in the form (filled again if there is an error)
$d = [
    'full_name'    => '',
    'birthdate'    => '',
    'civil_status' => '',
    'address'      => '',
    'contact_no'   => '',
    'email'        => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach (array_keys($d) as $name) {
        $d[$name] = trim(post_string($name));
    }

    // Passwords are used exactly as typed (no trim)
    $password         = post_string('password');
    $password_confirm = post_string('password_confirm');

    // ----- Server-side validation (R1) -----
    // The maximum lengths are the column sizes in the database

    if ($d['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (mb_strlen($d['full_name']) > 100) {
        $errors['full_name'] = 'Full name must be at most 100 characters.';
    }

    if ($d['birthdate'] === '') {
        $errors['birthdate'] = 'Birthdate is required.';
    } elseif (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d['birthdate'], $m)
        || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        $errors['birthdate'] = 'Birthdate must be a valid date.';
    } elseif ($d['birthdate'] > date('Y-m-d')) {
        $errors['birthdate'] = 'Birthdate cannot be in the future.';
    } elseif ($d['birthdate'] < '1900-01-01') {
        $errors['birthdate'] = 'Birthdate cannot be earlier than 1900.';
    }

    if ($d['civil_status'] === '') {
        $errors['civil_status'] = 'Civil status is required.';
    } elseif (!in_array($d['civil_status'], $civil_statuses, true)) {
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

    if ($d['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (mb_strlen($d['email']) > 100) {
        $errors['email'] = 'Email must be at most 100 characters.';
    } elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    // At least 8 characters, an uppercase and a lowercase letter (password_problem() in functions.php)
    $problem = password_problem($password);
    if ($problem !== '') {
        $errors['password'] = $problem;
    }

    if ($password_confirm === '') {
        $errors['password_confirm'] = 'Please type the password again.';
    } elseif ($password_confirm !== $password) {
        $errors['password_confirm'] = 'The passwords do not match.';
    }

    // ----- Save -----
    if (empty($errors)) {
        try {
            register_resident($pdo, $d + ['password' => $password]);
            flash_set('success', 'Your account was created. You can now log in.');
            redirect('/login.php');   // redirect, so a refresh does not submit again
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }
    } else {
        flash_set('error', 'Please correct the errors in the form.');
    }
}

$page_title  = 'Register';
$auth_layout = 'register';   // shown without the menu, as a centred card
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <h1>Resident Registration</h1>
    <p class="auth-sub">All fields are required.</p>

    <form method="post" action="<?= e(BASE_URL) ?>/register.php">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" maxlength="100"
                   value="<?= e($d['full_name']) ?>">
            <?= field_error($errors, 'full_name') ?>
        </div>

        <div class="form-row">
        <div class="form-group">
            <label for="birthdate">Birthdate</label>
            <input type="date" id="birthdate" name="birthdate" value="<?= e($d['birthdate']) ?>">
            <?= field_error($errors, 'birthdate') ?>
        </div>

        <div class="form-group">
            <label for="civil_status">Civil status</label>
            <select id="civil_status" name="civil_status">
                <option value="">-- Select --</option>
                <?php foreach ($civil_statuses as $status): ?>
                    <option value="<?= e($status) ?>" <?= $d['civil_status'] === $status ? 'selected' : '' ?>>
                        <?= e($status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'civil_status') ?>
        </div>
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" maxlength="150"
                   value="<?= e($d['address']) ?>">
            <?= field_error($errors, 'address') ?>
        </div>

        <div class="form-group">
            <label for="contact_no">Contact number</label>
            <input type="text" id="contact_no" name="contact_no" maxlength="20"
                   value="<?= e($d['contact_no']) ?>">
            <?= field_error($errors, 'contact_no') ?>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100"
                   value="<?= e($d['email']) ?>">
            <?= field_error($errors, 'email') ?>
        </div>

        <!-- Passwords are never filled in again, for safety -->
        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-field">
                <input type="password" id="password" name="password" autocomplete="new-password"
                       aria-describedby="pw_hint pw_rules">
            </div>
            <!-- Without JavaScript only this line shows. password-checklist.js replaces it with the live checklist. -->
            <span class="hint" id="pw_hint">At least 8 characters, with an uppercase and a lowercase letter.</span>
            <div class="pw-live" id="pw_live" hidden>
                <div class="pw-meter" id="pw_meter" data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                <p class="pw-strength" id="pw_strength" aria-live="polite">Strength: type a password</p>
                <ul class="pw-rules" id="pw_rules">
                    <li data-rule="length"><span class="pw-icon" aria-hidden="true"></span>8 or more characters</li>
                    <li data-rule="upper"><span class="pw-icon" aria-hidden="true"></span>An uppercase letter (A to Z)</li>
                    <li data-rule="lower"><span class="pw-icon" aria-hidden="true"></span>A lowercase letter (a to z)</li>
                </ul>
            </div>
            <?= field_error($errors, 'password') ?>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirm password</label>
            <div class="password-field">
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password"
                       aria-describedby="pw_match">
            </div>
            <p class="pw-match" id="pw_match" aria-live="polite" hidden></p>
            <?= field_error($errors, 'password_confirm') ?>
        </div>

        <button type="submit" class="btn btn-block"><?= icon('user-plus') ?> Register</button>
    </form>

    <p class="auth-switch">Already have an account? <a href="<?= e(BASE_URL) ?>/login.php">Log in</a></p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
