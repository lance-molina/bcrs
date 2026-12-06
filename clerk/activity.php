<?php
// clerk/activity.php
// Activity: every insert, update and delete the system recorded, newest first (R26, R28).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

$limit  = 200;
$search = mb_substr(get_text('q'), 0, 100);
$action = get_string('action');
if (!in_array($action, ['insert', 'update', 'delete'], true)) {
    $action = '';
}
$rows = search_activity($pdo, $search, $action, $limit);

$role_names   = ['resident' => 'Resident', 'clerk' => 'Clerk', 'captain' => 'Punong Barangay', 'system' => 'System'];
$action_names = ['insert' => 'Added', 'update' => 'Changed', 'delete' => 'Deleted'];

$page_title = 'Activity';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Activity</h1>
        <p class="page-sub">Everything that was added, changed or deleted in the system, and by whom. Newest first.</p>
    </div>
    <a class="btn btn-secondary no-print" href="<?= e(BASE_URL) ?>/clerk/release_log.php"><?= icon('arrow-left') ?> Release Log</a>
</div>

<form method="get" action="<?= e(BASE_URL) ?>/clerk/activity.php" class="card filter-form search-form no-print">
    <div class="form-group">
        <label for="q">Search activity</label>
        <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Name, request number or details">
    </div>
    <div class="form-group">
        <label for="action">Kind</label>
        <select id="action" name="action">
            <option value="">All</option>
            <?php foreach ($action_names as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $action === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn"><?= icon('magnifying-glass') ?> Search</button>
    <?php if ($search !== '' || $action !== ''): ?>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/activity.php">Clear</a>
    <?php endif; ?>
</form>

<?php if (empty($rows)): ?>
    <p class="empty"><?= icon('inbox') ?> <?= ($search !== '' || $action !== '') ? 'No activity matches your search.' : 'No activity yet.' ?></p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Activity">
        <table class="table-wide">
            <thead>
                <tr><th>When</th><th>Who</th><th>Kind</th><th>Record</th><th>Details</th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $time = strtotime($row['logged_at']); ?>
                    <tr>
                        <td class="nowrap mono"><?= e(date('M j, Y', $time)) ?><br><?= e(date('g:i A', $time)) ?></td>
                        <td><?= e($row['user_name']) ?><br><span class="hint"><?= e($role_names[$row['user_role']] ?? $row['user_role']) ?></span></td>
                        <td><?= e($action_names[$row['action']] ?? $row['action']) ?></td>
                        <td class="nowrap mono"><?= e($row['target']) ?> #<?= e($row['target_id']) ?></td>
                        <td><?= e($row['details']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="report-totals">Showing the latest <?= e(count($rows)) ?> of at most <?= e($limit) ?> entries.
        Logging in and out are not recorded.</p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
