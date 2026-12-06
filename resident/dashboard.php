<?php
// resident/dashboard.php
// UC Track Request Status: the logged-in resident's own requests (R9, R10).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('resident');

// Only MY requests, newest first.
// reject_remarks = the remarks of the latest "reject" review of the request.
$stmt = $pdo->prepare(
    "SELECT cr.request_id, cr.request_no, cr.purpose, cr.status, cr.requested_at, cr.proof_file, cr.proof_original,
            ct.type_name, ct.fee,
            (SELECT rv.remarks
             FROM request_reviews rv
             WHERE rv.request_id = cr.request_id AND rv.decision = 'reject'
             ORDER BY rv.decided_at DESC, rv.review_id DESC
             LIMIT 1) AS reject_remarks
     FROM certificate_requests cr
     JOIN residents r ON r.resident_id = cr.resident_id
     JOIN certificate_types ct ON ct.type_id = cr.type_id
     WHERE r.user_id = ?
     ORDER BY cr.requested_at DESC, cr.request_id DESC"
);
$stmt->execute([current_user()['id']]);
$requests = $stmt->fetchAll();

$page_title = 'My Requests';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>My Requests</h1>
        <p class="page-sub">Follow each certificate request from the day you send it until it is released.</p>
    </div>
    <a class="btn" href="<?= e(BASE_URL) ?>/resident/request_new.php"><?= icon('plus') ?> New Request</a>
</div>

<?php if (empty($requests)): ?>
    <p class="empty"><?= icon('folder-open') ?> You have no requests yet. Use New Request to send your first one.</p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="My requests">
        <table class="table-wide table-stack">
            <thead>
                <tr>
                    <th>Request No.</th>
                    <th>Certificate Type</th>
                    <th class="text-right">Fee</th>
                    <th>Purpose</th>
                    <th>Date Requested</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $row): ?>
                    <?php $time = strtotime($row['requested_at']); ?>
                    <!-- data-label is the column name shown on narrow screens -->
                    <tr>
                        <td class="nowrap mono" data-label="Request No."><?= e($row['request_no']) ?></td>
                        <td data-label="Certificate"><?= e($row['type_name']) ?></td>
                        <td class="text-right mono" data-label="Fee"><?= e(money($row['fee'])) ?></td>
                        <td data-label="Purpose"><?= e($row['purpose']) ?>
                            <?php if ($row['proof_file']): ?>
                                <br><a class="proof-link" href="<?= e(BASE_URL) ?>/proof.php?id=<?= e($row['request_id']) ?>" target="_blank" rel="noopener"><?= icon('paperclip') ?> Proof</a>
                            <?php endif; ?></td>
                        <td class="nowrap mono" data-label="Requested"><div class="cell"><?= e(date('M j, Y', $time)) ?><br><?= e(date('g:i A', $time)) ?></div></td>
                        <td data-label="Status">
                            <div class="cell">
                                <?= status_badge($row['status']) ?>
                                <?php if ($row['status'] === 'Rejected'): ?>
                                    <span class="remarks"><strong>Reason:</strong> <?= e($row['reject_remarks']) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($row['status'] === 'Pending'): ?>
                              <div class="row-actions">
                                <a class="btn btn-small btn-secondary" href="<?= e(BASE_URL) ?>/resident/request_edit.php?id=<?= e($row['request_id']) ?>"><?= icon('pen') ?> Edit</a>
                                <form method="post" action="<?= e(BASE_URL) ?>/resident/request_cancel.php"
                                      data-confirm="Request <?= e($row['request_no']) ?> will be cancelled. This cannot be undone. To get the certificate you would need to send a new request."
                                      data-confirm-title="Cancel this request?" data-confirm-yes="Cancel request" data-confirm-tone="danger">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= e($row['request_id']) ?>">
                                    <button type="submit" class="btn btn-small btn-ghost-danger"><?= icon('ban') ?> Cancel</button>
                                </form>
                              </div>
                            <?php elseif ($row['status'] === 'Cancelled'): ?>
                                <a class="btn btn-small btn-ghost-danger" href="<?= e(BASE_URL) ?>/resident/request_delete.php?id=<?= e($row['request_id']) ?>"><?= icon('trash') ?> Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
