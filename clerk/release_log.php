<?php
// clerk/release_log.php
// UC View Release Log, with filters: date range and certificate type (R17).
// Address: release_log.php?from=YYYY-MM-DD&to=YYYY-MM-DD&type_id=<id>

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

// The certificate types, indexed by type_id (for the dropdown)
$types = [];
foreach ($pdo->query('SELECT type_id, type_name FROM certificate_types ORDER BY type_id') as $row) {
    $types[$row['type_id']] = $row['type_name'];
}

// Filters. First visit: first day of this month up to today.
// A date box left empty means "no limit". Empty type means "All".
$from    = get_string('from', date('Y-m-01'));
$to      = get_string('to', date('Y-m-d'));
$type_id = get_string('type_id');
$errors  = [];

// ----- Server-side validation -----
foreach (['from' => $from, 'to' => $to] as $name => $date) {
    if ($date !== ''
        && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)
            || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]))) {
        $errors[$name] = 'Enter a valid date.';
    }
}
if (empty($errors) && $from !== '' && $to !== '' && $from > $to) {
    $errors['to'] = 'The To date cannot be earlier than the From date.';
}
if ($type_id !== '' && !isset($types[$type_id])) {
    $errors['type_id'] = 'Choose a certificate type from the list.';
}

$rows  = [];
$total = 0;

if (empty($errors)) {
    $rows = release_log(
        $pdo,
        $from === '' ? null : $from,
        $to === '' ? null : $to,
        $type_id === '' ? null : (int) $type_id
    );
    $total = array_sum(array_column($rows, 'amount_paid'));
}

$page_title = 'Release Log';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Release Log</h1>
        <p class="page-sub">Every certificate that was released. Filter by date or certificate type, then print the list.</p>
    </div>
    <a class="btn btn-secondary no-print" href="<?= e(BASE_URL) ?>/clerk/activity.php"><?= icon('clock-rotate-left') ?> Activity</a>
</div>

<!-- A search only reads data, so it uses GET and needs no CSRF token -->
<form method="get" action="<?= e(BASE_URL) ?>/clerk/release_log.php" class="card filter-form no-print">
    <div class="form-group">
        <label for="from">From date</label>
        <input type="date" id="from" name="from" value="<?= e($from) ?>">
        <?= field_error($errors, 'from') ?>
    </div>

    <div class="form-group">
        <label for="to">To date</label>
        <input type="date" id="to" name="to" value="<?= e($to) ?>">
        <?= field_error($errors, 'to') ?>
    </div>

    <div class="form-group">
        <label for="type_id">Certificate type</label>
        <select id="type_id" name="type_id">
            <option value="">All</option>
            <?php foreach ($types as $id => $name): ?>
                <option value="<?= e($id) ?>" <?= $type_id === (string) $id ? 'selected' : '' ?>>
                    <?= e($name) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'type_id') ?>
    </div>

    <button type="submit" class="btn"><?= icon('filter') ?> Filter</button>
    <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/release_log.php">Reset</a>
</form>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <?= icon('triangle-exclamation') ?>
        <span>Please correct the filters.</span>
    </div>
<?php else: ?>
    <!-- Printed too, so a paper copy says which releases it shows -->
    <p class="report-meta">
        <strong>Barangay Bucandala IV, Imus City, Cavite</strong><br>
        Releases from <?= e($from === '' ? 'the first record' : date('M j, Y', strtotime($from))) ?>
        to <?= e($to === '' ? 'the latest record' : date('M j, Y', strtotime($to))) ?>,
        <?= e($type_id === '' ? 'all certificate types' : $types[$type_id]) ?>
    </p>

    <?php if (empty($rows)): ?>
        <p class="empty"><?= icon('inbox') ?> No releases found. Try a wider date range.</p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Release log">
            <table class="table-wide">
                <thead>
                    <tr>
                        <th>Released</th>
                        <th>Request No.</th>
                        <th>Resident</th>
                        <th>Certificate Type</th>
                        <th>OR Number</th>
                        <th class="text-right">Amount Paid</th>
                        <th>Claimed By</th>
                        <th>Released By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $time = strtotime($row['released_at']); ?>
                        <tr>
                            <td class="nowrap mono"><?= e(date('M j, Y', $time)) ?><br><?= e(date('g:i A', $time)) ?></td>
                            <td class="nowrap mono"><?= e($row['request_no']) ?></td>
                            <td><?= e($row['resident_name']) ?></td>
                            <td><?= e($row['type_name']) ?></td>
                            <td class="mono"><?= e($row['or_number']) ?></td>
                            <td class="text-right nowrap mono"><?= e(money($row['amount_paid'])) ?></td>
                            <td><?= e($row['claimed_by']) ?></td>
                            <td><?= e($row['released_by_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <p class="report-totals">
        <strong>Number of rows:</strong> <?= count($rows) ?><br>
        <strong>Total amount:</strong> <span class="mono"><?= e(money($total)) ?></span>
    </p>

    <button type="button" class="btn no-print" onclick="window.print()"><?= icon('print') ?> Print</button>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
