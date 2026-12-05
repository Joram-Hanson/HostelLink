<?php
declare(strict_types=1);

/*
   Creates the first HostelLink admin account.

   There's no sign up page for staff, so the very first admin is made from
   the command line. After that, admins create other admins and managers
   from the Admin Dashboard.

   Run it from the project folder:
       php backend/scripts/create_admin.php

   (On Windows with XAMPP: C:\xampp\php\php.exe backend\scripts\create_admin.php)
*/

// Never let this run from a browser
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/StaffHelpers.php';
require_once __DIR__ . '/../models/StaffAccount.php';

function ask(string $question): string
{
    echo $question;
    return trim((string) fgets(STDIN));
}

// Reads a password without showing it on screen (where the terminal allows it)
function askHidden(string $question): string
{
    echo $question;

    $canHide = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);

    if ($canHide) {
        shell_exec('stty -echo');
    }

    $value = rtrim((string) fgets(STDIN), "\r\n");

    if ($canHide) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }

    return $value;
}

echo PHP_EOL . "HostelLink - create an admin account" . PHP_EOL . PHP_EOL;

$fullName = ask('Full name: ');
if (!isValidFullName($fullName)) {
    exit("That doesn't look like a valid name." . PHP_EOL);
}

$email = strtolower(ask('Email: '));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    exit('That is not a valid email address.' . PHP_EOL);
}

$password = askHidden('Password: ');
if (!isStrongPassword($password)) {
    exit(PASSWORD_RULES_MESSAGE . PHP_EOL);
}

if (askHidden('Type the password again: ') !== $password) {
    exit("The passwords don't match." . PHP_EOL);
}

try {
    $accounts = new StaffAccount($pdo);

    if ($accounts->emailInUse($email)) {
        exit('A staff account with that email already exists.' . PHP_EOL);
    }

    $id = $accounts->create('admin', [
        'full_name' => $fullName,
        'email' => $email,
        'phone' => '',
        'password' => $password
    ], null);

    echo PHP_EOL . "Admin account #{$id} created for {$email}." . PHP_EOL;
    echo 'Log in at http://localhost/HostelLink/pages/admin/login.php' . PHP_EOL;

} catch (PDOException $e) {
    exit('Could not create the account. Did you import backend/008_create_staff_tables.sql? (' . $e->getMessage() . ')' . PHP_EOL);
}
