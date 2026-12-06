<?php
// clerk/users.php
// Users: residents and staff in two lists, with a search (R24).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

$search    = mb_substr(get_text('q'), 0, 100);
$residents = list_users($pdo, 'resident', $search);
$staff     = list_users($pdo, 'staff', $search);
$role_names = ['clerk' => 'Clerk', 'captain' => 'Punong Barangay'];

$page_title = 'Users';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Users</h1>
        <p class="page-sub">Residents who registered, and the barangay staff. Open a resident to see their requests, suspend or delete the account.</p>
    </div>
</div>

<form method="get" action="<?= e(BASE_URL) ?>/clerk/users.php" class="card filter-form search-form no-print">
    <div class="form-group">
        <label for="q">Search users</label>
        <input type="search" id="q" name="q" maxlength="100" value="<?= e($search) ?>" placeholder="Name or email">
    </div>
    <button type="submit" class="btn"><?= icon('magnifying-glass') ?> Search</button>
    <?php if ($search !== ''): ?>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/users.php">Clear</a>
    <?php endif; ?>
</form>
<?php if ($search !== ''): ?>
    <p class="search-meta"><?= count($residents) + count($staff) ?> user<?= count($residents) + count($staff) === 1 ? '' : 's' ?> match &ldquo;<?= e($search) ?>&rdquo;.</p>
<?php endif; ?>

<h2>Residents</h2>
<?php if (empty($residents)): ?>
    <p class="empty"><?= icon('inbox') ?> <?= $search !== '' ? 'No residents match your search.' : 'No residents yet.' ?></p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Residents">
        <table class="table-wide">
            <thead><tr><th>Name</th><th>Email</th><th>Registered</th><th class="text-right">Requests</th><th>Account</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($residents as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td class="nowrap mono"><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
                    <td class="text-right mono"><?= e($u['request_count']) ?></td>
                    <td><?= $u['is_suspended'] ? '<span class="badge badge-rejected">Suspended</span>' : '<span class="badge badge-released">Active</span>' ?></td>
                    <td><a class="btn btn-small btn-secondary" href="<?= e(BASE_URL) ?>/clerk/user_view.php?id=<?= e($u['user_id']) ?>"><?= icon('eye') ?> View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2>Barangay staff</h2>
<?php if (empty($staff)): ?>
    <p class="empty"><?= icon('inbox') ?> <?= $search !== '' ? 'No staff match your search.' : 'No staff.' ?></p>
<?php else: ?>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Barangay staff">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th></tr></thead>
            <tbody>
            <?php foreach ($staff as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($role_names[$u['role']] ?? $u['role']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
