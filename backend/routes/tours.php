<?php
declare(strict_types=1);

/*
   Hostel tour requests for the logged-in student.

   GET   list the student's tour requests
   POST  {"action": "create", "hostel_id": 1, "tour_date": "2026-12-12",
          "preferred_time": "morning", "message": "..."}
   POST  {"action": "cancel", "tour_id": 4}

   POSTs need the student's CSRF token in the X-CSRF-TOKEN header.
   Approving and rejecting tours is done by hostel managers and admins
   from their dashboards, not here.
*/

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../middleware/Session.php';
require_once __DIR__ . '/../helpers/Csrf.php';

startSecureSession();

const TOUR_TIMES = ['morning', 'afternoon', 'evening'];

// How far ahead a student can book a visit
const TOUR_MAX_DAYS_AHEAD = 90;

function tourReply(int $status, bool $success, string $message, array $extra = []): void
{
    http_response_code($status);

    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));

    exit;
}

if (!isStudentSessionValid()) {
    tourReply(401, false, 'Please log in as a student to request a tour.');
}

$studentId = (int) $_SESSION['student_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    tourReply(405, false, 'Method not allowed.');
}

try {
    require __DIR__ . '/../config/db.php';

    if ($method === 'GET') {
        $stmt = $pdo->prepare(
            'SELECT t.id, t.hostel_id, t.tour_date, t.preferred_time, t.message, t.status,
                    t.created_at, h.name AS hostel_name, h.location AS hostel_location
             FROM tour_requests t
             JOIN hostels h ON h.id = t.hostel_id
             WHERE t.student_id = ?
             ORDER BY t.tour_date DESC, t.id DESC
             LIMIT 100'
        );
        $stmt->execute([$studentId]);

        tourReply(200, true, 'Tour requests loaded.', ['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if (!verifyCsrfToken()) {
        tourReply(403, false, 'Security check failed. Please log in again.');
    }

    $data = json_decode((string) file_get_contents('php://input'), true);

    if (!is_array($data)) {
        tourReply(400, false, 'Invalid request data.');
    }

    $action = $data['action'] ?? '';


    if ($action === 'cancel') {
        $tourId = filter_var($data['tour_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (!$tourId) {
            tourReply(422, false, 'Choose a valid tour request.');
        }

        // Only your own tours, only ones that haven't happened or been turned down
        $stmt = $pdo->prepare(
            "UPDATE tour_requests SET status = 'cancelled'
             WHERE id = ? AND student_id = ?
               AND status IN ('pending', 'approved')
               AND tour_date >= CURDATE()"
        );
        $stmt->execute([$tourId, $studentId]);

        if ($stmt->rowCount() === 0) {
            tourReply(409, false, 'Only your own upcoming pending or approved tours can be cancelled.');
        }

        tourReply(200, true, 'Tour request cancelled.');
    }


    if ($action !== 'create') {
        tourReply(400, false, 'Unknown action.');
    }

    $hostelId = filter_var($data['hostel_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $tourDate = $data['tour_date'] ?? '';
    $time = $data['preferred_time'] ?? '';
    $message = $data['message'] ?? '';

    if (!$hostelId) {
        tourReply(422, false, 'Choose a valid hostel.');
    }

    if (!is_string($time) || !in_array(strtolower($time), TOUR_TIMES, true)) {
        tourReply(422, false, 'Please choose morning, afternoon or evening.');
    }
    $time = strtolower($time);

    // The date has to be a real date, from today up to 90 days away
    $date = is_string($tourDate) ? DateTimeImmutable::createFromFormat('!Y-m-d', $tourDate) : false;
    $today = new DateTimeImmutable('today');

    if (!$date || $date->format('Y-m-d') !== $tourDate) {
        tourReply(422, false, 'Please choose a valid tour date.');
    }

    if ($date < $today || $date > $today->modify('+' . TOUR_MAX_DAYS_AHEAD . ' days')) {
        tourReply(422, false, 'Tour dates must be between today and ' . TOUR_MAX_DAYS_AHEAD . ' days from now.');
    }

    if (!is_string($message)) {
        tourReply(422, false, 'Your message must be text.');
    }

    $message = trim($message);

    if (mb_strlen($message) > 500) {
        tourReply(422, false, 'Please keep your message under 500 characters.');
    }

    $check = $pdo->prepare('SELECT 1 FROM hostels WHERE id = ? AND is_active = 1');
    $check->execute([$hostelId]);

    if (!$check->fetchColumn()) {
        tourReply(404, false, 'That hostel is not available for tours.');
    }

    // One live request per hostel per day is enough
    $duplicate = $pdo->prepare(
        "SELECT 1 FROM tour_requests
         WHERE student_id = ? AND hostel_id = ? AND tour_date = ?
           AND status IN ('pending', 'approved')
         LIMIT 1"
    );
    $duplicate->execute([$studentId, $hostelId, $tourDate]);

    if ($duplicate->fetchColumn()) {
        tourReply(409, false, 'You already have a tour request for this hostel on that day.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO tour_requests (student_id, hostel_id, tour_date, preferred_time, message)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$studentId, $hostelId, $tourDate, $time, $message === '' ? null : $message]);

    tourReply(201, true, 'Your tour request has been sent. The hostel manager will get back to you.', [
        'tour_id' => (int) $pdo->lastInsertId()
    ]);

} catch (Throwable $e) {
    error_log('HostelLink tours error: ' . $e->getMessage());
    tourReply(500, false, 'Something went wrong. Please try again.');
}
