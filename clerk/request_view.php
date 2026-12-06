<?php
// clerk/request_view.php?id=<request_id>
// One request in full: resident, purpose, proof file and every decision made on it. Read only.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

$request = get_request($pdo, (int) get_string('id'));
if (!$request) {
    flash_set('error', 'Request not found.');
    redirect('/clerk/dashboard.php');
}
$reviews = reviews_for_request($pdo, (int) $request['request_id']);
$stage_names = ['clerk' => 'Clerk', 'captain' => 'Punong Barangay'];
$decision_names = ['forward' => 'Forwarded', 'approve' => 'Approved', 'reject' => 'Rejected'];

$page_title = 'Request ' . $request['request_no'];
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Request <span class="mono"><?= e($request['request_no']) ?></span></h1>
        <p class="page-sub"><?= e($request['type_name']) ?> &middot; <?= e(money($request['fee'])) ?></p>
    </div>
    <?= status_badge($request['status']) ?>
</div>

<div class="card">
    <dl class="detail-list">
        <dt>Resident</dt>
        <dd><a href="<?= e(BASE_URL) ?>/clerk/user_view.php?id=<?= e($request['owner_id']) ?>"><?= e($request['full_name']) ?></a></dd>
        <dt>Address</dt><dd><?= e($request['address']) ?></dd>
        <dt>Contact No.</dt><dd><?= e($request['contact_no']) ?></dd>
        <dt>Purpose</dt><dd><?= e($request['purpose']) ?></dd>
        <dt>Requested</dt><dd class="mono"><?= e(date('M j, Y g:i A', strtotime($request['requested_at']))) ?></dd>
        <?php if ($request['last_updated']): ?>
            <dt>Last updated</dt><dd class="mono"><?= e(date('M j, Y g:i A', strtotime($request['last_updated']))) ?></dd>
        <?php endif; ?>
        <dt>Proof file</dt>
        <dd>
            <?php if ($request['proof_file']): ?>
                <a href="<?= e(BASE_URL) ?>/proof.php?id=<?= e($request['request_id']) ?>" target="_blank" rel="noopener"><?= icon('paperclip') ?> <?= e($request['proof_original']) ?></a>
            <?php else: ?>
                <span class="hint">None attached.</span>
            <?php endif; ?>
        </dd>
    </dl>
</div>

<h2>Decisions</h2>
<?php if (empty($reviews)): ?>
    <p class="empty"><?= icon('inbox') ?> No decisions yet.</p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Decisions">
        <table>
            <thead><tr><th>When</th><th>Who</th><th>Decision</th><th>Remarks</th></tr></thead>
            <tbody>
            <?php foreach ($reviews as $rv): ?>
                <tr>
                    <td class="nowrap mono"><?= e(date('M j, Y g:i A', strtotime($rv['decided_at']))) ?></td>
                    <td><?= e($rv['full_name']) ?><br><span class="hint"><?= e($stage_names[$rv['stage']] ?? $rv['stage']) ?></span></td>
                    <td><?= e($decision_names[$rv['decision']] ?? $rv['decision']) ?></td>
                    <td><?= e($rv['remarks'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="actions">
    <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/dashboard.php"><?= icon('arrow-left') ?> Dashboard</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
