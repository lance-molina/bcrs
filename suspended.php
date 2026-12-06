<?php
// suspended.php
// Shown when a suspended account tries to log in or use the system (R23).

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title  = 'Account Suspended';
$auth_layout = 'login';
require __DIR__ . '/includes/header.php';
?>

<div class="auth-card">
    <h1>Account suspended</h1>
    <p class="auth-sub">This account cannot be used right now. Please visit the barangay hall and ask the clerk to
        open it again.</p>
    <div class="actions">
        <a class="btn" href="<?= e(BASE_URL) ?>/login.php"><?= icon('arrow-left') ?> Back to Log In</a>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
