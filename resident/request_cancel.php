<?php
// resident/request_cancel.php
// UC Cancel Pending Request (R10). POST only.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('resident');

// Opening this address directly changes nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Use the Cancel button to cancel a request.');
    redirect('/resident/dashboard.php');
}

csrf_check();

$request_id = (int) post_string('request_id');

// Ownership check: a resident may only cancel their own request.
// The message does not say whether the id belongs to someone else.
if (!owns_request($pdo, $request_id, current_user()['id'])) {
    flash_set('error', 'Request not found.');
    redirect('/resident/dashboard.php');
}

try {
    // Refused by change_status() if the request is no longer Pending
    change_status($pdo, $request_id, 'Pending', 'Cancelled', null, current_user()['id']);
    flash_set('success', 'Your request was cancelled.');
} catch (RuntimeException $e) {
    flash_set('error', $e->getMessage());
}

redirect('/resident/dashboard.php');
