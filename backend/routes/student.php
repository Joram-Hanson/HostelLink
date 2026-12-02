<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../middleware/Session.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../helpers/Csrf.php';

startSecureSession();

function sendResponse(
    int $status,
    bool $success,
    string $message,
    array $extra = []
): void {
    http_response_code($status);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}

// Protect all student operations with a valid session
if (!isStudentSessionValid()) {
    sendResponse(
        401,
        false,
        'Your session has expired. Please log in again.'
    );
}

try {

    $studentModel = new Student($pdo);

    $studentId = (int) $_SESSION['student_id'];

    // ================================================
    // GET STUDENT PROFILE
    // ================================================

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $profile = $studentModel->getDashboardProfile(
            $studentId
        );

        if (!$profile) {
            sendResponse(
                404,
                false,
                'Student profile not found.'
            );
        }

        sendResponse(
            200,
            true,
            'Profile retrieved successfully.',
            ['student' => $profile]
        );
    }

    // ================================================
    // ONLY POST IS ALLOWED FOR UPDATES
    // ================================================

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(
            405,
            false,
            'Method not allowed.'
        );
    }

    // Read the JSON request
    $data = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($data)) {
        sendResponse(
            400,
            false,
            'Invalid request data.'
        );
    }

    // Verify CSRF token
    if (!verifyCsrfToken()) {
        sendResponse(
            403,
            false,
            'Security verification failed. Refresh and try again.'
        );
    }

    $action = $data['action'] ?? '';

    // ================================================
    // UPDATE PROFILE
    // ================================================

    if ($action === 'update_profile') {

        $firstName = trim($data['first_name'] ?? '');
        $middleName = trim($data['middle_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $phone = trim($data['phone'] ?? '');

        if (
            $firstName === '' ||
            $lastName === '' ||
            $phone === ''
        ) {
            sendResponse(
                422,
                false,
                'First name, last name and phone number are required.'
            );
        }

        if (
            preg_match('/^[\p{L}\p{M}\s\'-]+$/u', $firstName) !== 1 ||
            preg_match('/^[\p{L}\p{M}\s\'-]+$/u', $lastName) !== 1
        ) {
            sendResponse(
                422,
                false,
                'Please enter valid names.'
            );
        }

        if (
            $middleName !== '' &&
            preg_match('/^[\p{L}\p{M}\s\'-]+$/u', $middleName) !== 1
        ) {
            sendResponse(
                422,
                false,
                'Please enter a valid middle name.'
            );
        }

        // Accept common Ghanaian phone number formats
        $normalizedPhone = preg_replace(
            '/[\s\-()]/',
            '',
            $phone
        );

        if (
            !is_string($normalizedPhone) ||
            preg_match('/^(0\d{9}|\+?233\d{9})$/', $normalizedPhone) !== 1
        ) {
            sendResponse(
                422,
                false,
                'Enter a valid Ghanaian phone number.'
            );
        }

        $updated = $studentModel->updateProfile(
            $studentId,
            [
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'phone' => $normalizedPhone
            ]
        );

        if (!$updated) {
            sendResponse(
                500,
                false,
                'Unable to update your profile.'
            );
        }

        // Retrieve the updated profile
        $profile = $studentModel->getDashboardProfile(
            $studentId
        );

        sendResponse(
            200,
            true,
            'Your profile has been updated successfully.',
            ['student' => $profile]
        );
    }

    // ================================================
    // CHANGE PASSWORD
    // ================================================

    if ($action === 'change_password') {

        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        if (
            !is_string($currentPassword) ||
            !is_string($newPassword) ||
            !is_string($confirmPassword) ||
            $currentPassword === '' ||
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            sendResponse(
                422,
                false,
                'Please complete all password fields.'
            );
        }

        if (
            preg_match_all('/./us', $newPassword) < 8 ||
            preg_match('/[A-Z]/', $newPassword) !== 1 ||
            preg_match('/[a-z]/', $newPassword) !== 1 ||
            preg_match('/[0-9]/', $newPassword) !== 1
        ) {
            sendResponse(
                422,
                false,
                'Your new password must contain at least 8 characters, including uppercase, lowercase and a number.'
            );
        }

        if ($newPassword !== $confirmPassword) {
            sendResponse(
                422,
                false,
                'Your new passwords do not match.'
            );
        }

        if ($currentPassword === $newPassword) {
            sendResponse(
                422,
                false,
                'Your new password must be different from your current password.'
            );
        }

        $changed = $studentModel->changePassword(
            $studentId,
            $currentPassword,
            $newPassword
        );

        if (!$changed) {
            sendResponse(
                422,
                false,
                'Your current password is incorrect, or the password could not be changed.'
            );
        }

        sendResponse(
            200,
            true,
            'Your password has been changed successfully.'
        );
    }

    sendResponse(
        400,
        false,
        'Unknown student action.'
    );

} catch (Throwable $e) {

    error_log(
        'HostelLink Student Route Error: '
        . $e->getMessage()
    );

    sendResponse(
        500,
        false,
        'Something went wrong. Please try again.'
    );
}
