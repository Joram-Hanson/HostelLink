<?php
declare(strict_types=1);

/*

| HostelLink Database Connection

*/

$host = 'localhost';
$dbname = 'hostelink_db';
$username = 'root';
$password = '';

$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        $options
    );

} catch (PDOException $e) {

    error_log('HostelLink Database Error: ' . $e->getMessage());

    http_response_code(500);

    exit('Database connection failed. Please try again later.');
}
