<?php
// clerk/approved.php
// The Approved requests, oldest approval first, with links to print and release (R15).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

// approved_at = date of the captain's "approve" review.
// No user input in this query, so query() is enough.
$requests = $pdo->query(
    "SELECT cr.request_id, cr.request_no, cr.purpose, u.full_name, ct.type_name,
            (SELECT rv.decided_at
             FROM request_reviews rv
             WHERE rv.request_id = cr.request_id AND rv.stage = 'captain' AND rv.decision = 'approve'
             ORDER BY rv.decided_at DESC, rv.review_id DESC
             LIMIT 1) AS approved_at
     FROM certificate_requests cr
     JOIN residents r ON r.resident_id = cr.resident_id
     JOIN users u ON u.user_id = r.user_id
     JOIN certificate_types ct ON ct.type_id = cr.type_id
     WHERE cr.status = 'Approved'
     ORDER BY approved_at ASC, cr.request_id ASC"
)->fetchAll();

$page_title = 'Approved Requests';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Approved Requests</h1>
        <p class="page-sub">Oldest approvals are listed first. Print the certificate before releasing it.</p>
    </div>
</div>

<?php if (empty($requests)): ?>
    <p class="empty"><?= icon('inbox') ?> No approved requests waiting for release.</p>
<?php else: ?>

    <div class="table-wrap" tabindex="0" role="region" aria-label="Approved requests">
        <table class="table-wide">
            <thead>
                <tr>
                    <th>Request No.</th>
                    <th>Resident</th>
                    <th>Certificate Type</th>
                    <th>Purpose</th>
                    <th>Approval Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $row): ?>
                    <?php $approved = $row['approved_at'] === null ? null : strtotime($row['approved_at']); ?>
                    <tr>
                        <td class="nowrap mono"><?= e($row['request_no']) ?></td>
                        <td><?= e($row['full_name']) ?></td>
                        <td><?= e($row['type_name']) ?></td>
                        <td><?= e($row['purpose']) ?></td>
                        <td class="nowrap mono">
                            <?php if ($approved !== null): ?>
                                <?= e(date('M j, Y', $approved)) ?><br><?= e(date('g:i A', $approved)) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-small btn-secondary"
                                   href="<?= e(BASE_URL) ?>/clerk/certificate.php?id=<?= e($row['request_id']) ?>"><?= icon('print') ?> Print certificate</a>
                                <a class="btn btn-small"
                                   href="<?= e(BASE_URL) ?>/clerk/release.php?id=<?= e($row['request_id']) ?>"><?= icon('file-export') ?> Release</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
