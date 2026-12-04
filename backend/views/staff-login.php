<?php
declare(strict_types=1);

/*
   Shared login page for admins and hostel managers.
   pages/admin/login.php and pages/manager/login.php set $loginRole and
   include this file, so both pages look the same but post a different role.
*/

require_once __DIR__ . '/../middleware/StaffSession.php';

if (!isset($loginRole) || !in_array($loginRole, STAFF_ROLES, true)) {
    http_response_code(500);
    exit('Login page is not set up correctly.');
}

startStaffSession();

// Already logged in? Go straight to the dashboard.
$loggedInRole = currentStaffRole();

if ($loggedInRole !== null) {
    header('Location: ../' . $loggedInRole . '/dashboard.php');
    exit;
}

header('X-Frame-Options: DENY');

$isAdmin = $loginRole === 'admin';
$pageTitle = $isAdmin ? 'Admin Login' : 'Hostel Manager Login';
$otherRole = $isAdmin ? 'manager' : 'admin';
$otherLabel = $isAdmin ? 'Hostel manager login' : 'Admin login';
$justLoggedOut = isset($_GET['logged_out']);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
    <title><?= e($pageTitle) ?> | HostelLink</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../css/auth.css">
    <link rel="stylesheet" href="../../css/staff.css">
</head>
<body>

    <header class="auth-header">
        <a href="../../index.html" class="auth-brand">
            <img src="../../assets/icons/hostelLink-logo.jpg" alt="HostelLink logo">
            <span>HostelLink</span>
        </a>

        <div class="auth-header-action">
            <span>Student?</span>
            <a href="../login.html" class="header-button">Student login</a>
        </div>
    </header>

    <main class="auth-main login-main">
        <section class="auth-card login-card">

            <div class="auth-heading">
                <h1><?= $isAdmin ? 'Admin' : 'Hostel Manager' ?> <span>Login</span></h1>
                <p>
                    <?= $isAdmin
                        ? 'Manage hostels, staff accounts and requests across HostelLink.'
                        : 'Manage your hostels, rooms, bookings and tours.' ?>
                </p>
            </div>

            <form id="staffLoginForm" class="auth-form" data-role="<?= e($loginRole) ?>" novalidate>

                <div class="form-field">
                    <label for="staffEmail">Email address</label>
                    <input type="email" id="staffEmail" name="email" autocomplete="username" maxlength="255" required>
                </div>

                <div class="form-field">
                    <label for="staffPassword">Password</label>

                    <div class="password-input">
                        <input type="password" id="staffPassword" name="password" autocomplete="current-password" maxlength="255" required>
                        <button type="button" class="password-toggle" data-target="staffPassword">Show</button>
                    </div>
                </div>

                <button type="submit" class="auth-submit" id="staffLoginButton">Log in</button>

                <p class="form-feedback <?= $justLoggedOut ? 'show success' : '' ?>" id="staffLoginFeedback" aria-live="polite"><?= $justLoggedOut ? 'You have been logged out.' : '' ?></p>

                <p class="staff-login-note">
                    Staff accounts are created by a HostelLink administrator.<br>
                    <a href="../<?= e($otherRole) ?>/login.php"><?= e($otherLabel) ?></a>
                </p>

            </form>
        </section>
    </main>

    <script src="../../js/staff-login.js"></script>
</body>
</html>
