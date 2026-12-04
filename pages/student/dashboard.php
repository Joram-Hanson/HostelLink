<?php
declare(strict_types=1);


// Load the session management middleware
require_once __DIR__ . '/../../backend/middleware/Session.php';

// Start a secure student session
startSecureSession();

// Check whether the student is logged in and their session is still valid
if (!isStudentSessionValid()) {
    header('Location: ../login.html');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | HostelLink</title>

    <link rel="stylesheet" href="../../css/student.css">
    <link rel="stylesheet" href="../../css/saved-tours.css">
    <script src="../../js/student-saved-tours.js" defer></script>
</head>

<body>

    <div class="dashboard-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <a href="../../index.html" class="brand">
                <span class="brand-icon">H</span>
                <span>HostelLink</span>
            </a>

            <div class="sidebar-label">MENU</div>

            <nav class="sidebar-nav">

                <button class="nav-link active" data-section="overview">
                    <span>⌂</span>
                    Overview
                </button>

                <button class="nav-link" data-section="requests">
                    <span>▤</span>
                    My Requests
                </button>

                <button class="nav-link" data-section="saved">
                    <span>♡</span>
                    Saved Hostels
                </button>

                <button class="nav-link" data-section="tours">
                    <span>▦</span>
                    My Tours
                </button>

                <button class="nav-link" data-section="profile">
                    <span>○</span>
                    My Profile
                </button>

            </nav>

            <div class="sidebar-bottom">

                <a href="../../index.html" class="back-home">
                    <span>←</span>
                    Back to Website
                </a>


                <form action="../../backend/routes/logout.php" method="POST" id="logoutForm">

                <input type="hidden" name="csrf_token" id="logoutCsrfToken">

                <button type="submit" class="logout-link">
                    <span>↪</span>
                    Logout
                </button>

                </form>

            </div>

        </aside>


        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOP BAR -->
            <header class="topbar">

                <div>
                    <p class="topbar-subtitle">STUDENT PORTAL</p>
                    <h2>My Dashboard</h2>
                </div>

                <div class="student-info">
                    <div class="student-avatar" id="studentAvatar">S</div>
                    <div>
                        <p class="student-name" id="headerStudentName">Student</p>
                        <span>My Account</span>
                    </div>
                </div>

            </header>


            <!-- OVERVIEW SECTION -->
            <section class="dashboard-section active" id="overview">

                <div class="welcome-section">
                    <div>
                        <p class="welcome-label">WELCOME TO HOSTELLINK</p>

                        <h1>
                            Welcome back,
                            <span id="welcomeName">Student</span>!
                        </h1>

                        <p>
                            Find your ideal student accommodation
                            and keep track of your hostel activities.
                        </p>
                    </div>
                </div>


                <!-- SUMMARY CARDS -->
                <div class="summary-grid">

                    <div class="summary-card">
                        <div class="summary-icon">▤</div>
                        <p>My Requests</p>
                        <h3>0</h3>
                        <span>Submitted requests</span>
                    </div>

                    <div class="summary-card">
                        <div class="summary-icon">♡</div>
                        <p>Saved Hostels</p>
                        <h3 id="savedHostelCount">0</h3>
                        <span>Your favourite hostels</span>
                    </div>

                    <div class="summary-card">
                        <div class="summary-icon">▦</div>
                        <p>My Tours</p>
                        <h3 id="tourRequestCount">0</h3>
                        <span>Tour requests</span>
                    </div>

                </div>


                <!-- QUICK ACTIONS -->
                <div class="content-card">

                    <div class="section-heading">
                        <div>
                            <h2>Explore HostelLink</h2>
                            <p>What would you like to do today?</p>
                        </div>
                    </div>

                    <div class="quick-actions">

                        <a href="../../index.html" class="action-card">
                            <div class="action-icon">⌕</div>
                            <div>
                                <h3>Find a Hostel</h3>
                                <p>Explore available hostels.</p>
                            </div>
                            <span>→</span>
                        </a>

                        <button class="action-card" data-go="saved">
                            <div class="action-icon">♡</div>
                            <div>
                                <h3>Saved Hostels</h3>
                                <p>View your favourite hostels.</p>
                            </div>
                            <span>→</span>
                        </button>

                        <button class="action-card" data-go="requests">
                            <div class="action-icon">▤</div>
                            <div>
                                <h3>My Requests</h3>
                                <p>Check your hostel requests.</p>
                            </div>
                            <span>→</span>
                        </button>

                    </div>

                </div>


                <!-- RECENT ACTIVITY -->
                <div class="content-card recent-card">

                    <div class="section-heading">
                        <div>
                            <h2>Recent Activity</h2>
                            <p>Your latest HostelLink activities.</p>
                        </div>
                    </div>

                    <div class="empty-state">
                        <div class="empty-icon">▤</div>
                        <h3>No recent activity</h3>
                        <p>
                            Your hostel requests and activities
                            will appear here.
                        </p>
                    </div>

                </div>

            </section>


            <!-- MY REQUESTS -->
            <section class="dashboard-section" id="requests">

                <div class="page-heading">
                    <h1>My Requests</h1>
                    <p>View and keep track of your hostel requests.</p>
                </div>

                <div class="content-card">
                    <div class="empty-state">
                        <div class="empty-icon">▤</div>
                        <h3>No requests yet</h3>
                        <p>
                            When you submit a hostel request,
                            it will appear here.
                        </p>
                        <a href="../../index.html" class="primary-button">
                            Explore Hostels
                        </a>
                    </div>
                </div>

            </section>


            <!-- SAVED HOSTELS -->
            <section class="dashboard-section" id="saved">

                <div class="page-heading">
                    <h1>Saved Hostels</h1>
                    <p>Keep all your favourite hostels in one place.</p>
                </div>

                <div class="content-card" id="savedHostelsList">
                    <div class="empty-state">
                        <div class="empty-icon">♡</div>
                        <h3>No saved hostels</h3>
                        <p>
                            Hostels you save will appear here
                            for easy access.
                        </p>
                        <a href="../../index.html" class="primary-button">
                            Browse Hostels
                        </a>
                    </div>
                </div>

            </section>


            <!-- MY TOURS -->
            <section class="dashboard-section" id="tours">

                <div class="page-heading">
                    <h1>My Tours</h1>
                    <p>View and track your hostel tour requests.</p>
                </div>

                <div class="content-card" id="toursList">
                    <div class="empty-state">
                        <div class="empty-icon">▦</div>
                        <h3>No tour requests</h3>
                        <p>
                            Any hostel tours you request
                            will appear here.
                        </p>
                        <a href="../../index.html" class="primary-button">
                            Explore Hostels
                        </a>
                    </div>
                </div>

            </section>


            
            <section class="dashboard-section" id="profile">

                <div class="page-heading">
                    <h1>My Profile</h1>
                    <p>Manage your personal and university information.</p>
                </div>

                <!-- PROFILE INFORMATION -->
                <div class="content-card profile-card">

                    <div class="profile-avatar" id="profileAvatar">S</div>

                    <h2 id="profileName">Student Account</h2>

                    <p class="profile-description">
                        Your registered account information.
                    </p>

                    <p id="profileMessage" class="form-message" role="status"
                    aria-live="polite"></p>

                    <div class="profile-details">

                        <div class="profile-detail">
                            <span>University</span>
                            <strong id="studentUniversity">Loading...</strong>
                        </div>

                        <div class="profile-detail">
                            <span>Study Level</span>
                            <strong id="studentStudyLevel">Loading...</strong>
                        </div>

                        <div class="profile-detail">
                            <span>Email Address</span>
                            <strong id="studentEmail">Loading...</strong>
                        </div>

                        <div class="profile-detail">
                            <span>Phone Number</span>
                            <strong id="studentPhone">Loading...</strong>
                        </div>

                    </div>

                    <button type="button" class="primary-button"
                            id="editProfileButton">
                        Edit Profile
                    </button>

                </div>


                <!-- EDIT PROFILE FORM -->
                <div class="content-card account-form-card"
                    id="editProfileCard" hidden>

                    <h2>Edit Personal Information</h2>

                    <p>Update your registered personal details.</p>

                    <form id="editProfileForm">

                        <label for="editFirstName">First Name</label>
                        <input type="text" id="editFirstName" required maxlength="100">

                        <label for="editMiddleName">Middle Name</label>
                        <input type="text" id="editMiddleName" maxlength="100">

                        <label for="editLastName">Last Name</label>
                        <input type="text" id="editLastName" required maxlength="100">

                        <label for="editPhone">Phone Number</label>
                        <input type="tel" id="editPhone" required maxlength="20">

                        <div class="form-actions">

                            <button type="submit" class="primary-button"
                                    id="saveProfileButton">
                                Save Changes
                            </button>

                            <button type="button" class="secondary-button"
                                    id="cancelProfileButton">
                                Cancel
                            </button>

                        </div>

                        <p id="editProfileMessage" class="form-message"
                        role="status" aria-live="polite"></p>

                    </form>

                </div>


                <!-- CHANGE PASSWORD -->
                <div class="content-card account-form-card">

                    <h2>Change Password</h2>

                    <p>Keep your HostelLink account secure.</p>

                    <form id="changePasswordForm">

                        <label for="currentPassword">Current Password</label>
                        <input type="password" id="currentPassword"
                            autocomplete="current-password" required>

                        <label for="newPassword">New Password</label>
                        <input type="password" id="newPassword"
                            autocomplete="new-password" required>

                        <label for="confirmNewPassword">Confirm New Password</label>
                        <input type="password" id="confirmNewPassword"
                            autocomplete="new-password" required>

                        <p class="password-hint">
                            At least 8 characters, including uppercase,
                            lowercase and a number.
                        </p>

                        <button type="submit" class="primary-button"
                                id="changePasswordButton">
                            Change Password
                        </button>

                        <p id="passwordMessage" class="form-message"
                        role="status" aria-live="polite"></p>

                    </form>

                </div>

            </section>



            <!-- FOOTER -->
            <footer class="dashboard-footer">
                <p>© 2026 HostelLink. All rights reserved.</p>
                <p>Making student accommodation easier.</p>
            </footer>

        </main>

    </div>


    <script src="../../js/student.js"></script>

</body>
</html>
