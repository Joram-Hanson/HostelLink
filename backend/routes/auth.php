<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../middleware/Session.php';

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

// Get the requested authentication action
$action = $data['action'] ?? '';

if (!is_string($action)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid authentication action.'
    ]);

    exit;
}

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

            $email = $data['email'] ?? '';
            $otp = $data['otp'] ?? '';

            // Validate submitted values
            if (!is_string($email) || !is_string($otp)) {
                http_response_code(422);

                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid verification details.'
                ]);

                break;
            }

            $email = strtolower(trim($email));
            $otp = trim($otp);

            // Validate email format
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


        // RESEND STUDENT OTP
        case 'resend_otp':

            $email = $data['email'] ?? '';

            // Validate the submitted email
            if (
                !is_string($email) ||
                !filter_var(trim($email), FILTER_VALIDATE_EMAIL)
            ) {
                http_response_code(422);

                echo json_encode([
                    'success' => false,
                    'message' => 'Please provide a valid email address.'
                ]);

                break;
            }

            $authController = new AuthController();

            $result = $authController->resendOtp([
                'email' => $email
            ]);

            http_response_code(
                $result['success'] ? 200 : 422
            );

            echo json_encode($result);
            break;


        // STUDENT LOGIN
        case 'login':

            $authController = new AuthController();

            $result = $authController->login($data);

            if ($result['success']) {

                // Start a secure student session
                startSecureSession();

                // Generate a new session ID after login
                session_regenerate_id(true);

                // Store the authenticated student's ID
                $_SESSION['student_id'] = $result['student_id'];

                // Record the student's last activity time
                $_SESSION['last_activity'] = time();

                // Generate a secure CSRF token
                $csrfToken = bin2hex(random_bytes(32));

                // Store the token in the student's session
                $_SESSION['csrf_token'] = $csrfToken;

                // Include the token in the login response
                $result['csrf_token'] = $csrfToken;

                http_response_code(200);

            } else {

                http_response_code(422);
            }

            echo json_encode($result);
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

    // Log technical details privately
    error_log(
        'HostelLink Authentication Route Error: '
        . $e->getMessage()
    );

    // Return a safe message to the frontend
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Something went wrong. Please try again later.'
    ]);
}
