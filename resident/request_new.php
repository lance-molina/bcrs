<?php
// resident/request_new.php
// UC Submit Certificate Request: choose a type, see its fee, enter the purpose (R5 to R8).

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/purposes.php';
require_role('resident');

// The resident record of the logged-in user
$stmt = $pdo->prepare('SELECT resident_id FROM residents WHERE user_id = ?');
$stmt->execute([current_user()['id']]);
$resident_id = (int) $stmt->fetchColumn();

// The certificate types, indexed by type_id
$types = [];
foreach ($pdo->query('SELECT type_id, type_name, fee FROM certificate_types ORDER BY type_id') as $row) {
    $types[$row['type_id']] = $row;
}

// Values shown in the form (filled again if there is an error)
$type_id = '';
$purpose = '';          // the final text that is saved
$purpose_choice = '';   // what is selected in the drop-down
$purpose_other  = '';   // what was typed after choosing "Others"
$confirmed = false;     // the "I confirm" checkbox
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $type_id = post_string('type_id');
    $purpose_choice = post_text('purpose_choice');
    // Line breaks, tabs and repeated spaces each become one space, so the same purpose
    // cannot slip past R8 just by being typed differently
    $purpose_other = trim(preg_replace('/\s+/', ' ', post_text('purpose_other')));

    // A checkbox is only sent when it is ticked
    $confirmed = post_string('confirm_details') === 'yes';

    // ----- Server-side validation (R5, R6) -----
    if (!isset($types[$type_id])) {
        $errors['type_id'] = 'Choose a certificate type.';
    }

    // The choice must be one of the purposes offered for the chosen type
    $allowed = isset($types[$type_id]) ? purposes_for($purpose_presets, $types[$type_id]['type_name']) : [PURPOSE_OTHER];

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

    if (!$confirmed) {
        $errors['confirm'] = 'Tick the box to confirm that your details are true.';
    }

    // ----- Save (R7, R8, R19) -----
    $proof = null;
    if (empty($errors)) {
        try {
            // The file is checked and stored last, so a form with other errors stores nothing
            $proof = save_proof($_FILES['proof'] ?? []);
        } catch (RuntimeException $e) {
            $errors['proof'] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        try {
            $request_no = create_request($pdo, $resident_id, (int) $type_id, $purpose, $proof);

            flash_set('success', 'Request ' . $request_no . ' for ' . $types[$type_id]['type_name']
                . ' was submitted. Fee: ' . money($types[$type_id]['fee']) . '. Status: Pending.');
            redirect('/resident/dashboard.php');
        } catch (RuntimeException $e) {
            flash_set('error', $e->getMessage());
        }
    } else {
        flash_set('error', 'Please correct the errors in the form.');
    }
}

$page_title = 'New Request';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-narrow">
<div class="page-head">
    <div>
        <h1>New Certificate Request</h1>
        <p class="page-sub">Choose the certificate, then what you need it for.</p>
    </div>
</div>

