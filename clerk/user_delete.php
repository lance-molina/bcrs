<?php
// clerk/user_delete.php?id=<user_id>
// UC Delete Resident (R25). GET shows a confirmation page, POST deletes. Only allowed when
// every request of the resident is Cancelled (or there are none).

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
    try {
        $files = delete_resident($pdo, $user_id, current_user()['id']);
        foreach ($files as $file) {
            delete_proof_file($file);
        }
        flash_set('success', 'The account of ' . $me['full_name'] . ' was deleted.');
        redirect('/clerk/users.php');
    } catch (RuntimeException $e) {
        flash_set('error', $e->getMessage());
        redirect('/clerk/user_view.php?id=' . $user_id);
    }
}

$requests = requests_for_user($pdo, $user_id);
foreach ($requests as $q) {
    if ($q['status'] !== 'Cancelled') {
        flash_set('error', 'This resident has requests that are not Cancelled, so the account cannot be deleted. You can suspend it instead.');
        redirect('/clerk/user_view.php?id=' . $user_id);
    }
}

$page_title = 'Delete Account';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1>Delete this account?</h1>
        <p class="page-sub">The resident, their login and their <?= count($requests) ?> cancelled request<?= count($requests) === 1 ? '' : 's' ?>
            will be removed for good. This cannot be undone.</p>
    </div>
</div>
<div class="card">
    <dl class="detail-list">
        <dt>Resident</dt><dd><?= e($me['full_name']) ?></dd>
        <dt>Email</dt><dd><?= e($me['email']) ?></dd>
    </dl>
    <form method="post" action="<?= e(BASE_URL) ?>/clerk/user_delete.php" class="actions">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" value="<?= e($user_id) ?>">
        <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Delete account</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/user_view.php?id=<?= e($user_id) ?>">Keep it</a>
    </form>
</div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
