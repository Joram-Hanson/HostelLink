<?php
declare(strict_types=1);

/*
   Admin Dashboard API. Admins only.

   GET  admin.php?action=...         read data
   POST admin.php  {"action": ...}   change data (needs the X-CSRF-TOKEN header)

   Shared actions (hostels, rooms, bookings, tours, password) are handled by
   StaffDashboardController with access to every hostel. The admin-only ones
   (staff accounts, students, creating or disabling hostels) are below.
*/

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../middleware/StaffSession.php';
require_once __DIR__ . '/../helpers/Csrf.php';
require_once __DIR__ . '/../helpers/StaffHelpers.php';
require_once __DIR__ . '/../models/StaffAccount.php';
require_once __DIR__ . '/../models/HostelManagement.php';
require_once __DIR__ . '/../controllers/StaffDashboardController.php';

startStaffSession();

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    staffReply(405, false, 'Method not allowed.');
}

try {
    $me = loadActiveStaffAccount($pdo, 'admin');

    if ($me === null) {
        staffReply(401, false, 'Please log in as an admin.');
    }

    $adminId = (int) $me['id'];
    $accounts = new StaffAccount($pdo);

    // null scope = every hostel
    $hostels = new HostelManagement($pdo, null);
    $shared = new StaffDashboardController($pdo, $accounts, $hostels, 'admin', $me);


    if ($method === 'GET') {
        $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

        switch ($action) {
            case 'overview':
                // Same as the shared overview, plus numbers only admins see
                $stats = $hostels->stats();
                $stats['students'] = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
                $stats['verified_students'] = (int) $pdo->query(
                    'SELECT COUNT(*) FROM students WHERE email_verified_at IS NOT NULL'
                )->fetchColumn();
                $stats['active_managers'] = (int) $pdo->query(
                    "SELECT COUNT(*) FROM hostel_managers WHERE status = 'active'"
                )->fetchColumn();

                staffReply(200, true, 'Overview loaded.', [
                    'stats' => $stats,
                    'recent_bookings' => $hostels->recentBookings(),
                    'bookings_ready' => $hostels->bookingsReady(),
                    'tours_ready' => $hostels->toursReady()
                ]);

            case 'staff':
                staffReply(200, true, 'Staff accounts loaded.', [
                    'managers' => $accounts->listManagers(),
                    'admins' => $accounts->listAdmins(),
                    'hostels' => $hostels->hostelOptions(),
                    'my_id' => $adminId
                ]);

            case 'students':
                staffReply(200, true, 'Students loaded.', listStudents($pdo));
        }

        $shared->handleGet($action);

        staffReply(400, false, 'Unknown action.');
    }


    // POST from here on
    if (!verifyCsrfToken()) {
        staffReply(403, false, 'Security check failed. Refresh the page and try again.');
    }

    $data = readJsonBody();
    $action = is_string($data['action'] ?? null) ? $data['action'] : '';

    switch ($action) {
        case 'create_staff':
            createStaffAccount($accounts, $data, $adminId);

        case 'set_staff_status':
            $role = $data['role'] ?? '';
            $id = positiveId($data['id'] ?? null);
            $status = $data['status'] ?? '';

            if (!in_array($role, STAFF_ROLES, true) || !$id || !in_array($status, ['active', 'inactive'], true)) {
                staffReply(422, false, 'Invalid account change.');
            }

            // Stops an admin from locking themselves out by accident
            if ($role === 'admin' && $id === $adminId) {
                staffReply(422, false, 'You can\'t deactivate your own account.');
            }

            if (!$accounts->findById($role, $id)) {
                staffReply(404, false, 'Account not found.');
            }

            $accounts->setStatus($role, $id, $status);
            staffReply(200, true, $status === 'active' ? 'Account activated.' : 'Account deactivated.');

        case 'reset_staff_password':
            $role = $data['role'] ?? '';
            $id = positiveId($data['id'] ?? null);
            $password = $data['new_password'] ?? '';

            if (!in_array($role, STAFF_ROLES, true) || !$id || !$accounts->findById($role, $id)) {
                staffReply(404, false, 'Account not found.');
            }

            if (!is_string($password) || !isStrongPassword($password)) {
                staffReply(422, false, PASSWORD_RULES_MESSAGE);
            }

            $accounts->setPassword($role, $id, $password);
            staffReply(200, true, 'Password reset. Share the new password with them privately.');

        case 'set_manager_hostels':
            $managerId = positiveId($data['manager_id'] ?? null);
            $hostelIds = $data['hostel_ids'] ?? null;

            if (!$managerId || !$accounts->findById('manager', $managerId)) {
                staffReply(404, false, 'Manager not found.');
            }

            if (!is_array($hostelIds) || count($hostelIds) > 100) {
                staffReply(422, false, 'Invalid hostel list.');
            }

            $cleanIds = [];
            foreach ($hostelIds as $hostelId) {
                $hostelId = positiveId($hostelId);

                if ($hostelId === null || !$hostels->canAccessHostel($hostelId)) {
                    staffReply(422, false, 'One of the chosen hostels doesn\'t exist.');
                }

                $cleanIds[$hostelId] = $hostelId;
            }

            $accounts->setManagerHostels($managerId, array_values($cleanIds), $adminId);
            staffReply(200, true, 'Hostel assignments saved.', ['managers' => $accounts->listManagers()]);

        case 'create_hostel':
            $fields = $shared->readHostelFields($data, true);
            $newId = $hostels->createHostel($fields);

            staffReply(201, true, 'Hostel created. Add its room types and rooms next.', [
                'hostel' => $hostels->getHostel($newId)
            ]);

        case 'set_hostel_active':
            $hostelId = positiveId($data['hostel_id'] ?? null);
            $active = filter_var($data['is_active'] ?? null, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

            if (!$hostelId || $active === null || !$hostels->canAccessHostel($hostelId)) {
                staffReply(422, false, 'Invalid hostel change.');
            }

            $hostels->setHostelActive($hostelId, $active);
            staffReply(200, true, $active ? 'Hostel is visible to students again.' : 'Hostel hidden from students.');

        case 'verify_student':
            // For students who never got their email code. Only touches the
            // existing email_verified_at column, nothing else on the student.
            $studentId = positiveId($data['student_id'] ?? null);

            if (!$studentId) {
                staffReply(422, false, 'Invalid student.');
            }

            $stmt = $pdo->prepare(
                'UPDATE students
                 SET email_verified_at = NOW(), otp_hash = NULL, otp_expires_at = NULL, otp_attempts = 0
                 WHERE id = ? AND email_verified_at IS NULL'
            );
            $stmt->execute([$studentId]);

            if ($stmt->rowCount() === 0) {
                staffReply(409, false, 'That student is already verified or doesn\'t exist.');
            }

            staffReply(200, true, 'Student email marked as verified.');
    }

    $shared->handlePost($action, $data);

    staffReply(400, false, 'Unknown action.');

} catch (Throwable $e) {
    error_log('HostelLink admin route error: ' . $e->getMessage());
    staffReply(500, false, 'Something went wrong. Please try again.');
}


function createStaffAccount(StaffAccount $accounts, array $data, int $adminId): void
{
    $role = $data['role'] ?? '';
    $fullName = cleanText($data['full_name'] ?? null, 150);
    $email = cleanText($data['email'] ?? null, 255);
    $phone = cleanText($data['phone'] ?? null, 20, false);
    $password = $data['password'] ?? '';

    if (!in_array($role, STAFF_ROLES, true)) {
        staffReply(422, false, 'Choose whether this is an admin or a hostel manager.');
    }

    if ($fullName === null || !isValidFullName($fullName)) {
        staffReply(422, false, 'Enter a valid full name.');
    }

    if ($email === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        staffReply(422, false, 'Enter a valid email address.');
    }

    if ($phone === null) {
        staffReply(422, false, 'Enter a valid phone number.');
    }

    if ($phone !== '') {
        $phone = (string) preg_replace('/[\s\-()]/', '', $phone);

        if (!preg_match('/^(0\d{9}|\+?233\d{9})$/', $phone)) {
            staffReply(422, false, 'Enter a valid Ghanaian phone number, or leave it empty.');
        }
    }

    if (!is_string($password) || !isStrongPassword($password)) {
        staffReply(422, false, PASSWORD_RULES_MESSAGE);
    }

    // Admins are the only ones who see this, so saying the email is taken is fine here
    if ($accounts->emailInUse($email)) {
        staffReply(409, false, 'A staff account with that email already exists.');
    }

    try {
        $newId = $accounts->create($role, [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'password' => $password
        ], $adminId);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            staffReply(409, false, 'A staff account with that email already exists.');
        }
        throw $e;
    }

    staffReply(201, true, ($role === 'admin' ? 'Admin' : 'Manager') . ' account created.', [
        'id' => $newId,
        'role' => $role
    ]);
}


