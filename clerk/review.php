<?php
// clerk/review.php
// UC Review and Forward Request + Enter Rejection Remarks (R12, R14). POST only.

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_role('clerk');

// Opening this address directly changes nothing
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    flash_set('error', 'Use the Forward or Reject button on the Pending list.');
    redirect('/clerk/pending.php');
}

csrf_check();

$request_id = (int) post_string('request_id');
$action     = post_string('action');
$remarks    = trim(post_string('remarks'));
$clerk_id   = current_user()['id'];   // from the session, never from the form

// The request number, used in the messages
$stmt = $pdo->prepare('SELECT request_no FROM certificate_requests WHERE request_id = ?');
$stmt->execute([$request_id]);
$request_no = $stmt->fetchColumn();

if ($request_no === false) {
    flash_set('error', 'Request not found.');
    redirect('/clerk/pending.php');
}

// R12: remarks are required to reject, at most 200 characters
if ($action === 'reject') {
    $error = '';
    if ($remarks === '') {
        $error = 'Remarks are required to reject a request.';
    } elseif (mb_strlen($remarks) > 200) {
        $error = 'Remarks must be at most 200 characters.';
    }

    if ($error !== '') {
        // Keep what was typed, so pending.php can show it again beside the same row
        $_SESSION['old'] = [
            'request_id' => $request_id,
            'remarks'    => $remarks,
            'errors'     => ['remarks' => $error],
        ];
        flash_set('error', "Request $request_no was not rejected. $error");
        redirect('/clerk/pending.php');
    }
}

try {
    // Both functions refuse a request that is no longer Pending
    if ($action === 'forward') {
        clerk_forward($pdo, $request_id, $clerk_id);
        flash_set('success', "Request $request_no was forwarded to the Punong Barangay.");
    } elseif ($action === 'reject') {
        clerk_reject($pdo, $request_id, $clerk_id, $remarks);
        flash_set('success', "Request $request_no was rejected.");
    } else {
        flash_set('error', 'Unknown action. Nothing was changed.');
    }
} catch (RuntimeException $e) {
    flash_set('error', "Request $request_no: " . $e->getMessage());
}

redirect('/clerk/pending.php');   // redirect, so a refresh does not repeat the action
