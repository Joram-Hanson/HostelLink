<?php
declare(strict_types=1);

require_once __DIR__ . '/../../backend/middleware/Session.php';
startSecureSession();

if (!isStudentSessionValid()) {
    header('Location: ../login.html');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request a Room | HostelLink</title>
    <link rel="stylesheet" href="../../css/booking.css">
</head>
<body>
    <main class="booking-wrap">
        <a class="back" href="dashboard.php">← My dashboard</a>
        <header>
            <span class="eyebrow">HOSTELLINK / BOOKINGS</span>
            <h1>Request a room</h1>
            <p>Choose an available listing and submit your request. A request is not a confirmed booking or payment.</p>
        </header>
        <form id="bookingForm">
            <div class="field">
                <label for="hostel">Hostel</label>
                <select id="hostel" required><option value="">Loading hostels…</option></select>
            </div>
            <div class="field">
                <label for="roomType">Room type</label>
                <select id="roomType" required disabled><option value="">Choose a hostel first</option></select>
            </div>
            <div class="field">
                <label for="semester">Semester</label>
                <select id="semester" required></select>
            </div>
            <div class="field">
                <label for="moveIn">Preferred move-in date</label>
                <input id="moveIn" type="date" required>
            </div>
            <div class="field">
                <label for="message">Note for the hostel (optional)</label>
                <textarea id="message" maxlength="500" rows="3" placeholder="Any relevant room request details"></textarea>
            </div>
            <div class="price">
                <span>Listed semester price</span>
                <strong id="price">—</strong>
            </div>
            <p class="fineprint">Prices are retrieved from the hostel database. Availability and allocation must be confirmed by the hostel manager. No payment is collected here.</p>
            <button id="submitBooking" type="submit" disabled>Submit room request</button>
            <p id="bookingFeedback" aria-live="polite" role="status"></p>
        </form>
    </main>
    <script>
        window.HOSTELLINK_CSRF = <?= json_encode((string) ($_SESSION['csrf_token'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="../../js/booking.js"></script>
</body>
</html>
