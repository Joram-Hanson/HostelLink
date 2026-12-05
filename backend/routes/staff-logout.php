<?php
declare(strict_types=1);

/*
   Logout for admins and hostel managers.
   The dashboards post a form here with the CSRF token, so another site
   can't log someone out with a hidden link.
*/

require_once __DIR__ . '/../middleware/StaffSession.php';
require_once __DIR__ . '/../helpers/Csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

startStaffSession();

// Remember where to send them before the session is wiped
$role = $_SESSION['staff_role'] ?? 'admin';
if (!in_array($role, STAFF_ROLES, true)) {
    $role = 'admin';
}

if (!isset($_SESSION['staff_id'])) {
    // Already logged out (or timed out), just go to the login page
    header('Location: ../../pages/' . $role . '/login.php');
    exit;
}

if (!verifyCsrfToken()) {
    http_response_code(403);
    exit('Security check failed. Go back, refresh the page and try again.');
}

endStaffSession();

header('Location: ../../pages/' . $role . '/login.php?logged_out=1');
exit;
