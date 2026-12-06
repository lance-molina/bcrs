<?php
// clerk/user_view.php?id=<user_id>
// One resident: details, all their requests, and the Suspend / Delete buttons (R23 to R25).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('clerk');

$me = get_resident_by_user($pdo, (int) get_string('id'));
if (!$me) {
    flash_set('error', 'Resident not found.');
    redirect('/clerk/users.php');
}
$requests = requests_for_user($pdo, (int) $me['user_id']);

// The account can only be deleted when every request is Cancelled (R25)
$can_delete = true;
foreach ($requests as $q) {
    if ($q['status'] !== 'Cancelled') {
        $can_delete = false;
    }
}

$page_title = 'Resident ' . $me['full_name'];
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= e($me['full_name']) ?></h1>
        <p class="page-sub"><?= e($me['email']) ?></p>
    </div>
    <?= $me['is_suspended'] ? '<span class="badge badge-rejected">Suspended</span>' : '<span class="badge badge-released">Active</span>' ?>
</div>

<div class="card">
    <dl class="detail-list">
        <dt>Birthdate</dt><dd><?= e(date('M j, Y', strtotime($me['birthdate']))) ?></dd>
        <dt>Civil status</dt><dd><?= e($me['civil_status']) ?></dd>
        <dt>Address</dt><dd><?= e($me['address']) ?></dd>
        <dt>Contact No.</dt><dd><?= e($me['contact_no']) ?></dd>
        <dt>Registered</dt><dd class="mono"><?= e(date('M j, Y g:i A', strtotime($me['created_at']))) ?></dd>
    </dl>
    <div class="actions">
        <a class="btn <?= $me['is_suspended'] ? '' : 'btn-secondary' ?>"
           href="<?= e(BASE_URL) ?>/clerk/user_suspend.php?id=<?= e($me['user_id']) ?>"><?= icon($me['is_suspended'] ? 'user-check' : 'user-slash') ?>
            <?= $me['is_suspended'] ? 'Unsuspend account' : 'Suspend account' ?></a>
        <?php if ($can_delete): ?>
            <a class="btn btn-ghost-danger" href="<?= e(BASE_URL) ?>/clerk/user_delete.php?id=<?= e($me['user_id']) ?>"><?= icon('trash') ?> Delete account</a>
        <?php else: ?>
            <span class="hint">The account cannot be deleted while a request is not Cancelled. Suspend it instead.</span>
        <?php endif; ?>
    </div>
</div>

<h2>Requests</h2>
<?php if (empty($requests)): ?>
    <p class="empty"><?= icon('folder-open') ?> This resident has no requests.</p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Requests of this resident">
        <table class="table-wide">
            <thead><tr><th>Request No.</th><th>Certificate</th><th>Purpose</th><th>Requested</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $q): ?>
                <tr>
                    <td class="nowrap"><a class="mono" href="<?= e(BASE_URL) ?>/clerk/request_view.php?id=<?= e($q['request_id']) ?>"><?= e($q['request_no']) ?></a></td>
                    <td><?= e($q['type_name']) ?></td>
                    <td><?= e($q['purpose']) ?></td>
                    <td class="nowrap mono"><?= e(date('M j, Y', strtotime($q['requested_at']))) ?></td>
                    <td><?= status_badge($q['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="actions">
    <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/users.php"><?= icon('arrow-left') ?> Users</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