// Students list with optional search (?q=) and university (?university=)
function listStudents(PDO $pdo): array
{
    $where = ['1 = 1'];
    $params = [];

    $search = $_GET['q'] ?? '';
    if (is_string($search) && trim($search) !== '' && mb_strlen($search) <= 100) {
        $like = '%' . trim($search) . '%';
        $where[] = "(CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR s.email LIKE ?)";
        $params[] = $like;
        $params[] = $like;
    }

    $university = $_GET['university'] ?? '';
    if (in_array($university, ['ashesi', 'acity', 'ug', 'upsa', 'knust'], true)) {
        $where[] = 's.university = ?';
        $params[] = $university;
    }

    $bookingCount = tableExists($pdo, 'booking_requests')
        ? '(SELECT COUNT(*) FROM booking_requests b WHERE b.student_id = s.id)'
        : '0';

    $stmt = $pdo->prepare(
        "SELECT s.id, s.first_name, s.middle_name, s.last_name, s.email, s.phone,
                s.university, s.study_level, s.created_at,
                (s.email_verified_at IS NOT NULL) AS verified,
                {$bookingCount} AS booking_count
         FROM students s
         WHERE " . implode(' AND ', $where) . "
         ORDER BY s.created_at DESC
         LIMIT 300"
    );
    $stmt->execute($params);

    $total = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();

    return ['students' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
}
