<?php
// logout.php
// Destroys the session. Only works from the Log out button (POST + CSRF token).

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Opening this address directly does not log anyone out
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/index.php');
}

csrf_check();

$_SESSION = [];
session_destroy();             // remove the old session

session_start();               // fresh empty session, only to carry the message
session_regenerate_id(true);
flash_set('success', 'You have logged out.');

redirect('/login.php');
