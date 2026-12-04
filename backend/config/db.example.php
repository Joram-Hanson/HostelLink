<?php
declare(strict_types=1);

// Copy this file to backend/config/db.php (gitignored) and edit it there.
// Change the username/password to match your local MySQL (XAMPP default: root, no password).

$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=hostelink_db;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
