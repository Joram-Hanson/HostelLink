<?php
declare(strict_types=1);

/*
   Saved hostels for the logged-in student.

   GET   list the student's saved hostels
   POST  {"action": "save" | "remove", "hostel_id": 3}
         needs the student's CSRF token in the X-CSRF-TOKEN header

   The student ID always comes from the session, never from the request,
   so a student can only see or change their own saved hostels.
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../middleware/Session.php';
require_once __DIR__ . '/../helpers/Csrf.php';

startSecureSession();

function savedReply(int $status, bool $success, string $message, array $extra = []): void
{
    http_response_code($status);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}

if (!isStudentSessionValid()) {
    savedReply(401, false, 'Please log in as a student to save hostels.');
}

$studentId = (int) $_SESSION['student_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    savedReply(405, false, 'Method not allowed.');
}

// Hostel pages are named after the hostel, e.g. "ABC Hostel.html". This turns
// each file name into a slug the same way the pages do, so a saved hostel can
// link back to its page.
function hostelPageLinks(): array
{
    $links = [];

    foreach (glob(__DIR__ . '/../../pages/hostels/*.html') ?: [] as $file) {
        $name = basename($file, '.html');
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
        $links[$slug] = 'pages/hostels/' . rawurlencode(basename($file));
    }

    return $links;
}

try {
    require __DIR__ . '/../config/db.php';

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            "SELECT h.id, h.name, h.slug, h.university, h.location, s.created_at AS saved_at,
                    (SELECT hi.image_path FROM hostel_images hi
                     WHERE hi.hostel_id = h.id
                     ORDER BY hi.sort_order, hi.id LIMIT 1) AS image_path,
                    (SELECT MIN(rt.price_per_semester) FROM room_types rt
                     WHERE rt.hostel_id = h.id AND rt.is_active = 1) AS lowest_price
             FROM saved_hostels s
             JOIN hostels h ON h.id = s.hostel_id
             WHERE s.student_id = ? AND h.is_active = 1
             ORDER BY s.created_at DESC"
        );
        $stmt->execute([$studentId]);
        $hostels = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $links = hostelPageLinks();

        foreach ($hostels as &$hostel) {
            $hostel['id'] = (int) $hostel['id'];
            $hostel['page'] = $links[$hostel['slug']] ?? null;
        }
        unset($hostel);

        savedReply(200, true, 'Saved hostels loaded.', [
            'data' => $hostels,
            'ids' => array_column($hostels, 'id')
        ]);
    }

    if (!verifyCsrfToken()) {
        savedReply(403, false, 'Security check failed. Please log in again.');
    }

    $data = json_decode((string) file_get_contents('php://input'), true);

    if (!is_array($data)) {
        savedReply(400, false, 'Invalid request data.');
    }

    $action = $data['action'] ?? '';
    $hostelId = filter_var($data['hostel_id'] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]);

    if (!$hostelId) {
        savedReply(422, false, 'Choose a valid hostel.');
    }

    if ($action === 'save') {
        $check = $pdo->prepare('SELECT 1 FROM hostels WHERE id = ? AND is_active = 1');
        $check->execute([$hostelId]);

        if (!$check->fetchColumn()) {
            savedReply(404, false, 'That hostel is not available.');
        }

        // Saving twice is fine, it just stays saved
        $stmt = $pdo->prepare('INSERT IGNORE INTO saved_hostels (student_id, hostel_id) VALUES (?, ?)');
        $stmt->execute([$studentId, $hostelId]);

        savedReply(200, true, 'Hostel saved.', ['saved' => true]);
    }

    if ($action === 'remove') {
        $stmt = $pdo->prepare('DELETE FROM saved_hostels WHERE student_id = ? AND hostel_id = ?');
        $stmt->execute([$studentId, $hostelId]);

        savedReply(200, true, 'Hostel removed from your saved list.', ['saved' => false]);
    }

    savedReply(400, false, 'Unknown action.');

} catch (Throwable $e) {
    error_log('HostelLink saved hostels error: ' . $e->getMessage());
    savedReply(500, false, 'Something went wrong. Please try again.');
}
