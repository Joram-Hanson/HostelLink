<?php
declare(strict_types=1);

function hostelApiResponse(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

function hostelApiGetOnly(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        hostelApiResponse(405, ['error' => 'Use GET for this endpoint.']);
    }
}

function hostelApiParam(string $name): ?string
{
    if (!array_key_exists($name, $_GET)) {
        return null;
    }

    if (!is_string($_GET[$name])) {
        hostelApiResponse(400, ['error' => "Invalid parameter: $name."]);
    }

    return trim($_GET[$name]);
}

function hostelApiId(?string $value, string $name): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);

    if ($id === false) {
        hostelApiResponse(400, ['error' => "$name must be a positive integer."]);
    }

    return $id;
}

function hostelApiRows(PDO $pdo, string $sql, array $params = []): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function hostelApiRoomTypes(PDO $pdo, int $hostelId): array
{
    // room_count: active rooms of this type.
    // available_count: active rooms whose status is 'available'
    // (needs backend/006_add_room_status.sql).
    $rows = hostelApiRows($pdo, "
        SELECT rt.id, rt.hostel_id, rt.name, rt.capacity, rt.price_per_semester,
               (
                   SELECT COUNT(*)
                   FROM rooms AS r
                   WHERE r.room_type_id = rt.id AND r.is_active = 1
               ) AS room_count,
               (
                   SELECT COUNT(*)
                   FROM rooms AS r
                   WHERE r.room_type_id = rt.id AND r.is_active = 1
                     AND r.status = 'available'
               ) AS available_count
        FROM room_types AS rt
        WHERE rt.hostel_id = ? AND rt.is_active = 1
        ORDER BY rt.price_per_semester, rt.id
    ", [$hostelId]);

    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['hostel_id'] = (int) $row['hostel_id'];
        $row['capacity'] = (int) $row['capacity'];
        $row['price_per_semester'] = (string) $row['price_per_semester'];
        $row['room_count'] = (int) $row['room_count'];
        $row['available_count'] = (int) $row['available_count'];
    }
    unset($row);

    return $rows;
}