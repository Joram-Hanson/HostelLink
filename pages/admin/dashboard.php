<?php
declare(strict_types=1);

require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/middleware/StaffSession.php';

startStaffSession();

// Admins only. Anyone else is sent to a login page or their own dashboard.
$me = requireStaffPage($pdo, 'admin');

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
    <title>Admin Dashboard | HostelLink</title>

    <link rel="stylesheet" href="../../css/student.css">
    <link rel="stylesheet" href="../../css/staff.css">
</head>

<body data-role="admin">

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <a href="../../index.html" class="brand">
                <span class="brand-icon">H</span>
                <span>HostelLink</span>
            </a>

            <div class="sidebar-label">ADMIN MENU</div>

            <nav class="sidebar-nav">
                <button class="nav-link active" data-section="overview"><span>⌂</span> Overview</button>
                <button class="nav-link" data-section="hostels"><span>▥</span> Hostels</button>
                <button class="nav-link" data-section="bookings"><span>▤</span> Booking Requests</button>
                <button class="nav-link" data-section="tours"><span>▦</span> Tour Requests</button>
                <button class="nav-link" data-section="staff"><span>☷</span> Staff Accounts</button>
                <button class="nav-link" data-section="students"><span>◎</span> Students</button>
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
                    <p class="topbar-subtitle">ADMIN PORTAL</p>
                    <h2 id="topbarTitle">Overview</h2>
                </div>

                <div class="staff-info">
                    <div class="staff-avatar"><?= e($initial) ?></div>
                    <div>
                        <p class="staff-name"><?= e($me['full_name']) ?></p>
                        <span>Administrator</span>
                    </div>
                </div>
            </header>


            <!-- OVERVIEW -->
            <section class="dashboard-section active" id="overview" data-title="Overview">

                <div class="welcome-section">
                    <div>
                        <p class="welcome-label">HOSTELLINK ADMIN</p>
                        <h1>Welcome back, <?= e($firstName) ?>!</h1>
                        <p>Here's how the platform is doing today.</p>
                    </div>
                </div>

                <div class="summary-grid four" id="overviewCards">
                    <p class="table-message">Loading...</p>
                </div>

                <div class="content-card">
                    <div class="section-heading">
                        <h2>Recent Booking Requests</h2>
                        <p>The latest requests from students across all hostels.</p>
                    </div>
                    <div id="recentBookings"></div>
                </div>

            </section>


            <!-- HOSTELS -->
            <section class="dashboard-section" id="hostels" data-title="Hostels">

                <div id="hostelListView">
                    <div class="page-heading heading-row">
                        <div>
                            <h1>Hostels</h1>
                            <p>Every hostel on HostelLink. Hidden hostels don't show to students.</p>
                        </div>
                        <button type="button" class="primary-button" id="newHostelButton">+ Add Hostel</button>
                    </div>

                    <div class="content-card" id="newHostelCard" hidden>
                        <h2 class="subsection-title">Add a hostel</h2>
                        <p class="subsection-text">You can add room types and rooms after it's created.</p>
                        <form id="newHostelForm" class="staff-form"></form>
                        <p class="form-message" id="newHostelMessage" role="status"></p>
                    </div>

                    <div class="content-card">
                        <div class="filter-bar">
                            <input type="search" id="hostelSearch" placeholder="Search hostels by name or location">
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
                    <p>Approve or reject requests, then assign a room to approved ones.</p>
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
                            <option value="">All hostels</option>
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
                    <p>Hostel tours students have asked for.</p>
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
                            <option value="">All hostels</option>
                        </select>
                    </div>
                    <p class="form-message" id="tourMessage" role="status"></p>
                    <div class="table-wrap" id="tourTable"></div>
                </div>
            </section>


            <!-- STAFF ACCOUNTS (admin only) -->
            <section class="dashboard-section" id="staff" data-title="Staff Accounts">
                <div class="page-heading heading-row">
                    <div>
                        <h1>Staff Accounts</h1>
                        <p>Create hostel managers and admins, and choose which hostels each manager runs.</p>
                    </div>
                    <button type="button" class="primary-button" id="newStaffButton">+ New Account</button>
                </div>

                <div class="content-card" id="newStaffCard" hidden>
                    <h2 class="subsection-title">Create a staff account</h2>
                    <p class="subsection-text">
                        Set a temporary password and share it with them privately.
                        They can change it under My Account after logging in.
                    </p>

                    <form id="newStaffForm" class="staff-form" autocomplete="off">
                        <div>
                            <label for="staffRole">Account type</label>
                            <select id="staffRole" name="role" required>
                                <option value="manager">Hostel manager</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div>
                            <label for="staffFullName">Full name</label>
                            <input type="text" id="staffFullName" name="full_name" maxlength="150" required>
                        </div>
                        <div>
                            <label for="staffEmail">Email address</label>
                            <input type="email" id="staffEmail" name="email" maxlength="255" required>
                        </div>
                        <div>
                            <label for="staffPhone">Phone number (optional)</label>
                            <input type="tel" id="staffPhone" name="phone" maxlength="20">
                        </div>
                        <div class="full-width">
                            <label for="staffPassword">Temporary password</label>
                            <input type="text" id="staffPassword" name="password" maxlength="72" required>
                            <span class="field-hint">At least 8 characters, with an uppercase letter, a lowercase letter and a number.</span>
                        </div>
                        <div class="full-width form-actions">
                            <button type="submit" class="primary-button">Create Account</button>
                            <button type="button" class="secondary-button" id="cancelStaffButton">Cancel</button>
                        </div>
                    </form>
                    <p class="form-message" id="newStaffMessage" role="status"></p>
                </div>

                <p class="form-message" id="staffMessage" role="status"></p>

                <div class="content-card">
                    <div class="section-heading">
                        <h2>Hostel Managers</h2>
                        <p>A manager only sees the hostels assigned to them.</p>
                    </div>
                    <div class="table-wrap" id="managerTable"></div>
                </div>

                <div class="content-card">
                    <div class="section-heading">
                        <h2>Admins</h2>
                        <p>Admins can see and manage everything.</p>
                    </div>
                    <div class="table-wrap" id="adminTable"></div>
                </div>
            </section>


            <!-- STUDENTS (admin only) -->
            <section class="dashboard-section" id="students" data-title="Students">
                <div class="page-heading">
                    <h1>Students</h1>
                    <p id="studentCount">Registered student accounts.</p>
                </div>

                <div class="content-card">
                    <div class="filter-bar">
                        <input type="search" id="studentSearch" placeholder="Search by name or email" maxlength="100">
                        <select id="studentUniversityFilter" aria-label="Filter by university">
                            <option value="">All universities</option>
                            <option value="ashesi">Ashesi</option>
                            <option value="acity">Academic City</option>
                            <option value="ug">University of Ghana</option>
                            <option value="upsa">UPSA</option>
                            <option value="knust">KNUST</option>
                        </select>
                    </div>
                    <p class="form-message" id="studentMessage" role="status"></p>
                    <div class="table-wrap" id="studentTable"></div>
                </div>
            </section>


            <!-- MY ACCOUNT -->
            <section class="dashboard-section" id="account" data-title="My Account">
                <?php require __DIR__ . '/../../backend/views/staff-account-section.php'; ?>
            </section>


            <footer class="dashboard-footer">
                <p>© 2026 HostelLink. All rights reserved.</p>
                <p>Admin Dashboard</p>
            </footer>

        </main>
    </div>


    <!-- Pop-up for choosing a manager's hostels -->
    <dialog class="staff-dialog" id="assignDialog">
        <form class="dialog-form" id="assignForm" method="dialog">
            <h2>Assign hostels</h2>
            <p id="assignDialogText">Tick the hostels this manager looks after.</p>
            <div class="checkbox-list" id="assignHostelList"></div>
            <p class="form-message" id="assignMessage" role="status"></p>
            <div class="dialog-actions">
                <button type="button" class="secondary-button" data-close-dialog>Cancel</button>
                <button type="submit" class="primary-button">Save</button>
            </div>
        </form>
    </dialog>

    <!-- Pop-up for resetting a staff password -->
    <dialog class="staff-dialog" id="resetDialog">
        <form class="dialog-form" id="resetForm" method="dialog" autocomplete="off">
            <h2>Reset password</h2>
            <p id="resetDialogText">Set a new temporary password.</p>
            <label for="resetPassword">New temporary password</label>
            <input type="text" id="resetPassword" maxlength="72" required>
            <span class="field-hint">At least 8 characters, with an uppercase letter, a lowercase letter and a number.</span>
            <p class="form-message" id="resetMessage" role="status"></p>
            <div class="dialog-actions">
                <button type="button" class="secondary-button" data-close-dialog>Cancel</button>
                <button type="submit" class="primary-button">Reset Password</button>
            </div>
        </form>
    </dialog>

    <?php require __DIR__ . '/../../backend/views/staff-room-dialog.php'; ?>

    <script src="../../js/staff-common.js"></script>
    <script src="../../js/admin.js"></script>
</body>
</html>
