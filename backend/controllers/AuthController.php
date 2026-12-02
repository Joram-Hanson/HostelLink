<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Student.php';

class AuthController
{
    private Student $studentModel;

    private array $universityDomains = [
        'ashesi' => 'ashesi.edu.gh',
        'acity'  => 'acity.edu.gh',
        'ug'     => 'ug.edu.gh',
        'upsa'   => 'upsa.edu.gh',
        'knust'  => 'knust.edu.gh'
    ];

    public function __construct()
    {
        global $pdo;

        $this->studentModel = new Student($pdo);
    }

    public function register(array $data): array
    {
        $firstName = trim($data['first_name'] ?? '');
        $middleName = trim($data['middle_name'] ?? '');
        $lastName = trim($data['last_name'] ?? '');
        $university = strtolower(trim($data['university'] ?? ''));
        $studyLevel = strtolower(trim($data['study_level'] ?? ''));
        $phone = trim($data['phone'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        if (
            $firstName === '' ||
            $lastName === '' ||
            $phone === '' ||
            $email === '' ||
            $password === ''
        ) {
            return ['success' => false, 'message' => 'Please complete all required fields.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Please enter a valid email address.'];
        }

        if (!isset($this->universityDomains[$university])) {
            return ['success' => false, 'message' => 'Please select a valid university.'];
        }

        $expectedDomain = $this->universityDomains[$university];
        $actualDomain = substr(strrchr($email, '@') ?: '', 1);

        if (strtolower($actualDomain) !== $expectedDomain) {
            return ['success' => false, 'message' => 'Please use your official university email address.'];
        }

        if (!in_array($studyLevel, ['undergraduate', 'postgraduate'], true)) {
            return ['success' => false, 'message' => 'Please select your study level.'];
        }

        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Your password must contain at least 8 characters.'];
        }

        if (!preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)) {
            return ['success' => false, 'message' => 'Your password must include uppercase, lowercase and number characters.'];
        }

        if ($this->studentModel->findByEmail($email)) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        $verificationToken = bin2hex(random_bytes(32));
        $verificationTokenHash = hash('sha256', $verificationToken);

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $this->studentModel->create([
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'university' => $university,
                'study_level' => $studyLevel,
                'phone' => $phone,
                'email' => $email,
                'password_hash' => $passwordHash,
                'verification_token_hash' => $verificationTokenHash,
                'verification_expires_at' => date('Y-m-d H:i:s', time() + 3600)
            ]);

            // Email delivery will be connected in the next step.
            error_log('HostelLink verification token for ' . $email . ': ' . $verificationToken);

            return [
                'success' => true,
                'message' => 'Your account has been created. Email verification setup is the next step.'
            ];

        } catch (PDOException $e) {
            error_log('HostelLink registration error: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Registration could not be completed. Please try again.'
            ];
        }
    }
}
