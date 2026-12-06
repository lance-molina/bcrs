<?php
// captain/dashboard.php
// UC Approve or Reject Request: the For Approval requests, longest waiting first (R13).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('captain');

// Only For Approval requests. forwarded_at = date of the clerk's "forward" review.
// No user input in this query, so query() is enough.
$requests = $pdo->query(
    "SELECT cr.request_id, cr.request_no, cr.requested_at, cr.purpose, cr.proof_file,
            u.full_name, r.address, ct.type_name,
            (SELECT rv.decided_at
             FROM request_reviews rv
             WHERE rv.request_id = cr.request_id AND rv.stage = 'clerk' AND rv.decision = 'forward'
             ORDER BY rv.decided_at DESC, rv.review_id DESC
             LIMIT 1) AS forwarded_at
     FROM certificate_requests cr
     JOIN residents r ON r.resident_id = cr.resident_id
     JOIN users u ON u.user_id = r.user_id
     JOIN certificate_types ct ON ct.type_id = cr.type_id
     WHERE cr.status = 'For Approval'
     ORDER BY forwarded_at ASC, cr.request_id ASC"
)->fetchAll();

// What was typed in a rejection that failed validation (see decide.php). Used once.
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$page_title = 'For Approval';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Requests For Approval</h1>
        <p class="page-sub">The request forwarded by the clerk the longest ago is listed first.</p>
    </div>
</div>

<?php if (empty($requests)): ?>
    <p class="empty"><?= icon('inbox') ?> No requests waiting for approval.</p>
<?php else: ?>

    <div class="table-wrap" tabindex="0" role="region" aria-label="Requests for approval">
        <table class="table-wide">
            <thead>
                <tr>
                    <th>Request No.</th>
                    <th>Date Requested</th>
                    <th>Resident</th>
                    <th>Address</th>
                    <th>Certificate Type</th>
                    <th>Purpose</th>
                    <th>Forwarded by Clerk</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $position => $row): ?>
                    <?php
                    $is_old    = ($old['request_id'] ?? 0) === (int) $row['request_id'];
                    $requested = strtotime($row['requested_at']);
                    $forwarded = $row['forwarded_at'] === null ? null : strtotime($row['forwarded_at']);
                    // The first row has waited the longest since the clerk forwarded it.
                    // It is only marked when there is more than one.
                    $is_oldest = ($position === 0 && count($requests) > 1);
                    ?>
                    <tr<?= $is_oldest ? ' class="oldest-row"' : '' ?>>
                        <td class="nowrap">
                            <span class="mono"><?= e($row['request_no']) ?></span>
                            <?php if ($is_oldest): ?>
                                <span class="oldest-tag"><?= icon('clock') ?> Waiting longest</span>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap mono"><?= e(date('M j, Y', $requested)) ?><br><?= e(date('g:i A', $requested)) ?></td>
                        <td><?= e($row['full_name']) ?></td>
                        <td><?= e($row['address']) ?></td>
                        <td><?= e($row['type_name']) ?></td>
                        <td><?= e($row['purpose']) ?>
                            <?php if ($row['proof_file']): ?>
                                <br><a class="proof-link" href="<?= e(BASE_URL) ?>/proof.php?id=<?= e($row['request_id']) ?>" target="_blank" rel="noopener"><?= icon('paperclip') ?> Proof</a>
                            <?php endif; ?></td>
                        <td class="nowrap mono">
                            <?php if ($forwarded !== null): ?>
                                <?= e(date('M j, Y', $forwarded)) ?><br><?= e(date('g:i A', $forwarded)) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="row-actions">
                                <form method="post" action="<?= e(BASE_URL) ?>/captain/decide.php"
                                      data-confirm="Request <?= e($row['request_no']) ?> will be approved. The clerk can then print and release the certificate."
                                      data-confirm-title="Approve this request?" data-confirm-yes="Approve">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= e($row['request_id']) ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn btn-small"><?= icon('check') ?> Approve</button>
                                </form>

                                <!-- Reject is a button that opens the reason box. It stays open after a
                                     rejection that failed validation, so the message is seen. -->
                                <details class="reject-disclosure"<?= $is_old ? ' open' : '' ?>>
                                    <summary class="btn btn-small btn-ghost-danger"><?= icon('xmark') ?> Reject…</summary>
                                    <form method="post" action="<?= e(BASE_URL) ?>/captain/decide.php" class="reject-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="request_id" value="<?= e($row['request_id']) ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <label for="remarks_<?= e($row['request_id']) ?>">Reason (required to reject)</label>
                                        <div class="reject-row">
                                            <input type="text" name="remarks" maxlength="200"
                                                   id="remarks_<?= e($row['request_id']) ?>"
                                                   value="<?= $is_old ? e($old['remarks']) : '' ?>">
                                            <button type="submit" class="btn btn-small btn-danger"><?= icon('xmark') ?> Reject</button>
                                        </div>
                                    </form>
                                    <?= $is_old ? field_error($old['errors'], 'remarks') : '' ?>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
