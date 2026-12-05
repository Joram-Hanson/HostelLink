<?php
declare(strict_types=1);

/*
   Sessions for admins and hostel managers.

   This is separate from the student session in Session.php on purpose.
   It uses its own cookie name, so a student login and a staff login in the
   same browser never share session data, and nothing here touches the
   student functions.
*/

const STAFF_SESSION_NAME = 'HOSTELINK_STAFF';

// Log out after 30 minutes with no activity
const STAFF_IDLE_TIMEOUT = 1800;

// And after 8 hours no matter what, so a session can't live forever
const STAFF_MAX_SESSION_LENGTH = 28800;

const STAFF_ROLES = ['admin', 'manager'];


function startStaffSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    // Only accept session IDs that PHP created itself
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name(STAFF_SESSION_NAME);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax'
    ]);

    session_start();

    // Every staff session gets a CSRF token, even before login,
    // so the login form itself is protected too
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}


// Called right after the password has been checked
function logStaffIn(string $role, array $account): void
{
    // New session ID so an old (possibly stolen) ID is useless
    session_regenerate_id(true);

    $_SESSION = [];
    $_SESSION['staff_id'] = (int) $account['id'];
    $_SESSION['staff_role'] = $role;
    $_SESSION['staff_name'] = $account['full_name'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// Wipes the session and the cookie
function endStaffSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax'
        ]);
    }

    session_destroy();
}


// True if someone with this role is logged in and the session hasn't timed out
function isStaffSessionValid(string $role): bool
{
    if (
        !isset($_SESSION['staff_id'], $_SESSION['staff_role']) ||
        $_SESSION['staff_role'] !== $role
    ) {
        return false;
    }

    $now = time();
    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
    $loginTime = (int) ($_SESSION['login_time'] ?? 0);

    if (
        $now - $lastActivity > STAFF_IDLE_TIMEOUT ||
        $now - $loginTime > STAFF_MAX_SESSION_LENGTH
    ) {
        endStaffSession();
        return false;
    }

    $_SESSION['last_activity'] = $now;

    return true;
}


// Which role is logged in right now, if any (used to send people
// to the right dashboard)
function currentStaffRole(): ?string
{
    $role = $_SESSION['staff_role'] ?? null;

    if (is_string($role) && in_array($role, STAFF_ROLES, true) && isStaffSessionValid($role)) {
        return $role;
    }

    return null;
}


/*
   The session alone isn't enough: an admin might have deactivated this
   account a minute ago. So on every protected request we look the account
   up again and kick the user out if it's gone or inactive.
*/
function loadActiveStaffAccount(PDO $pdo, string $role): ?array
{
    if (!isStaffSessionValid($role)) {
        return null;
    }

    $table = $role === 'admin' ? 'admins' : 'hostel_managers';

    $stmt = $pdo->prepare(
        "SELECT id, full_name, email, role, status, created_at, last_login_at
         FROM {$table}
         WHERE id = ?
         LIMIT 1"
    );
    $stmt->execute([(int) $_SESSION['staff_id']]);

    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account || $account['status'] !== 'active') {
        endStaffSession();
        return null;
    }

    return $account;
}


// For dashboard pages: send the visitor to the right login page if they
// aren't allowed in
function requireStaffPage(PDO $pdo, string $role): array
{
    $account = loadActiveStaffAccount($pdo, $role);

    if ($account !== null) {
        return $account;
    }

    // A manager opening the admin page (or the other way round) goes back
    // to their own dashboard instead of seeing someone else's
    $otherRole = currentStaffRole();

    if ($otherRole !== null) {
        header('Location: ../' . $otherRole . '/dashboard.php');
        exit;
    }

    header('Location: login.php');
    exit;
}
