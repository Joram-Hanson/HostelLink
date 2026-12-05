<?php
declare(strict_types=1);

/*
   Small helpers shared by the admin and manager routes.
*/

// Send a JSON reply and stop
function staffReply(int $status, bool $success, string $message, array $extra = []): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}


// Read the JSON body of a POST request. Anything that isn't a JSON object
// gets rejected.
function readJsonBody(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);

    if (!is_array($data)) {
        staffReply(400, false, 'Invalid request data.');
    }

    return $data;
}


// Returns a positive whole number, or null if the value isn't one
function positiveId(mixed $value): ?int
{
    if (is_int($value)) {
        return $value > 0 ? $value : null;
    }

    if (is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', $value)) {
        return (int) $value;
    }

    return null;
}


// Trims a text field and checks its length. Returns null if it's missing
// or too long. Empty strings are allowed only when $required is false.
function cleanText(mixed $value, int $maxLength, bool $required = true): ?string
{
    if ($value === null && !$required) {
        return '';
    }

    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);

    if ($required && $value === '') {
        return null;
    }

    if (mb_strlen($value) > $maxLength) {
        return null;
    }

    return $value;
}


// A name: letters, spaces, apostrophes, hyphens and dots
function isValidFullName(string $name): bool
{
    return mb_strlen($name) >= 3
        && mb_strlen($name) <= 150
        && preg_match('/^[\p{L}\p{M}\s.\'-]+$/u', $name) === 1;
}


// Same password rules the student side uses
function isStrongPassword(string $password): bool
{
    return preg_match_all('/./us', $password) >= 8
        && strlen($password) <= 72
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

const PASSWORD_RULES_MESSAGE =
    'Passwords need at least 8 characters, with an uppercase letter, a lowercase letter and a number.';


// Whole number in a range. Gives false if it's invalid, and null if it was
// left empty and empty is allowed.
function intInRange(mixed $value, int $min, int $max, bool $allowEmpty = false): int|null|false
{
    if ($allowEmpty && ($value === null || $value === '')) {
        return null;
    }

    if (is_string($value) && preg_match('/^-?[0-9]+$/', trim($value))) {
        $value = (int) trim($value);
    }

    if (!is_int($value) || $value < $min || $value > $max) {
        return false;
    }

    return $value;
}


// Checks if a table exists, so pages still work before a teammate's
// tables (bookings, tours) have been imported
function tableExists(PDO $pdo, string $table): bool
{
    static $cache = [];

    if (!array_key_exists($table, $cache)) {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $stmt->execute([$table]);
        $cache[$table] = (int) $stmt->fetchColumn() > 0;
    }

    return $cache[$table];
}
