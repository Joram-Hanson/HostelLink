<?php
declare(strict_types=1);

require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/middleware/StaffSession.php';

startStaffSession();

// Hostel managers only
$me = requireStaffPage($pdo, 'manager');

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$firstName = explode(' ', trim($me['full_name']))[0];
$initial = strtoupper(mb_substr($me['full_name'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
    <title>Manager Dashboard | HostelLink</title>

    <link rel="stylesheet" href="../../css/student.css">
    <link rel="stylesheet" href="../../css/staff.css">
</head>

<body data-role="manager">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <a href="../../index.html" class="brand">
                <span class="brand-icon">H</span>
                <span>HostelLink</span>
            </a>

            <div class="sidebar-label">MANAGER MENU</div>

            <nav class="sidebar-nav">
                <button class="nav-link active" data-section="overview"><span>⌂</span> Overview</button>
                <button class="nav-link" data-section="hostels"><span>▥</span> My Hostels</button>
                <button class="nav-link" data-section="bookings"><span>▤</span> Booking Requests</button>
                <button class="nav-link" data-section="tours"><span>▦</span> Tour Requests</button>
                <button class="nav-link" data-section="account"><span>○</span> My Account</button>
            </nav>

            <div class="sidebar-bottom">
                <a href="../../index.html" class="back-home"><span>←</span> Back to Website</a>

                <form action="../../backend/routes/staff-logout.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <button type="submit" class="logout-link"><span>↪</span> Logout</button>
                </form>
            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <header class="topbar">
                <div>
                    <p class="topbar-subtitle">MANAGER PORTAL</p>
                    <h2 id="topbarTitle">Overview</h2>
                </div>

                <div class="staff-info">
                    <div class="staff-avatar"><?= e($initial) ?></div>
                    <div>
                        <p class="staff-name"><?= e($me['full_name']) ?></p>
                        <span>Hostel Manager</span>
                    </div>
                </div>
            </header>


            <!-- OVERVIEW -->
            <section class="dashboard-section active" id="overview" data-title="Overview">

                <div class="welcome-section">
                    <div>
                        <p class="welcome-label">HOSTELLINK MANAGER</p>
                        <h1>Welcome back, <?= e($firstName) ?>!</h1>
                        <p>Keep track of rooms, booking requests and tours for your hostels.</p>
                    </div>
                </div>

                <div class="notice" id="noHostelsNotice" hidden>
                    You haven't been assigned any hostels yet. Ask a HostelLink admin to assign your hostel to your account.
                </div>

                <div class="summary-grid four" id="overviewCards">
                    <p class="table-message">Loading...</p>
                </div>

                <div class="content-card">
                    <div class="section-heading">
                        <h2>Recent Booking Requests</h2>
                        <p>The latest requests for your hostels.</p>
                    </div>
                    <div id="recentBookings"></div>
                </div>

            </section>


            <!-- MY HOSTELS -->
            <section class="dashboard-section" id="hostels" data-title="My Hostels">

                <div id="hostelListView">
                    <div class="page-heading">
                        <h1>My Hostels</h1>
                        <p>The hostels assigned to you. Open one to update its details, prices and rooms.</p>
                    </div>

                    <div class="content-card">
                        <div class="filter-bar">
                            <input type="search" id="hostelSearch" placeholder="Search your hostels">
                        </div>
                        <div class="table-wrap" id="hostelTable"></div>
                    </div>
                </div>

                <div id="hostelDetailView" hidden></div>

            </section>


            <!-- BOOKING REQUESTS -->
            <section class="dashboard-section" id="bookings" data-title="Booking Requests">
                <div class="page-heading">
                    <h1>Booking Requests</h1>
                    <p>Requests for your hostels. Approve or reject them, then assign a room.</p>
                </div>

                <div class="content-card">
                    <div class="filter-bar">
                        <select id="bookingStatusFilter" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                        <select id="bookingHostelFilter" aria-label="Filter by hostel">
                            <option value="">All my hostels</option>
                        </select>
                    </div>
                    <p class="form-message" id="bookingMessage" role="status"></p>
                    <div class="table-wrap" id="bookingTable"></div>
                </div>
            </section>


            <!-- TOUR REQUESTS -->
            <section class="dashboard-section" id="tours" data-title="Tour Requests">
                <div class="page-heading">
                    <h1>Tour Requests</h1>
                    <p>Students who want to visit your hostels.</p>
                </div>

                <div class="content-card">
                    <div class="filter-bar">
                        <select id="tourStatusFilter" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="completed">Completed</option>
                        </select>
                        <select id="tourHostelFilter" aria-label="Filter by hostel">
                            <option value="">All my hostels</option>
                        </select>
                    </div>
                    <p class="form-message" id="tourMessage" role="status"></p>
                    <div class="table-wrap" id="tourTable"></div>
                </div>
            </section>


            <!-- MY ACCOUNT -->
            <section class="dashboard-section" id="account" data-title="My Account">
                <?php require __DIR__ . '/../../backend/views/staff-account-section.php'; ?>
            </section>


            <footer class="dashboard-footer">
                <p>© 2026 HostelLink. All rights reserved.</p>
                <p>Manager Dashboard</p>
            </footer>

        </main>
    </div>

    <?php require __DIR__ . '/../../backend/views/staff-room-dialog.php'; ?>

    <script src="../../js/staff-common.js"></script>
    <script src="../../js/manager.js"></script>
</body>
</html>
