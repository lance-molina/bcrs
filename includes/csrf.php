<?php
// includes/csrf.php
// CSRF protection: every POST form carries a secret token that only our pages know.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// The token of this session (created the first time it is needed)
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Hidden input to put inside every <form method="post">
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Call this first when handling a POST. Stops the request if the token is wrong.
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';

    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Your form has expired or is not valid. '
            . '<a href="' . e(BASE_URL) . '/index.php">Go back to the home page</a> and try again.');
    }
}
