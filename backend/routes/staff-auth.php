<?php
declare(strict_types=1);

/*
   Login for admins and hostel managers.

   POST JSON: { "role": "admin" | "manager", "email": "...", "password": "..." }
   Header:    X-CSRF-TOKEN (printed on the login page)

   Students log in through auth.php, which this file doesn't touch.
*/

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/StaffSession.php';
require_once __DIR__ . '/../helpers/Csrf.php';
require_once __DIR__ . '/../helpers/StaffHelpers.php';
require_once __DIR__ . '/../models/StaffAccount.php';

// Used when the email doesn't exist, so the reply takes about as long as a
// real password check and timing doesn't give away which emails are real
const DUMMY_PASSWORD_HASH = '$2y$12$WaPulX9OIXXMrH3wIk1uruQBTfYPpYAVuzjA0My7lY/aTovJjeDOa';

const LOGIN_FAILED_MESSAGE = 'Incorrect email or password.';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    staffReply(405, false, 'Method not allowed.');
}

startStaffSession();

if (!verifyCsrfToken()) {
    staffReply(403, false, 'Your page has expired. Refresh the page and try again.');
}

$data = readJsonBody();

$role = $data['role'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (!is_string($role) || !in_array($role, STAFF_ROLES, true)) {
    staffReply(422, false, 'Invalid login request.');
}

if (!is_string($email) || !is_string($password)) {
    staffReply(422, false, 'Please enter your email and password.');
}

$email = strtolower(trim($email));

if ($email === '' || $password === '') {
    staffReply(422, false, 'Please enter your email and password.');
}

if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    staffReply(422, false, 'Please enter a valid email address.');
}

if (strlen($password) > 255) {
    staffReply(422, false, LOGIN_FAILED_MESSAGE);
}

$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

try {
    $accounts = new StaffAccount($pdo);

    if ($accounts->isLoginLocked($email, $role, $ipAddress)) {
        staffReply(429, false, 'Too many failed attempts. Please wait 15 minutes and try again.');
    }

    $account = $accounts->findByEmail($role, $email);
    $hash = $account ? $account['password_hash'] : DUMMY_PASSWORD_HASH;

    // Always run password_verify, even for unknown emails
    $passwordOk = password_verify($password, $hash);

    // Wrong email, wrong password and deactivated accounts all get the same
    // message, so nobody can use this form to find out which emails exist
    if (!$account || !$passwordOk || $account['status'] !== 'active') {
        $accounts->recordFailedLogin($email, $role, $ipAddress);
        staffReply(401, false, LOGIN_FAILED_MESSAGE);
    }

    $accounts->clearFailedLogins($email, $role, $ipAddress);
    $accounts->markLoggedIn($role, (int) $account['id'], $password, $account['password_hash']);

    logStaffIn($role, $account);

    staffReply(200, true, 'Login successful.', [
        'role' => $role,
        'redirect' => '../' . $role . '/dashboard.php'
    ]);

} catch (Throwable $e) {
    error_log('HostelLink staff login error: ' . $e->getMessage());
    staffReply(500, false, 'Something went wrong. Please try again later.');
}
