<?php

declare(strict_types=1);

require_once __DIR__ . '/../controllers/AuthController.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid request data.'
    ]);

    exit;
}

$action = $input['action'] ?? '';

if ($action !== 'register') {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid authentication action.'
    ]);

    exit;
}

try {
    $authController = new AuthController();

    $result = $authController->register($input);

    http_response_code($result['success'] ? 201 : 422);

    echo json_encode($result);

} catch (Throwable $e) {
    error_log('HostelLink authentication route error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'A server error occurred. Please try again.'
    ]);
}
