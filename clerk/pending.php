<?php
// clerk/pending.php
// UC Review and Forward Request: the Pending requests, oldest first (R11, R12).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('clerk');

// The search text (GET). Empty shows every Pending request.
$search = mb_substr(get_text('q'), 0, 100);

$requests = search_requests($pdo, 'Pending', $search);

// What was typed in a rejection that failed validation (see review.php). Used once.
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$page_title = 'Pending Requests';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Pending Requests</h1>
        <p class="page-sub">Oldest requests are listed first.</p>
    </div>
</div>

<?php if ($search !== '' || !empty($requests)): ?>
    <!-- A search only reads data, so it uses GET and needs no CSRF token -->
    <form method="get" action="<?= e(BASE_URL) ?>/clerk/pending.php" class="card filter-form search-form no-print">
        <div class="form-group">
            <label for="q">Search pending requests</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>"
                   placeholder="Request number, resident name or purpose">
        </div>
        <button type="submit" class="btn"><?= icon('magnifying-glass') ?> Search</button>
        <?php if ($search !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/pending.php">Clear</a>
        <?php endif; ?>
    </form>
    <?php if ($search !== ''): ?>
        <p class="search-meta"><?= count($requests) ?> pending
            request<?= count($requests) === 1 ? '' : 's' ?> match &ldquo;<?= e($search) ?>&rdquo;.</p>
    <?php endif; ?>
<?php endif; ?>

<?php if (empty($requests)): ?>
    <p class="empty"><?= icon('inbox') ?>
        <?= $search !== '' ? 'No pending requests match your search.' : 'No pending requests.' ?></p>
<?php else: ?>

    <div class="table-wrap" tabindex="0" role="region" aria-label="Pending requests">
        <table class="table-wide">
            <thead>
                <tr>
                    <th>Request No.</th>
                    <th>Date</th>
                    <th>Resident</th>
                    <th>Address</th>
                    <th>Contact No.</th>
                    <th>Certificate Type</th>
                    <th>Purpose</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $position => $row): ?>
                    <?php
                    $is_old    = ($old['request_id'] ?? 0) === (int) $row['request_id'];
                    $time      = strtotime($row['requested_at']);
                    // The first row is the oldest request. It is only marked when there is more than one.
                    $is_oldest = ($position === 0 && count($requests) > 1 && $search === '');
                    ?>
                    <tr<?= $is_oldest ? ' class="oldest-row"' : '' ?>>
                        <td class="nowrap">
                            <a class="mono" href="<?= e(BASE_URL) ?>/clerk/request_view.php?id=<?= e($row['request_id']) ?>"><?= e($row['request_no']) ?></a>
                            <?php if ($is_oldest): ?>
                                <span class="oldest-tag"><?= icon('clock') ?> Oldest</span>
                            <?php endif; ?>
                        </td>
                        <td class="nowrap mono"><?= e(date('M j, Y', $time)) ?><br><?= e(date('g:i A', $time)) ?></td>
                        <td><?= e($row['full_name']) ?></td>
                        <td><?= e($row['address']) ?></td>
                        <td><?= e($row['contact_no']) ?></td>
                        <td><?= e($row['type_name']) ?></td>
                        <td><?= e($row['purpose']) ?></td>
                        <td>
                            <div class="row-actions">
                                <form method="post" action="<?= e(BASE_URL) ?>/clerk/review.php"
                                      data-confirm="Request <?= e($row['request_no']) ?> will go to the Punong Barangay for approval."
                                      data-confirm-title="Forward to the captain?" data-confirm-yes="Forward">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="request_id" value="<?= e($row['request_id']) ?>">
                                    <input type="hidden" name="action" value="forward">
                                    <button type="submit" class="btn btn-small"><?= icon('share') ?> Forward</button>
                                </form>

                                <!-- Reject is a button that opens the reason box. It stays open after a
                                     rejection that failed validation, so the message is seen. -->
                                <details class="reject-disclosure"<?= $is_old ? ' open' : '' ?>>
                                    <summary class="btn btn-small btn-ghost-danger"><?= icon('xmark') ?> Reject…</summary>
                                    <form method="post" action="<?= e(BASE_URL) ?>/clerk/review.php" class="reject-form">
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
