<?php
// resident/request_delete.php?id=<request_id>
// UC Delete Cancelled Request (R22). GET shows a confirmation page, POST deletes.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('resident');

$request_id = (int) (($_SERVER['REQUEST_METHOD'] === 'POST') ? post_string('request_id') : get_string('id'));
$request    = get_request($pdo, $request_id);

if (!$request || (int) $request['owner_id'] !== current_user()['id']) {
    flash_set('error', 'Request not found.');
    redirect('/resident/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $file = delete_request($pdo, $request_id, current_user()['id']);
        delete_proof_file($file);
        flash_set('success', 'Request ' . $request['request_no'] . ' was deleted.');
    } catch (RuntimeException $e) {
        flash_set('error', $e->getMessage());
    }
    redirect('/resident/dashboard.php');
}

if ($request['status'] !== 'Cancelled') {
    flash_set('error', 'Only a Cancelled request can be deleted.');
    redirect('/resident/dashboard.php');
}

$page_title = 'Delete Request';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1>Delete this request?</h1>
        <p class="page-sub">This removes the request from your list for good. It cannot be undone.</p>
    </div>
</div>

<div class="card">
    <dl class="detail-list">
        <dt>Request No.</dt><dd class="mono"><?= e($request['request_no']) ?></dd>
        <dt>Certificate</dt><dd><?= e($request['type_name']) ?></dd>
        <dt>Purpose</dt><dd><?= e($request['purpose']) ?></dd>
        <dt>Status</dt><dd><?= status_badge($request['status']) ?></dd>
        <?php if ($request['proof_file']): ?>
            <dt>Proof file</dt><dd><?= e($request['proof_original']) ?> (will be deleted too)</dd>
        <?php endif; ?>
    </dl>
    <form method="post" action="<?= e(BASE_URL) ?>/resident/request_delete.php" class="actions">
        <?= csrf_field() ?>
        <input type="hidden" name="request_id" value="<?= e($request_id) ?>">
        <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Delete request</button>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/resident/dashboard.php">Keep it</a>
    </form>
</div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
