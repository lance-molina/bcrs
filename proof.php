<?php
// proof.php?id=<request_id>
// Sends the proof file of a request to the people allowed to see it (R19): the resident who
// owns the request, the clerk and the captain. The uploads/ folder itself is blocked.

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$request = get_request($pdo, (int) get_string('id'));

if (!$request || !$request['proof_file'] || !can_view_proof($pdo, current_user(), $request)) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

// The stored name must look like one we made, then the type comes from the extension
if (!preg_match('/^[0-9a-f]{32}\.(jpg|png|pdf)$/', $request['proof_file'], $m)
    || !is_file(proof_dir() . '/' . $request['proof_file'])) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
$path  = proof_dir() . '/' . $request['proof_file'];

header('Content-Type: ' . $types[$m[1]]);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="proof.' . $m[1] . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
