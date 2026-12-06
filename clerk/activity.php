<?php
// clerk/activity.php
// Activity: who did what, and when. The latest actions on requests, newest first.
// It only reads what the database already records (see activity_log() in includes/functions.php).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

$limit = 200;
$rows  = activity_log($pdo, $limit);

$role_names = ['resident' => 'Resident', 'clerk' => 'Clerk', 'captain' => 'Punong Barangay'];

$page_title = 'Activity';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Activity</h1>
        <p class="page-sub">Who submitted, forwarded, approved, rejected or released a request, and when. Newest first.</p>
    </div>
    <a class="btn btn-secondary no-print" href="<?= e(BASE_URL) ?>/clerk/release_log.php"><?= icon('arrow-left') ?> Release Log</a>
</div>

<?php if (empty($rows)): ?>
    <p class="empty"><?= icon('inbox') ?> No activity yet.</p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Activity">
        <table class="table-wide">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Who</th>
                    <th>Action</th>
                    <th>Request No.</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $time = strtotime($row['happened_at']); ?>
                    <tr>
                        <td class="nowrap mono"><?= e(date('M j, Y', $time)) ?><br><?= e(date('g:i A', $time)) ?></td>
                        <td>
                            <?= e($row['who']) ?><br>
                            <span class="hint"><?= e($role_names[$row['role']] ?? $row['role']) ?></span>
                        </td>
                        <td><?= e($row['action']) ?></td>
                        <td class="nowrap mono"><?= e($row['request_no']) ?></td>
                        <td><?= e($row['details']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="report-totals">
        Showing the latest <?= e(min(count($rows), $limit)) ?> actions. A cancelled request is not listed:
        the system keeps the new status but not who cancelled it or when.
    </p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
