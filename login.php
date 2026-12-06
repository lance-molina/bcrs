<?php
// login.php
// UC Log In: email and password for all roles (R2, R3).

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// The box with the demo accounts. Set to false before any real use.
const SHOW_DEMO_LOGINS = true;

// The sample accounts shown in that box: label, email, password
$demo_accounts = [
    ['Resident',                  'resident@bucandala4.test', 'Resident@123'],
    ['Clerk',                     'clerk@bucandala4.test',    'Clerk@123'],
    ['Punong Barangay (captain)', 'captain@bucandala4.test',  'Captain@123'],
];

// Already logged in: go to the home page.
// This runs before header.php, so a waiting message is shown on the home page.
if (current_user() !== null) {
    redirect(home_path(current_user()['role']));
}

$email  = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email    = trim(post_string('email'));
    $password = post_string('password');

    if ($email === '') {
        $errors['email'] = 'Email is required.';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        // The same lookup that registration uses to find a taken email
        $user = find_user_by_email($pdo, $email);

        if ($user && password_verify($password, $user['password_hash'])) {
            // R23: the password was right, but a suspended account cannot log in
            if ((int) $user['is_suspended'] === 1) {
                redirect('/suspended.php');
            }
            login_user($user);
            flash_set('success', 'You are now logged in.');
            redirect(home_path($user['role']));
        }

        // The same message for a wrong email and a wrong password (R2)
        flash_set('error', 'Wrong email or password.');
    }
}

$page_title  = 'Log In';
$auth_layout = 'login';   // shown without the menu, as a centred card
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <img class="auth-seal" src="<?= e(BASE_URL) ?>/assets/images/Bucandala_IV_Logo.png"
         alt="Seal of Barangay Bucandala IV">
    <h1>Log In</h1>
    <p class="auth-sub">Both fields are required.</p>

    <form method="post" action="<?= e(BASE_URL) ?>/login.php">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100" autocomplete="username"
                   value="<?= e($email) ?>">
            <?= field_error($errors, 'email') ?>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-field">
                <input type="password" id="password" name="password" autocomplete="current-password">
            </div>
            <?= field_error($errors, 'password') ?>
        </div>

        <button type="submit" class="btn btn-block"><?= icon('right-to-bracket') ?> Log In</button>
    </form>

    <p class="auth-switch">New resident? <a href="<?= e(BASE_URL) ?>/register.php">Create an account</a></p>
</div>

<?php if (SHOW_DEMO_LOGINS): ?>
    <!-- Sample accounts for the local demo. Choosing one only fills in the form above;
         the person still presses Log In, and the normal password check runs. -->
    <details class="demo-tray">
        <summary><?= icon('key') ?> Demo accounts</summary>
        <p>For local demonstration only. Choose an account to fill in the form, then press Log In.</p>
        <ul>
            <?php foreach ($demo_accounts as [$demo_label, $demo_email, $demo_password]): ?>
                <li>
                    <button type="button" class="demo-account"
                            data-email="<?= e($demo_email) ?>" data-password="<?= e($demo_password) ?>">
                        <strong><?= e($demo_label) ?></strong>
                        <span><?= e($demo_email) ?></span>
                        <span>Password: <?= e($demo_password) ?></span>
                        <span class="demo-fill"><?= icon('pen') ?> Fill in the form</span>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </details>

    <script>
    // Copy the chosen account into the log in form. Nothing is sent until Log In is pressed.
    document.querySelectorAll('.demo-account').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('email').value = button.dataset.email;
            var password = document.getElementById('password');
            password.value = button.dataset.password;
            password.focus();
        });
    });
    </script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
