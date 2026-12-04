<?php
// index.php
// Start page: logged-in users go to their home page, others go to the login page.

require_once __DIR__ . '/includes/auth.php';

$user = current_user();

if ($user === null) {
    redirect('/login.php');
}

redirect(home_path($user['role']));
