<?php
// clerk/release.php
// UC Release Certificate + Record Payment (R16).
// GET ?id=<request_id> shows the request and the form. POST saves the release.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('clerk');

$is_post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($is_post) {
    csrf_check();
}

// The id comes from the form (POST) or from the address (GET). Digits only.
$id = $is_post ? post_string('request_id') : ($_GET['id'] ?? '');
$request_id = (is_string($id) && ctype_digit($id)) ? (int) $id : 0;

$stmt = $pdo->prepare(
    'SELECT cr.request_no, cr.purpose, cr.status, u.full_name, ct.type_name, ct.fee
     FROM certificate_requests cr
     JOIN residents r ON r.resident_id = cr.resident_id
     JOIN users u ON u.user_id = r.user_id
     JOIN certificate_types ct ON ct.type_id = cr.type_id
     WHERE cr.request_id = ?'
);
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    flash_set('error', 'Request not found.');
    redirect('/clerk/approved.php');
}

// R16: only an Approved request can be opened or released
if ($request['status'] !== 'Approved') {
    $message = $request['status'] === 'Released'
        ? 'Already released.'
        : 'Only an Approved request can be released. Its status is ' . $request['status'] . '.';

    flash_set('error', $request['request_no'] . ': ' . $message);
    redirect('/clerk/approved.php');
}

// Form values. The amount starts with the certificate fee.
$or_number   = '';
$amount_paid = number_format((float) $request['fee'], 2, '.', '');
$claimed_by  = '';
$errors      = [];

if ($is_post) {
    $or_number   = trim(post_string('or_number'));
    $amount_paid = trim(post_string('amount_paid'));
    $claimed_by  = trim(post_string('claimed_by'));

    // ----- Server-side validation -----
    if ($or_number === '') {
        $errors['or_number'] = 'Official receipt number is required.';
    } elseif (mb_strlen($or_number) > 20) {
        $errors['or_number'] = 'Official receipt number must be at most 20 characters.';
    }

    if ($amount_paid === '') {
        $errors['amount_paid'] = 'Amount paid is required. Enter 0 if there is no fee.';
    } elseif (!is_numeric($amount_paid)) {
        $errors['amount_paid'] = 'Amount paid must be a number.';
    } elseif ((float) $amount_paid < 0) {
        $errors['amount_paid'] = 'Amount paid cannot be negative.';
    } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $amount_paid)) {
        $errors['amount_paid'] = 'Use digits with at most 2 decimal places, for example 50.00.';
    } elseif ((float) $amount_paid > 999999.99) {
        $errors['amount_paid'] = 'Amount paid must be at most 999999.99.';
    }

    if ($claimed_by === '') {
        $errors['claimed_by'] = 'Claimed by is required.';
    } elseif (mb_strlen($claimed_by) > 100) {
        $errors['claimed_by'] = 'Claimed by must be at most 100 characters.';
    }

    // ----- Save -----
    if (empty($errors)) {
        try {
            release_request($pdo, $request_id, current_user()['id'],
                $or_number, (float) $amount_paid, $claimed_by);

            flash_set('success', 'Request ' . $request['request_no'] . ' was released to ' . $claimed_by
                . '. OR No. ' . $or_number . ', amount ' . money($amount_paid) . '.');
        } catch (RuntimeException $e) {
            flash_set('error', $request['request_no'] . ': ' . $e->getMessage());
        }
        redirect('/clerk/approved.php');   // redirect, so a refresh does not repeat the action
    }

    flash_set('error', 'Please correct the errors in the form.');
}

$page_title = 'Release Certificate';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1>Release Certificate</h1>
        <p class="page-sub">Check the request, then record the payment and who claimed the certificate.</p>
    </div>
</div>

<div class="card">
    <div class="table-wrap" tabindex="0" role="region" aria-label="Request details">
        <table>
            <tr><th>Request No.</th><td class="mono"><?= e($request['request_no']) ?></td></tr>
            <tr><th>Resident</th><td><?= e($request['full_name']) ?></td></tr>
            <tr><th>Certificate Type</th><td><?= e($request['type_name']) ?></td></tr>
            <tr><th>Purpose</th><td><?= e($request['purpose']) ?></td></tr>
            <tr><th>Fee</th><td class="mono"><?= e(money($request['fee'])) ?></td></tr>
            <tr><th>Status</th><td><?= status_badge($request['status']) ?></td></tr>
        </table>
    </div>

    <h2>Release and Payment</h2>
    <p class="hint">All fields are required.</p>

    <form method="post" action="<?= e(BASE_URL) ?>/clerk/release.php?id=<?= e($request_id) ?>"
          data-confirm="Record the release of <?= e($request['request_no']) ?>? Check the OR number, amount and claimant first. A release cannot be changed afterwards."
          data-confirm-title="Release this certificate?" data-confirm-yes="Release certificate">
        <?= csrf_field() ?>
        <input type="hidden" name="request_id" value="<?= e($request_id) ?>">

        <div class="form-group">
            <label for="or_number">Official receipt (OR) number</label>
            <input type="text" id="or_number" name="or_number" maxlength="20"
                   value="<?= e($or_number) ?>">
            <?= field_error($errors, 'or_number') ?>
        </div>

        <div class="form-group">
            <label for="amount_paid">Amount paid (pesos)</label>
            <!-- The real "0 or more" check is on the server -->
            <input type="number" step="0.01" id="amount_paid" name="amount_paid"
                   value="<?= e($amount_paid) ?>">
            <?= field_error($errors, 'amount_paid') ?>
        </div>

        <div class="form-group">
            <label for="claimed_by">Claimed by</label>
            <input type="text" id="claimed_by" name="claimed_by" maxlength="100"
                   value="<?= e($claimed_by) ?>">
            <?= field_error($errors, 'claimed_by') ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= icon('file-export') ?> Release Certificate</button>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/approved.php">Back to Approved list</a>
        </div>
    </form>
</div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
