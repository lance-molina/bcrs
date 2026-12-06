<?php
// clerk/user_suspend.php?id=<user_id>
// UC Suspend / Unsuspend Resident (R23). GET shows a confirmation page, POST changes the account.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('clerk');

$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
$user_id = (int) ($is_post ? post_string('user_id') : get_string('id'));
$me      = get_resident_by_user($pdo, $user_id);

if (!$me) {
    flash_set('error', 'Resident not found.');
    redirect('/clerk/users.php');
}

if ($is_post) {
    csrf_check();
    $action = post_string('action');
    if (!in_array($action, ['suspend', 'unsuspend'], true)) {
        flash_set('error', 'Unknown action.');
        redirect('/clerk/user_view.php?id=' . $user_id);
    }
    try {
        set_suspended($pdo, $user_id, $action === 'suspend', current_user()['id']);
        flash_set('success', $me['full_name'] . ($action === 'suspend' ? ' was suspended.' : ' can log in again.'));
    } catch (RuntimeException $e) {
        flash_set('error', $e->getMessage());
    }
    redirect('/clerk/user_view.php?id=' . $user_id);
}

$suspending = !$me['is_suspended'];
$page_title = $suspending ? 'Suspend Account' : 'Unsuspend Account';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1><?= $suspending ? 'Suspend this account?' : 'Unsuspend this account?' ?></h1>
        <p class="page-sub"><?= $suspending
            ? 'The resident will be logged out and cannot log in until you unsuspend the account. Their requests are kept.'
            : 'The resident will be able to log in again.' ?></p>
    </div>
</div>
<div class="card">
    <dl class="detail-list">
        <dt>Resident</dt><dd><?= e($me['full_name']) ?></dd>
        <dt>Email</dt><dd><?= e($me['email']) ?></dd>
    </dl>
    <form method="post" action="<?= e(BASE_URL) ?>/clerk/user_suspend.php" class="actions">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" value="<?= e($user_id) ?>">
        <input type="hidden" name="action" value="<?= $suspending ? 'suspend' : 'unsuspend' ?>">
        <button type="submit" class="btn <?= $suspending ? 'btn-danger' : '' ?>"><?= icon($suspending ? 'user-slash' : 'user-check') ?>
            <?= $suspending ? 'Suspend account' : 'Unsuspend account' ?></button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/user_view.php?id=<?= e($user_id) ?>">Cancel</a>
    </form>
</div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
