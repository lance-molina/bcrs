<?php
// includes/config.php
// Settings used by every page. The other include files load this for you.

// All dates and times use Philippine time
date_default_timezone_set('Asia/Manila');

// Other sites may not show these pages inside a frame (stops clickjacking)
header('X-Frame-Options: DENY');

// Project folder inside htdocs. No trailing slash.
define('BASE_URL', '/bcrs');

// Database settings (XAMPP defaults)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');      // change only if XAMPP MySQL uses another port
define('DB_NAME', 'bcrs');
define('DB_USER', 'root');
define('DB_PASS', '');

// Never show raw errors to users. Write them to the PHP error log instead.
// (While debugging on your own computer you may change '0' to '1'.)
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Catches any error that a page did not handle itself
set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Sorry, something went wrong. Please try again.';
});

// Start the session once
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');   // reject made-up session ids
    session_set_cookie_params([
        'httponly' => true,                    // JavaScript cannot read the cookie
        'samesite' => 'Lax',                   // not sent with forms from other sites
    ]);
    session_start();
}
