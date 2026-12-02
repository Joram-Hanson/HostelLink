<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/Student.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

// Read JSON sent by the frontend
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Check whether valid JSON was received
if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data.'
    ]);

    exit;
}

// Read the requested action
$action = $data['action'] ?? '';

try {

    switch ($action) {

        // STUDENT REGISTRATION
        case 'register':

            $authController = new AuthController();

            $result = $authController->register($data);

            http_response_code(
                $result['success'] ? 201 : 422
            );

            echo json_encode($result);
            break;


        // STUDENT OTP VERIFICATION
        case 'verify_otp':

            $email = strtolower(
                trim($data['email'] ?? '')
            );

            $otp = trim($data['otp'] ?? '');

            // Validate email
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(422);

                echo json_encode([
                    'success' => false,
                    'message' => 'Please provide a valid email address.'
                ]);

                break;
            }

            // Validate six-digit OTP
            if (!preg_match('/^[0-9]{6}$/', $otp)) {
                http_response_code(422);

                echo json_encode([
                    'success' => false,
                    'message' => 'Please enter a valid six-digit verification code.'
                ]);

                break;
            }

            global $pdo;

            $student = new Student($pdo);

            $verified = $student->verifyOtp($email, $otp);

            if ($verified) {

                http_response_code(200);

                echo json_encode([
                    'success' => true,
                    'message' => 'Your email has been successfully verified! You can now log in.'
                ]);

            } else {

                http_response_code(422);

                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid or expired verification code. Please check your code and try again.'
                ]);
            }

            break;


        // UNKNOWN ACTION
        default:

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Invalid authentication action.'
            ]);

            break;
    }

} catch (Throwable $e) {

    error_log(
        'HostelLink Authentication Route Error: '
        . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Something went wrong. Please try again later.'
    ]);
}