<div class="card">
    <form method="post" action="<?= e(BASE_URL) ?>/resident/request_new.php" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="type_id">Certificate type</label>
            <select id="type_id" name="type_id">
                <option value="">-- Select --</option>
                <?php foreach ($types as $type): ?>
                    <option value="<?= e($type['type_id']) ?>"
                            data-fee="<?= e(money($type['fee'])) ?>"
                            <?= $type_id === (string) $type['type_id'] ? 'selected' : '' ?>>
                        <?= e($type['type_name']) ?> (<?= e(money($type['fee'])) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <!-- Written by PHP after a submit, and updated by JavaScript when the choice changes -->
            <p id="fee_text" class="fee-note">
                <?php if (isset($types[$type_id])): ?>
                    Fee: <?= e(money($types[$type_id]['fee'])) ?>
                <?php else: ?>
                    Choose a certificate type to see its fee.
                <?php endif; ?>
            </p>
            <?= field_error($errors, 'type_id') ?>
        </div>

        <div class="form-group">
            <label for="purpose_choice">Purpose</label>
            <span class="hint" id="purpose_help">What will you use the certificate for? For another copy
                with a different purpose, send a separate request.</span>
            <!-- The options are written by PHP after a submit, and rebuilt by JavaScript when the type changes -->
            <select id="purpose_choice" name="purpose_choice" aria-describedby="purpose_help">
                <option value="">-- Select --</option>
                <?php if (isset($types[$type_id])): ?>
                    <?php foreach (purposes_for($purpose_presets, $types[$type_id]['type_name']) as $choice): ?>
                        <option value="<?= e($choice) ?>" <?= $purpose_choice === $choice ? 'selected' : '' ?>><?= e($choice) ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <?= field_error($errors, 'purpose') ?>
        </div>

        <!-- Only shown when "Others" is chosen -->
        <div class="form-group" id="other_group" <?= $purpose_choice === PURPOSE_OTHER ? '' : 'hidden' ?>>
            <label for="purpose_other">Describe your purpose</label>
            <textarea id="purpose_other" name="purpose_other" maxlength="200"><?= e($purpose_other) ?></textarea>
            <span class="hint"><span id="char_count"><?= mb_strlen($purpose_other) ?></span> / 200 characters</span>
        </div>

        <div class="form-group">
            <label for="proof">Proof (optional)</label>
            <span class="hint" id="proof_help">A photo or scan that supports your request, such as an ID or a bill.
                JPG, PNG or PDF, up to 2 MB. Choose the file again if the form shows an error.</span>
            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                   aria-describedby="proof_help">
            <?= field_error($errors, 'proof') ?>
        </div>

        <div class="form-group">
            <div class="check-row">
                <input type="checkbox" id="confirm_details" name="confirm_details" value="yes"
                       <?= $confirmed ? 'checked' : '' ?>>
                <label for="confirm_details">I confirm that the details I gave are true. I understand
                    that a false request may be rejected.</label>
            </div>
            <?= field_error($errors, 'confirm') ?>
        </div>

        <div class="actions">
            <button type="submit" class="btn"><?= icon('paper-plane') ?> Submit Request</button>
            <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/resident/dashboard.php">Back to My Requests</a>
        </div>
    </form>
</div>
</div>

<script>
// Show the fee of the chosen type, offer the purposes of that type, and show the
// "Describe your purpose" box only for "Others"
const typeSelect = document.getElementById('type_id');
const purposeSelect = document.getElementById('purpose_choice');
const otherGroup = document.getElementById('other_group');
const otherBox = document.getElementById('purpose_other');
const presets = <?= json_encode($purpose_presets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const typeNames = <?= json_encode(array_column($types, 'type_name', 'type_id'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

function showFee() {
    const fee = typeSelect.options[typeSelect.selectedIndex].dataset.fee;
    document.getElementById('fee_text').textContent =
        fee ? 'Fee: ' + fee : 'Choose a certificate type to see its fee.';
}

function fillPurposes() {
    const keep = purposeSelect.value;
    const list = typeSelect.value ? (presets[typeNames[typeSelect.value]] || []).concat(['Others']) : [];
    purposeSelect.innerHTML = '';
    purposeSelect.add(new Option('-- Select --', ''));
    list.forEach(function (name) { purposeSelect.add(new Option(name, name)); });
    purposeSelect.value = list.indexOf(keep) >= 0 ? keep : '';
    showOther();
}

function showOther() {
    otherGroup.hidden = purposeSelect.value !== 'Others';
}

function countCharacters() {
    document.getElementById('char_count').textContent = otherBox.value.length;
}

typeSelect.addEventListener('change', function () { showFee(); fillPurposes(); });
purposeSelect.addEventListener('change', function () {
    showOther();
    if (!otherGroup.hidden) { otherBox.focus(); }
});
otherBox.addEventListener('input', countCharacters);
showFee();
countCharacters();
</script>

<script src="<?= e(BASE_URL) ?>/assets/js/proof-field.js"></script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
