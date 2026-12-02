<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Start the existing student session
session_start();

// Check whether the student is logged in
if (!isset($_SESSION['student_id'])) {
    http_response_code(401);

    echo json_encode([
        'success' => false,
        'message' => 'Please log in to access your profile.'
    ]);

    exit;
}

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
