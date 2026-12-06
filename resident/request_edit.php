<?php
// resident/request_edit.php?id=<request_id>
// UC Edit Pending Request: change the purpose and the proof file (R20).
// The certificate type cannot be changed: cancel the request and send a new one instead.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/purposes.php';
require_role('resident');

$request_id = (int) get_string('id');
$request    = get_request($pdo, $request_id);

// Ownership check. The same message whether it does not exist or belongs to someone else.
if (!$request || (int) $request['owner_id'] !== current_user()['id']) {
    flash_set('error', 'Request not found.');
    redirect('/resident/dashboard.php');
}
if ($request['status'] !== 'Pending') {
    flash_set('error', 'Only a Pending request can be edited. ' . $request['request_no'] . ' is now ' . $request['status'] . '.');
    redirect('/resident/dashboard.php');
}

$allowed = purposes_for($purpose_presets, $request['type_name']);

// Starting values: a purpose from the list is selected, any other text means "Others"
$purpose_choice = in_array($request['purpose'], $allowed, true) ? $request['purpose'] : PURPOSE_OTHER;
$purpose_other  = $purpose_choice === PURPOSE_OTHER ? $request['purpose'] : '';
$remove_proof   = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $purpose_choice = post_text('purpose_choice');
    $purpose_other  = trim(preg_replace('/\s+/', ' ', post_text('purpose_other')));
    $remove_proof   = post_string('remove_proof') === 'yes';
    $purpose = '';

    if ($purpose_choice === '') {
        $errors['purpose'] = 'Choose a purpose.';
    } elseif (!in_array($purpose_choice, $allowed, true)) {
        $errors['purpose'] = 'Choose a purpose from the list.';
    } elseif ($purpose_choice === PURPOSE_OTHER) {
        $purpose = $purpose_other;
        if ($purpose === '') {
            $errors['purpose'] = 'Describe the purpose.';
        } elseif (mb_strlen($purpose) > 200) {
            $errors['purpose'] = 'Purpose must be at most 200 characters.';
        }
    } else {
        $purpose = $purpose_choice;
    }

    $proof = null;
    if (empty($errors)) {
        try {
            $proof = save_proof($_FILES['proof'] ?? []);
        } catch (RuntimeException $e) {
            $errors['proof'] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        try {
            $unused = update_request($pdo, $request_id, current_user()['id'], $purpose, $proof, $remove_proof);
            delete_proof_file($unused);   // after the commit: the old file is no longer used
            flash_set('success', 'Request ' . $request['request_no'] . ' was updated.');
            redirect('/resident/dashboard.php');
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }
    } else {
        flash_set('error', 'Please correct the errors in the form.');
    }
}

$page_title = 'Edit Request';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1>Edit Request</h1>
        <p class="page-sub"><span class="mono"><?= e($request['request_no']) ?></span> &middot;
            <?= e($request['type_name']) ?> (<?= e(money($request['fee'])) ?>)</p>
    </div>
</div>

<div class="card">
    <form method="post" action="<?= e(BASE_URL) ?>/resident/request_edit.php?id=<?= e($request_id) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="purpose_choice">Purpose</label>
            <span class="hint" id="purpose_help">The certificate type cannot be changed. To get another type, cancel this request and send a new one.</span>
            <select id="purpose_choice" name="purpose_choice" aria-describedby="purpose_help">
                <option value="">-- Select --</option>
                <?php foreach ($allowed as $choice): ?>
                    <option value="<?= e($choice) ?>" <?= $purpose_choice === $choice ? 'selected' : '' ?>><?= e($choice) ?></option>
                <?php endforeach; ?>
            </select>
            <?= field_error($errors, 'purpose') ?>
        </div>

        <div class="form-group" id="other_group" <?= $purpose_choice === PURPOSE_OTHER ? '' : 'hidden' ?>>
            <label for="purpose_other">Describe your purpose</label>
            <textarea id="purpose_other" name="purpose_other" maxlength="200"><?= e($purpose_other) ?></textarea>
        </div>

        <div class="form-group">
            <label for="proof"><?= $request['proof_file'] ? 'Replace the proof file (optional)' : 'Proof (optional)' ?></label>
            <?php if ($request['proof_file']): ?>
                <span class="hint">Now saved:
                    <a href="<?= e(BASE_URL) ?>/proof.php?id=<?= e($request_id) ?>" target="_blank" rel="noopener"><?= icon('paperclip') ?> <?= e($request['proof_original']) ?></a></span>
            <?php endif; ?>
            <span class="hint" id="proof_help">JPG, PNG or PDF, up to 2 MB.</span>
            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                   aria-describedby="proof_help">
            <?= field_error($errors, 'proof') ?>
        </div>

        <?php if ($request['proof_file']): ?>
            <div class="form-group">
                <div class="check-row">
                    <input type="checkbox" id="remove_proof" name="remove_proof" value="yes" <?= $remove_proof ? 'checked' : '' ?>>
                    <label for="remove_proof">Remove the saved proof file (ignored if you choose a new file)</label>
                </div>
            </div>
        <?php endif; ?>

        <div class="actions">
            <button type="submit" class="btn"><?= icon('floppy-disk') ?> Save changes</button>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/resident/dashboard.php">Back to My Requests</a>
        </div>
    </form>
</div>
</div>

<script>
// Show the "Describe your purpose" box only for "Others"
const purposeSelect = document.getElementById('purpose_choice');
const otherGroup = document.getElementById('other_group');
purposeSelect.addEventListener('change', function () { otherGroup.hidden = purposeSelect.value !== 'Others'; });
</script>
<script src="<?= e(BASE_URL) ?>/assets/js/proof-field.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
