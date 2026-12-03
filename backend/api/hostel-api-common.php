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
    $rows = hostelApiRows($pdo, '
        SELECT id, hostel_id, name, capacity, price_per_semester
        FROM room_types
        WHERE hostel_id = ? AND is_active = 1
        ORDER BY price_per_semester, id
    ', [$hostelId]);

    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['hostel_id'] = (int) $row['hostel_id'];
        $row['capacity'] = (int) $row['capacity'];
        $row['price_per_semester'] = (string) $row['price_per_semester'];
    }
    unset($row);

    return $rows;
}