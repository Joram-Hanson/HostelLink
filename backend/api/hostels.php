<?php
declare(strict_types=1);

require_once __DIR__ . '/hostel-api-common.php';

hostelApiGetOnly();

$id = hostelApiParam('id');
$slug = hostelApiParam('slug');

if ($id !== null && $slug !== null) {
    hostelApiResponse(400, ['error' => 'Provide either id or slug.']);
}

if ($id !== null) {
    $id = hostelApiId($id, 'id');
}

if ($slug !== null && !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
    hostelApiResponse(400, ['error' => 'Invalid hostel slug.']);
}

try {
    require_once __DIR__ . '/../config/db.php';

    if ($id !== null || $slug !== null) {
        $lookup = $id !== null ? 'id = ?' : 'slug = ?';
        $rows = hostelApiRows($pdo, "
            SELECT id, name, slug, university, location, description,
                   total_rooms, floors, year_built
            FROM hostels
            WHERE is_active = 1 AND $lookup
        ", [$id ?? $slug]);

        if ($rows === []) {
            hostelApiResponse(404, ['error' => 'Hostel not found.']);
        }

        $hostel = $rows[0];
        $hostel['id'] = (int) $hostel['id'];
        foreach (['total_rooms', 'floors', 'year_built'] as $stat) {
            $hostel[$stat] = $hostel[$stat] === null ? null : (int) $hostel[$stat];
        }

        $hostel['images'] = hostelApiRows($pdo, '
            SELECT image_path, alt_text
            FROM hostel_images
            WHERE hostel_id = ?
            ORDER BY sort_order, id
        ', [$hostel['id']]);

        $hostel['facilities'] = hostelApiRows($pdo, '
            SELECT f.name
            FROM facilities AS f
            INNER JOIN hostel_facilities AS hf ON hf.facility_id = f.id
            WHERE hf.hostel_id = ?
            ORDER BY f.name
        ', [$hostel['id']]);

        $hostel['room_types'] = hostelApiRoomTypes($pdo, $hostel['id']);

        hostelApiResponse(200, ['data' => $hostel]);
    }

    $name = hostelApiParam('q') ?? '';
    $university = hostelApiParam('university') ?? '';
    $roomType = hostelApiParam('room_type') ?? '';
    $budget = hostelApiParam('max_budget') ?? '';

    if ($budget !== '' && !preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $budget)) {
        hostelApiResponse(400, ['error' => 'max_budget must be a non-negative price.']);
    }

    $conditions = ['h.is_active = 1'];
    $params = [];

    if ($name !== '') {
        $conditions[] = 'LOCATE(LOWER(?), LOWER(h.name)) > 0';
        $params[] = $name;
    }

    if ($university !== '') {
        $conditions[] = 'h.university = ?';
        $params[] = $university;
    }

    if ($roomType !== '' || $budget !== '') {
        $roomConditions = ['rt.hostel_id = h.id', 'rt.is_active = 1'];

        if ($roomType !== '') {
            $roomConditions[] = 'rt.name = ?';
            $params[] = $roomType;
        }

        if ($budget !== '') {
            $roomConditions[] = 'rt.price_per_semester <= ?';
            $params[] = $budget;
        }

        $conditions[] = 'EXISTS (SELECT 1 FROM room_types AS rt WHERE '
            . implode(' AND ', $roomConditions) . ')';
    }

    $where = implode(' AND ', $conditions);
    $hostels = hostelApiRows($pdo, "
        SELECT h.id, h.name, h.slug, h.university, h.location,
               (
                   SELECT hi.image_path
                   FROM hostel_images AS hi
                   WHERE hi.hostel_id = h.id
                   ORDER BY hi.sort_order, hi.id
                   LIMIT 1
               ) AS image_path
        FROM hostels AS h
        WHERE $where
        ORDER BY h.id
    ", $params);

    foreach ($hostels as &$hostel) {
        $hostel['id'] = (int) $hostel['id'];
        $hostel['room_types'] = hostelApiRoomTypes($pdo, $hostel['id']);
    }
    unset($hostel);

    hostelApiResponse(200, ['data' => $hostels]);
} catch (Throwable $error) {
    error_log('Hostel listing API failed: ' . $error->getMessage());
    hostelApiResponse(500, ['error' => 'Unable to load hostels.']);
}