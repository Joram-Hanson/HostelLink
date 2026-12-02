<?php
declare(strict_types=1);

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Load session and security helpers
require_once __DIR__ . '/../middleware/Session.php';
require_once __DIR__ . '/../helpers/Csrf.php';

// Start a secure student session
startSecureSession();

// Check whether the student is logged in and their session is valid
if (!isStudentSessionValid()) {
    header('Location: ../../pages/login.html');
    exit;
}

// Verify the submitted CSRF token
if (!verifyCsrfToken()) {
    http_response_code(403);
    exit('Security verification failed. Please log in again.');
}

// Remove all session variables
$_SESSION = [];

// Get the current session cookie settings
$params = session_get_cookie_params();

// Expire the session cookie
if (ini_get('session.use_cookies')) {

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Redirect to the login page
header('Location: ../../pages/login.html');
exit;
