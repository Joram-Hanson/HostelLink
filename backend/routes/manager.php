<?php
declare(strict_types=1);

/*
   Manager Dashboard API. Hostel managers only.

   GET  manager.php?action=...         read data
   POST manager.php  {"action": ...}   change data (needs the X-CSRF-TOKEN header)

   Everything here is limited to the hostels in manager_hostels for the
   logged-in manager. That list is loaded from the database on every request,
   so if an admin removes a hostel from a manager it takes effect straight away.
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
    $me = loadActiveStaffAccount($pdo, 'manager');

    if ($me === null) {
        staffReply(401, false, 'Please log in as a hostel manager.');
    }

    $accounts = new StaffAccount($pdo);
    $myHostelIds = $accounts->getManagerHostelIds((int) $me['id']);

    $hostels = new HostelManagement($pdo, $myHostelIds);
    $shared = new StaffDashboardController($pdo, $accounts, $hostels, 'manager', $me);

    if ($method === 'GET') {
        $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

        $shared->handleGet($action);

        staffReply(400, false, 'Unknown action.');
    }

    if (!verifyCsrfToken()) {
        staffReply(403, false, 'Security check failed. Refresh the page and try again.');
    }

    $data = readJsonBody();
    $action = is_string($data['action'] ?? null) ? $data['action'] : '';

    $shared->handlePost($action, $data);

    // Admin-only actions like create_staff end up here too
    staffReply(400, false, 'Unknown action.');

} catch (Throwable $e) {
    error_log('HostelLink manager route error: ' . $e->getMessage());
    staffReply(500, false, 'Something went wrong. Please try again.');
}
