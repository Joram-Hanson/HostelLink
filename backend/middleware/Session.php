<?php
declare(strict_types=1);

/*
   HOSTELLINK SESSION MANAGEMENT
*/

// SESSION TIMEOUT: 30 MINUTES
const SESSION_TIMEOUT = 1800;


// START A SECURE SESSION

function startSecureSession(): void
{
    // Avoid starting an already active session
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Configure session cookie security
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    // Start the session
    session_start();
}


// CHECK STUDENT SESSION AND INACTIVITY

function isStudentSessionValid(): bool
{
    // Check whether a student is logged in
    if (!isset($_SESSION['student_id'])) {
        return false;
    }

    // Check whether the session has expired
    if (
        isset($_SESSION['last_activity']) &&
        (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT
    ) {
        // Clear session data
        $_SESSION = [];

        // Expire the session cookie
        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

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

        // Destroy the expired session
        session_destroy();

        return false;
    }

    // Update the last activity time
    $_SESSION['last_activity'] = time();

    return true;
}
