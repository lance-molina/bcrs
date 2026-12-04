<?php
// clerk/certificate.php
// UC Print Certificate: print-friendly page of ONE Approved request (R15).
// Address: certificate.php?id=<request_id>

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('clerk');

// The id must be digits only. Anything else becomes 0, which matches no request.
$id = $_GET['id'] ?? '';
$request_id = (is_string($id) && ctype_digit($id)) ? (int) $id : 0;

$stmt = $pdo->prepare(
    'SELECT cr.request_no, cr.purpose, cr.status, u.full_name, r.address, ct.type_name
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

// R15: only an Approved request can be printed, even if the address is typed by hand
if ($request['status'] !== 'Approved') {
    flash_set('error', 'The certificate of ' . $request['request_no'] . ' cannot be printed. Its status is '
        . $request['status'] . '. Only an Approved request can be printed.');
    redirect('/clerk/approved.php');
}

// The Punong Barangay is the captain account (the first one, if there are several)
$captain_name = $pdo->query(
    "SELECT full_name FROM users WHERE role = 'captain' ORDER BY user_id LIMIT 1"
)->fetchColumn();

$date_issued = date('j F Y');   // today, for example 27 November 2026

// Remove a final period, so the sentence below does not end with two
$purpose = rtrim($request['purpose'], '. ');

$page_title = 'Certificate ' . $request['request_no'];
require __DIR__ . '/../includes/header.php';
?>

<!-- Only on this page: A4 portrait, and no paper margin, so the browser does not print
     its own date and web address -->
<style>
    @page { size: A4 portrait; margin: 0; }
</style>

<div class="actions cert-actions no-print">
    <button type="button" class="btn" onclick="window.print()"><?= icon('print') ?> Print</button>
    <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/clerk/approved.php">Back to Approved list</a>
</div>

<div class="certificate">
    <div class="cert-header">
        <img class="cert-seal" src="<?= e(BASE_URL) ?>/assets/images/Bucandala_IV_Logo.png"
             alt="Seal of Barangay Bucandala IV">
        <div class="cert-office">
            Republic of the Philippines<br>
            Province of Cavite<br>
            City of Imus<br>
            <strong>Barangay Bucandala IV</strong><br>
            Office of the Punong Barangay
        </div>
        <img class="cert-seal" src="<?= e(BASE_URL) ?>/assets/images/Flag_of_Imus_Cavite_Logo.png"
             alt="Seal of the City of Imus">
    </div>

    <h1 class="cert-title"><?= e($request['type_name']) ?></h1>
    <!-- The certificate number is the request number -->
    <p class="cert-number">Certificate No. <?= e($request['request_no']) ?></p>

    <!-- This is a school project: a printout must never pass as a real certificate -->
    <p class="cert-sample">SAMPLE: school demonstration only. Not an official document.</p>

    <p><strong>TO WHOM IT MAY CONCERN:</strong></p>

    <p class="cert-text">
        This is to certify that <strong><?= e($request['full_name']) ?></strong>,
        with address at <strong><?= e($request['address']) ?></strong>,
        has requested this certificate for the following purpose:
        <strong><?= e($purpose) ?></strong>.
    </p>

    <p class="cert-text">
        Issued on <strong><?= e($date_issued) ?></strong>
        at Barangay Bucandala IV, Imus City, Cavite.
    </p>

    <div class="cert-signature">
        <div class="cert-signature-name"><?= e($captain_name) ?></div>
        Punong Barangay
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
