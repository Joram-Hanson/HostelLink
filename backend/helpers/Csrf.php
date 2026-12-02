<?php
declare(strict_types=1);

/*
   HOSTELLINK CSRF PROTECTION HELPER
*/

function verifyCsrfToken(): bool
{
    // Check whether a CSRF token exists in the student session
    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token'])
    ) {
        return false;
    }

    // Get the token from a POST form or a request header
    $submittedToken = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    // Ensure the submitted token is a non-empty string
    if (!is_string($submittedToken) || $submittedToken === '') {
        return false;
    }

    // Safely compare the submitted token with the session token
    return hash_equals(
        $_SESSION['csrf_token'],
        $submittedToken
    );
}
