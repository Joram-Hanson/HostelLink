<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Student.php';
require_once __DIR__ . '/../helpers/Email.php';

class AuthController
{
    private Student $student;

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

        $this->student = new Student($pdo);
    }

    // Register a new student
    public function register(array $data): array
    {
        $firstName  = trim($data['first_name'] ?? '');
        $middleName = trim($data['middle_name'] ?? '');
        $lastName   = trim($data['last_name'] ?? '');
        $university = strtolower(trim($data['university'] ?? ''));
        $studyLevel = strtolower(trim($data['study_level'] ?? ''));
        $phone      = trim($data['phone'] ?? '');
        $email      = strtolower(trim($data['email'] ?? ''));
        $password   = $data['password'] ?? '';

        // Check required fields
        if (
            $firstName === '' ||
            $lastName === '' ||
            $phone === '' ||
            $email === '' ||
            $password === ''
        ) {
            return [
                'success' => false,
                'message' => 'Please complete all required fields.'
            ];
        }
        // Validate Ghanaian phone number
        $normalizedPhone = preg_replace('/[\s()-]/', '', $phone);

        if (!preg_match('/^(0\d{9}|\+?233\d{9})$/', $normalizedPhone)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid Ghanaian phone number.'
            ];
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        // Check university
        if (!isset($this->universityDomains[$university])) {
            return [
                'success' => false,
                'message' => 'Please select a valid university.'
            ];
        }

        // Check university email domain
        $emailDomain = substr(strrchr($email, '@'), 1);

        if ($emailDomain !== $this->universityDomains[$university]) {
            return [
                'success' => false,
                'message' => 'Please use your official university email address.'
            ];
        }

        // Check study level
        if (!in_array($studyLevel, ['undergraduate', 'postgraduate'], true)) {
            return [
                'success' => false,
                'message' => 'Please select a valid study level.'
            ];
        }

        // Validate password strength
        if (
            preg_match_all('/./us', $password) < 8 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password)
        ) {
            return [
                'success' => false,
                'message' => 'Password must contain at least 8 characters, including uppercase, lowercase and a number.'
            ];
        }

        // Check for an existing account
        if ($this->student->findByEmail($email)) {
            return [
                'success' => false,
                'message' => 'An account with this email already exists.'
            ];
        }

        try {

            // Generate a secure six-digit OTP
            $otp = (string) random_int(100000, 999999);

            // Hash the OTP before saving it
            $otpHash = hash('sha256', $otp);

            // OTP expires after 10 minutes
            $otpExpiresAt = date(
                'Y-m-d H:i:s',
                time() + 600
            );

            // Hash the student's password
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Prepare student information
            $studentData = [
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'university' => $university,
                'study_level' => $studyLevel,
                'phone' => $phone,
                'email' => $email,
                'password_hash' => $passwordHash
            ];

            // Save the student account and OTP hash
            $studentId = $this->student->create(
                $studentData,
                $otpHash,
                $otpExpiresAt
            );

            // Prepare the verification email
            $subject = 'Verify Your HostelLink Account';

            $safeName = htmlspecialchars(
                $firstName,
                ENT_QUOTES,
                'UTF-8'
            );

            $message = '
                <div style="font-family: Arial, sans-serif; padding: 20px;">
                    <h2>Welcome to HostelLink!</h2>

                    <p>Hello ' . $safeName . ',</p>

                    <p>
                        Thank you for registering with HostelLink.
                        Please use the verification code below
                        to verify your university email address.
                    </p>

                    <h1 style="
                        letter-spacing: 8px;
                        color: #2563eb;
                    ">' . $otp . '</h1>

                    <p>
                        This code expires in 10 minutes.
                    </p>

                    <p>
                        If you did not create this account,
                        you can ignore this email.
                    </p>

                    <p>Thank you,<br>HostelLink Team</p>
                </div>
            ';

            // Send the OTP to the student's email
            $emailSent = sendEmail(
                $email,
                $firstName . ' ' . $lastName,
                $subject,
                $message
            );

            if (!$emailSent) {
                error_log(
                    'HostelLink: OTP email delivery failed for student ID '
                    . $studentId
                );

                return [
                    'success' => false,
                    'message' => 'Your account was created, but we could not send the verification email. Please do not register again. Email delivery needs to be resolved.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Your account has been created! A six-digit verification code has been sent to your university email.',
                'student_id' => $studentId
            ];

        } catch (PDOException $e) {

            error_log(
                'HostelLink Registration Database Error: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'We could not create your account. Please try again.'
            ];

        } catch (Throwable $e) {

            error_log(
                'HostelLink Registration Error: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Something went wrong during registration. Please try again.'
            ];
        }
    }

    
    // Log in an existing student
    public function login(array $data): array
    {
        $email = strtolower(trim($data['email'] ?? ''));
        $password = $data['password'] ?? '';

        // Check required fields
        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Please enter your email and password.'
            ];
        }

        // Get the IP address making the login request
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        // Check whether this email and IP combination is locked
        if ($this->student->isLoginLocked($email, $ipAddress)) {
            return [
                'success' => false,
                'message' => 'Too many unsuccessful login attempts. Please try again in 15 minutes.'
            ];
        }

        // Find the student account
        $student = $this->student->findByEmail($email);

        // Check whether the account exists
        if (!$student) {

            // Record the unsuccessful attempt
            $this->student->recordFailedLoginAttempt(
                $email,
                $ipAddress
            );

            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        
        // Check email verification
        if ($student['email_verified_at'] === null) {

            // Record the unsuccessful login attempt
            $this->student->recordFailedLoginAttempt(
                $email,
                $ipAddress
            );

            return [
                'success' => false,
                'message' => 'Please verify your email address before logging in.'
            ];
        }

        // Verify the submitted password
        if (!password_verify($password, $student['password_hash'])) {

            // Record the unsuccessful attempt
            $this->student->recordFailedLoginAttempt(
                $email,
                $ipAddress
            );

            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        // Clear unsuccessful attempts after successful authentication
        $this->student->clearLoginAttempts(
            $email,
            $ipAddress
        );

        // Return successful login information
        return [
            'success' => true,
            'message' => 'Login successful.',
            'student_id' => (int) $student['id']
        ];
    }


}
