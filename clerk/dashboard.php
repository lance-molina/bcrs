<?php
// clerk/dashboard.php
// Clerk home page: count cards (each opens its page) and the latest activity.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

// Requests waiting for the clerk, and requests waiting to be released: both counted in ONE
// query, with CASE choosing which rows each SUM counts. (No user input, so query() is enough.)
$counts = $pdo->query(
    "SELECT COALESCE(SUM(CASE WHEN status = 'Pending'  THEN 1 ELSE 0 END), 0) AS pending_count,
            COALESCE(SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END), 0) AS approved_count
     FROM certificate_requests"
)->fetch();
$pending_count  = (int) $counts['pending_count'];
$approved_count = (int) $counts['approved_count'];

// This month's releases and fees come from the same function as the Monthly Report,
// so the two pages always show the same numbers
$report         = monthly_report($pdo, (int) date('Y'), (int) date('n'));
$released_count = array_sum(array_column($report, 'number_released'));
$fees_total     = array_sum(array_column($report, 'total_fees'));

// The six cards, in three groups. Each card: [icon, number, label, page it opens]
$groups = [
    'Waiting for action' => ['', [
        ['hourglass-half', $pending_count,  'Pending requests',             '/clerk/pending.php'],
        ['circle-check',   $approved_count, 'Approved waiting for release', '/clerk/approved.php'],
    ]],
    'This month: ' . date('F Y') => ['stats-month', [
        ['file-circle-check', $released_count,    'Released this month',       '/clerk/release_log.php'],
        ['peso-sign',         money($fees_total), 'Fees collected this month', '/clerk/monthly_report.php'],
    ]],
    'Administration' => ['stats-admin', [
        ['users',             '', 'Users: residents and staff', '/clerk/users.php'],
        ['clock-rotate-left', '', 'Activity: who changed what', '/clerk/activity.php'],
    ]],
];

// The five newest rows of the activity log (same function as the Activity page)
$latest = search_activity($pdo, '', '', 5);

$page_title = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="page-sub">What is waiting for you today, and how this month is going.</p>
    </div>
    <a class="btn" href="<?= e(BASE_URL) ?>/clerk/pending.php"><?= icon('hourglass-half') ?> Review pending</a>
</div>

<div class="stat-groups">
    <?php foreach ($groups as $title => [$class, $cards]): ?>
        <section>
            <h2><?= e($title) ?></h2>
            <div class="stats <?= e($class) ?>">
                <?php foreach ($cards as [$icon, $number, $label, $path]): ?>
                    <a class="card" href="<?= e(BASE_URL . $path) ?>">
                        <?= icon($icon) ?>
                        <?php if ($number !== ''): ?>
                            <span class="stat-number"><?= e($number) ?></span>
                        <?php endif; ?>
                        <span class="stat-label"><?= e($label) ?></span>
                        <!-- A small arrow shows that the whole box is a link -->
                        <span class="stat-arrow" aria-hidden="true"><?= icon('arrow-right') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<section class="latest-activity" aria-labelledby="latest-title">
    <div class="latest-head">
        <h2 id="latest-title">Latest activity</h2>
        <a href="<?= e(BASE_URL) ?>/clerk/activity.php">See all activity</a>
    </div>
    <?php if (empty($latest)): ?>
        <p class="empty"><?= icon('inbox') ?> Nothing has happened yet.</p>
    <?php else: ?>
        <ul class="latest-list">
            <?php foreach ($latest as $row): ?>
                <li>
                    <span class="mono latest-time"><?= e(date('M j, g:i A', strtotime($row['logged_at']))) ?></span>
                    <span><strong><?= e($row['user_name']) ?></strong> &middot; <?= e($row['details']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
