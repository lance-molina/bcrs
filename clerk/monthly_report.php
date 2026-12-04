<?php
// clerk/monthly_report.php
// UC Generate Monthly Report: releases and fees per certificate type (R18).
// Address: monthly_report.php?year=2026&month=9

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

// Default: the current month
$year   = get_string('year', date('Y'));
$month  = get_string('month', date('n'));
$errors = [];

// ----- Server-side validation -----
if (!ctype_digit($year) || (int) $year < 2000 || (int) $year > 2100) {
    $errors['year'] = 'Enter a year from 2000 to 2100.';
}
if (!ctype_digit($month) || (int) $month < 1 || (int) $month > 12) {
    $errors['month'] = 'Choose a month.';
}

$rows        = [];
$grand_count = 0;
$grand_total = 0;
$period      = '';

if (empty($errors)) {
    $rows        = monthly_report($pdo, (int) $year, (int) $month);
    $grand_count = array_sum(array_column($rows, 'number_released'));
    $grand_total = array_sum(array_column($rows, 'total_fees'));
    $period      = date('F Y', mktime(0, 0, 0, (int) $month, 1, (int) $year));
}

$page_title = 'Monthly Report';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Monthly Report</h1>
        <p class="page-sub">Certificates released and fees collected, by certificate type, for one month.</p>
    </div>
</div>

<form method="get" action="<?= e(BASE_URL) ?>/clerk/monthly_report.php" class="card filter-form no-print">
    <div class="form-group">
        <label for="month">Month</label>
        <select id="month" name="month">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= (int) $month === $m ? 'selected' : '' ?>>
                    <?= e(date('F', mktime(0, 0, 0, $m, 1))) ?>
                </option>
            <?php endfor; ?>
        </select>
        <?= field_error($errors, 'month') ?>
    </div>

    <div class="form-group">
        <label for="year">Year</label>
        <input type="number" id="year" name="year" value="<?= e($year) ?>">
        <?= field_error($errors, 'year') ?>
    </div>

    <button type="submit" class="btn"><?= icon('calendar-days') ?> Show Report</button>
</form>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
        <?= icon('triangle-exclamation') ?>
        <span>Please correct the month and year.</span>
    </div>
<?php else: ?>
    <p class="report-meta">
        <strong>Barangay Bucandala IV, Imus City, Cavite</strong><br>
        Certificates released in <?= e($period) ?>
    </p>

    <div class="table-wrap" tabindex="0" role="region" aria-label="Monthly report">
        <table>
            <thead>
                <tr>
                    <th>Certificate Type</th>
                    <th class="text-right">Number Released</th>
                    <th class="text-right">Total Fees Collected</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['type_name']) ?></td>
                        <td class="text-right mono"><?= e($row['number_released']) ?></td>
                        <td class="text-right mono"><?= e(money($row['total_fees'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>Grand Total</th>
                    <td class="text-right mono"><?= e($grand_count) ?></td>
                    <td class="text-right mono"><?= e(money($grand_total)) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <button type="button" class="btn no-print" onclick="window.print()"><?= icon('print') ?> Print</button>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
