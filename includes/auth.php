<?php
// includes/auth.php
// Login state and page protection.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// The logged-in user ['id', 'name', 'role'], or null if nobody is logged in
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Stop visitors who are not logged in
function require_login(): void
{
    if (current_user() === null) {
        flash_set('error', 'Please log in first.');
        redirect('/login.php');
    }
}

// Stop everyone except the given role: 'resident', 'clerk' or 'captain'.
// Call this at the top of every protected page.
function require_role(string $role): void
{
    require_login();

    if (current_user()['role'] !== $role) {
        flash_set('error', 'You are not allowed to open that page.');
        // login.php sends a logged-in user on to their own home page
        redirect('/login.php');
    }
}

// Remember the user after the password was checked.
// $u is a row from the users table (user_id, full_name, role).
function login_user(array $u): void
{
    session_regenerate_id(true);   // new session id after login
    unset($_SESSION['csrf']);      // new CSRF token too

    $_SESSION['user'] = [
        'id'   => (int) $u['user_id'],
        'name' => $u['full_name'],
        'role' => $u['role'],
    ];
}
