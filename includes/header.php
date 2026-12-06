<?php
// includes/header.php
// Top part of every page. How to use it in a page:
//     $page_title = 'My Requests';
//     require __DIR__ . '/../includes/header.php';
//     ... page content ...
//     require __DIR__ . '/../includes/footer.php';

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/csrf.php';

$nav_user = current_user();

// Set to 'login' or 'register' by those two pages before this file is included.
// They are shown without the menu, as a centred card.
$auth_layout = $auth_layout ?? null;

// Menu links of each role: path => label
$nav_menus = [
    'resident' => [
        '/resident/dashboard.php'   => 'My Requests',
        '/resident/request_new.php' => 'New Request',
        '/resident/profile.php'     => 'My Details',
    ],
    'clerk' => [
        '/clerk/dashboard.php'      => 'Dashboard',
        '/clerk/pending.php'        => 'Pending',
        '/clerk/approved.php'       => 'Approved',
        '/clerk/release_log.php'    => 'Release Log',
        '/clerk/monthly_report.php' => 'Monthly Report',
    ],
    'captain' => [
        '/captain/dashboard.php'    => 'For Approval',
    ],
];

// Visitors who are not logged in only see Log In and Register
if ($nav_user === null) {
    $nav_links = [
        '/login.php'    => 'Log In',
        '/register.php' => 'Register',
    ];
} else {
    $nav_links = $nav_menus[$nav_user['role']] ?? [];
}

// The icon shown before each menu label
$nav_icons = [
    '/resident/dashboard.php'   => 'folder-open',
    '/resident/request_new.php' => 'file-circle-plus',
    '/resident/profile.php'     => 'id-card',
    '/clerk/dashboard.php'      => 'gauge-high',
    '/clerk/pending.php'        => 'hourglass-half',
    '/clerk/approved.php'       => 'circle-check',
    '/clerk/release_log.php'    => 'clipboard-list',
    '/clerk/monthly_report.php' => 'calendar-days',
    '/captain/dashboard.php'    => 'stamp',
    '/login.php'                => 'right-to-bracket',
    '/register.php'             => 'user-plus',
];

// The file being shown, for example /bcrs/clerk/pending.php, used to highlight its menu link
$nav_current = $_SERVER['SCRIPT_NAME'];

// The edit and delete pages belong to My Requests
if (str_ends_with($nav_current, '/resident/request_edit.php')
    || str_ends_with($nav_current, '/resident/request_delete.php')) {
    $nav_current = BASE_URL . '/resident/dashboard.php';
}
// The certificate and release pages are not in the menu. They are opened from "Approved".
if (str_ends_with($nav_current, '/clerk/certificate.php')
    || str_ends_with($nav_current, '/clerk/release.php')) {
    $nav_current = BASE_URL . '/clerk/approved.php';
}
// Activity is opened from the Release Log page (a sixth menu link would not fit the one-row header)
if (str_ends_with($nav_current, '/clerk/activity.php')) {
    $nav_current = BASE_URL . '/clerk/release_log.php';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? 'Home') ?> - Barangay Certificates</title>
    <link rel="icon" href="<?= e(BASE_URL) ?>/assets/images/Bucandala_IV_Logo.png">
    <!-- Preload what the first paint needs, so fonts, icons and the background are ready with the page (no flash of plain text) -->
    <link rel="preload" href="<?= e(BASE_URL) ?>/assets/fonts/inclusive-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(BASE_URL) ?>/assets/fonts/bricolage-grotesque-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>
<?php if ($auth_layout !== null): ?>
    <link rel="preload" href="<?= e(BASE_URL) ?>/assets/images/waves.svg" as="image" type="image/svg+xml">
    <link rel="preload" href="<?= e(BASE_URL) ?>/assets/images/Bucandala_IV_Logo.png" as="image" type="image/png">
<?php else: ?>
    <link rel="preload" href="<?= e(BASE_URL) ?>/assets/images/waves-corner.svg" as="image" type="image/svg+xml">
<?php endif; ?>
    <!-- Font Awesome icons, saved inside the project so they work without internet -->
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/css/fontawesome.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/css/solid.min.css">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body<?= $auth_layout !== null ? ' class="is-auth"' : '' ?>>

<?php if ($auth_layout === null): ?>
<header class="site-header no-print">
    <div class="container header-bar">
        <a class="brand" href="<?= e(BASE_URL) ?>/index.php">
            <!-- alt="" because the text beside the seal already names the place -->
            <img class="seal" src="<?= e(BASE_URL) ?>/assets/images/Bucandala_IV_Logo.png" alt="">
            <span class="brand-text">
                <strong>Barangay Bucandala IV</strong>
                <span>Certificate Request and Issuance System</span>
            </span>
        </a>

        <nav class="menu" aria-label="Main menu">
            <?php foreach ($nav_links as $path => $label): ?>
                <a href="<?= e(BASE_URL . $path) ?>"
                    <?= str_ends_with($nav_current, $path) ? 'class="active" aria-current="page"' : '' ?>
                ><?= icon($nav_icons[$path] ?? 'circle') ?> <?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($nav_user !== null): ?>
            <div class="user-box">
                <span class="user-name" title="<?= e($nav_user['name']) ?>"><?= icon('circle-user') ?>
                    <?= e($nav_user['name']) ?> <span class="user-role">(<?= e(ucfirst($nav_user['role'])) ?>)</span></span>
                <!-- Log out changes the session, so it is a POST with a CSRF token -->
                <form method="post" action="<?= e(BASE_URL) ?>/logout.php">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-small btn-light">
                        <?= icon('right-from-bracket') ?> Log out
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>

<main class="container">
<?php else: ?>
<!-- Log in and Register: no menu, one centred card. $auth_layout is "login" or "register". -->
<main class="auth-main">
<div class="auth-wrap auth-<?= e($auth_layout) ?>">
<?php endif; ?>
    <?php foreach (flash_get() as [$type, $message]): ?>
        <div class="alert alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
            <?= icon($type === 'error' ? 'triangle-exclamation' : 'circle-check') ?>
            <span><?= e($message) ?></span>
        </div>
    <?php endforeach; ?>
