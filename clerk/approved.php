<?php
// clerk/approved.php
// The Approved requests, oldest approval first, with links to print and release (R15).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

// The search text (GET). Empty shows every Approved request.
// approved_at (date of the captain's "approve" review) comes from search_requests().
$search = mb_substr(get_text('q'), 0, 100);

$requests = search_requests($pdo, 'Approved', $search);

$page_title = 'Approved Requests';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Approved Requests</h1>
        <p class="page-sub">Oldest approvals are listed first. Print the certificate before releasing it.</p>
    </div>
</div>

<?php if ($search !== '' || !empty($requests)): ?>
    <!-- A search only reads data, so it uses GET and needs no CSRF token -->
    <form method="get" action="<?= e(BASE_URL) ?>/clerk/approved.php" class="card filter-form search-form no-print">
        <div class="form-group">
            <label for="q">Search approved requests</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>"
                   placeholder="Request number, resident name or purpose">
        </div>
        <button type="submit" class="btn"><?= icon('magnifying-glass') ?> Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/approved.php">Clear</a>
        <?php endif; ?>
    </form>
    <?php if ($search !== ''): ?>
        <p class="search-meta"><?= count($requests) ?> approved
            request<?= count($requests) === 1 ? '' : 's' ?> match &ldquo;<?= e($search) ?>&rdquo;.</p>
    <?php endif; ?>
<?php endif; ?>

<?php if (empty($requests)): ?>
    <p class="empty"><?= icon('inbox') ?>
        <?= $search !== '' ? 'No approved requests match your search.' : 'No approved requests waiting for release.' ?></p>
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
                        <td class="nowrap"><a class="mono" href="<?= e(BASE_URL) ?>/clerk/request_view.php?id=<?= e($row['request_id']) ?>"><?= e($row['request_no']) ?></a></td>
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
