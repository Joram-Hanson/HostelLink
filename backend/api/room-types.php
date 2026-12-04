<?php
declare(strict_types=1);

require_once __DIR__ . '/hostel-api-common.php';

hostelApiGetOnly();
$hostelId = hostelApiId(hostelApiParam('hostel_id'), 'hostel_id');

try {
    require_once __DIR__ . '/../config/db.php';

    $hostels = hostelApiRows($pdo, '
        SELECT id
        FROM hostels
        WHERE id = ? AND is_active = 1
    ', [$hostelId]);

    if ($hostels === []) {
        hostelApiResponse(404, ['error' => 'Hostel not found.']);
    }

    hostelApiResponse(200, ['data' => hostelApiRoomTypes($pdo, $hostelId)]);
} catch (Throwable $error) {
    error_log('Hostel room types API failed: ' . $error->getMessage());
    hostelApiResponse(500, ['error' => 'Unable to load room types.']);
}