<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__ . '/../middleware/Session.php';
require_once __DIR__ . '/../helpers/Csrf.php';
startSecureSession();
function bookingReply(int $code, bool $success, string $message, array $extra = []): never {
    http_response_code($code);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_THROW_ON_ERROR);
    exit;
}
if (!isStudentSessionValid()) bookingReply(401, false, 'Please log in as a student.');
$studentId = (int)$_SESSION['student_id'];
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST'); bookingReply(405, false, 'Use GET or POST.');
}
if ($method === 'POST' && !verifyCsrfToken()) bookingReply(403, false, 'Security token invalid. Log in again.');
try {
    require __DIR__ . '/../config/db.php';
    if ($method === 'GET') {
        $q = $pdo->prepare('SELECT b.id, b.hostel_id, b.room_type_id, b.semester, b.requested_move_in, b.price_per_semester, b.status, b.message, b.created_at, h.name AS hostel_name, rt.name AS room_type_name FROM booking_requests b JOIN hostels h ON h.id = b.hostel_id JOIN room_types rt ON rt.id = b.room_type_id WHERE b.student_id = ? ORDER BY b.created_at DESC, b.id DESC LIMIT 100');
        $q->execute([$studentId]);
        bookingReply(200, true, 'Requests loaded.', ['data' => $q->fetchAll(PDO::FETCH_ASSOC)]);
    }
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) bookingReply(400, false, 'Invalid JSON.');
    $action = $body['action'] ?? 'create';
    if ($action === 'cancel') {
        $id = filter_var($body['booking_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) bookingReply(422, false, 'A valid booking ID is required.');
        $q = $pdo->prepare("UPDATE booking_requests SET status='cancelled', active_marker=NULL WHERE id=? AND student_id=? AND status='pending'");
        $q->execute([$id,$studentId]);
        if ($q->rowCount() === 0) bookingReply(409, false, 'Only your own pending requests can be cancelled.');
        bookingReply(200, true, 'Request cancelled.');
    }
    if ($action !== 'create') bookingReply(400, false, 'Unknown action.');
    $hostelId = filter_var($body['hostel_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $roomTypeId = filter_var($body['room_type_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    $rawSemester = $body['semester'] ?? null;
    $semester = is_string($rawSemester) ? trim($rawSemester) : '';
    $moveIn = $body['requested_move_in'] ?? null;
    $rawMessage = $body['message'] ?? '';
    if (!is_string($rawMessage)) bookingReply(422, false, 'Message must be text.');
    $message = trim($rawMessage);
    if (!$hostelId || !$roomTypeId || !preg_match('/\A(20\d{2})\/(20\d{2}) Semester [12]\z/', $semester, $term)) {
        bookingReply(422, false, 'Select a valid hostel, room type and semester.');
    }
    $startYear = (int)$term[1];
    $endYear = (int)$term[2];
    $currentYear = (int)(new DateTimeImmutable('today'))->format('Y');
    if ($endYear !== $startYear + 1 || $startYear < $currentYear - 1 || $startYear > $currentYear + 2) {
        bookingReply(422, false, 'Choose a valid upcoming academic year.');
    }
    $parts = is_string($moveIn) ? DateTimeImmutable::createFromFormat('!Y-m-d', $moveIn) : false;
    if (!$parts || $parts->format('Y-m-d') !== $moveIn) bookingReply(422,false,'Enter a valid move-in date.');
    $today = new DateTimeImmutable('today');
    if ($parts < $today || $parts > $today->modify('+2 years')) bookingReply(422,false,'Move-in date must be within the next two years.');
    if (strlen($message) > 500) bookingReply(422,false,'Message must be 500 bytes or fewer.');
    $q = $pdo->prepare('SELECT rt.price_per_semester
 FROM room_types rt
 JOIN hostels h ON h.id = rt.hostel_id
 WHERE h.id = ?
   AND rt.id = ?
   AND h.is_active = 1
   AND rt.is_active = 1
   AND EXISTS (
       SELECT 1
       FROM rooms r
       WHERE r.room_type_id = rt.id
         AND r.is_active = 1
         AND r.status = "available"
   )');
    $q->execute([$hostelId,$roomTypeId]);
    $price = $q->fetchColumn();
    if ($price === false) bookingReply(422,false,'That room type is not available for this hostel.');
    $q = $pdo->prepare("INSERT INTO booking_requests (student_id, hostel_id, room_type_id, semester, requested_move_in, price_per_semester, message, status, active_marker) VALUES (?,?,?,?,?,?,?,'pending',1)");
    try { $q->execute([$studentId,$hostelId,$roomTypeId,$semester,$moveIn,$price,$message === '' ? null : $message]); }
    catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1062) bookingReply(409,false,'You already have an active request for this room type and semester.');
        throw $e;
    }
    bookingReply(201,true,'Your room request has been submitted. No payment has been taken.', ['booking_id' => (int)$pdo->lastInsertId()]);
} catch (Throwable $e) {
    error_log('Bookings API error: ' . $e->getMessage());
    bookingReply(500,false,'Could not process booking request. Check the booking table is installed.');
}
