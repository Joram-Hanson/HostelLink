<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Load the session management middleware
require_once __DIR__ . '/../middleware/Session.php';

// Start a secure student session
startSecureSession();

// Check whether the student is logged in and their session is valid
if (!isStudentSessionValid()) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Your session has expired or you are not logged in. Please log in again.'
    ]);

    exit;
}

// Load database connection and Student model
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Student.php';

try {

    // Connect to the Student model
    $studentModel = new Student($pdo);

    // Retrieve the logged-in student's profile
    $profile = $studentModel->getDashboardProfile(
        (int) $_SESSION['student_id']
    );

    if (!$profile) {
        http_response_code(404);

        echo json_encode([
            'success' => false,
            'message' => 'Student profile not found.'
        ]);

        exit;
    }

    // Return the student's profile
    http_response_code(200);

    echo json_encode([
        'success' => true,
        'student' => $profile
    ]);

} catch (Throwable $e) {

    // Record the actual error in the server log
    error_log(
        'HostelLink Student Route Error: '
        . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve your profile.'
    ]);
}
