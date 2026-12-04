<?php
// Copy this file to backend/config/mail.php (gitignored) and edit it there.
// The backend loads this file on every login, so it must exist even if you
// never send email. Placeholder values are fine for logging in with the test
// account; real Gmail SMTP details (with an App Password) are only needed to
// test registration and password-reset emails.

return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'your-address@gmail.com',
    'password' => 'your-gmail-app-password',
    'from_email' => 'your-address@gmail.com',
    'from_name' => 'HostelLink',
];
