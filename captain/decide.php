<?php
// captain/decide.php
// UC Approve or Reject Request + Enter Rejection Remarks (R13, R14). POST only.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('captain');

// Opening this address directly changes nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Use the Approve or Reject button on the For Approval list.');
    redirect('/captain/dashboard.php');
}

csrf_check();

$request_id = (int) post_string('request_id');
$action     = post_string('action');
$remarks    = trim(post_string('remarks'));
$captain_id = current_user()['id'];   // from the session, never from the form

// The request number, used in the messages
$stmt = $pdo->prepare('SELECT request_no FROM certificate_requests WHERE request_id = ?');
$stmt->execute([$request_id]);
$request_no = $stmt->fetchColumn();

if ($request_no === false) {
    flash_set('error', 'Request not found.');
    redirect('/captain/dashboard.php');
}

// R13: remarks are required to reject, at most 200 characters
if ($action === 'reject') {
    $error = '';
    if ($remarks === '') {
        $error = 'Remarks are required to reject a request.';
    } elseif (mb_strlen($remarks) > 200) {
        $error = 'Remarks must be at most 200 characters.';
    }

    if ($error !== '') {
        // Keep what was typed, so dashboard.php can show it again beside the same row
        $_SESSION['old'] = [
            'request_id' => $request_id,
            'remarks'    => $remarks,
            'errors'     => ['remarks' => $error],
        ];
        flash_set('error', "Request $request_no was not rejected. $error");
        redirect('/captain/dashboard.php');
    }
}

try {
    // Both functions refuse a request that is not For Approval
    if ($action === 'approve') {
        captain_approve($pdo, $request_id, $captain_id);
        flash_set('success', "Request $request_no was approved.");
    } elseif ($action === 'reject') {
        captain_reject($pdo, $request_id, $captain_id, $remarks);
        flash_set('success', "Request $request_no was rejected.");
    } else {
        flash_set('error', 'Unknown action. Nothing was changed.');
    }
} catch (RuntimeException $e) {
    flash_set('error', "Request $request_no: " . $e->getMessage());
}

redirect('/captain/dashboard.php');   // redirect, so a refresh does not repeat the action
