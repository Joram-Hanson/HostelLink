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
        $firstName = is_string($data['first_name'] ?? null)
            ? trim($data['first_name']) : '';

        $middleName = is_string($data['middle_name'] ?? null)
            ? trim($data['middle_name']) : '';

        $lastName = is_string($data['last_name'] ?? null)
            ? trim($data['last_name']) : '';

        $university = is_string($data['university'] ?? null)
            ? strtolower(trim($data['university'])) : '';

        $studyLevel = is_string($data['study_level'] ?? null)
            ? strtolower(trim($data['study_level'])) : '';

        $phone = is_string($data['phone'] ?? null)
            ? trim($data['phone']) : '';

        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

        $password = is_string($data['password'] ?? null)
            ? $data['password'] : '';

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

        if (
            !is_string($normalizedPhone) ||
            !preg_match('/^(0\d{9}|\+?233\d{9})$/', $normalizedPhone)
        ) {
            return [
                'success' => false,
                'message' => 'Please enter a valid Ghanaian phone number.'
            ];
        }

        // Store the phone number in a consistent format
        $phone = $normalizedPhone;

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
        if (!in_array(
            $studyLevel,
            ['undergraduate', 'postgraduate'],
            true
        )) {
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

        try {

            // Check for an existing account
            if ($this->student->findByEmail($email)) {
                return [
                    'success' => false,
                    'message' => 'An account with this email already exists.'
                ];
            }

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

            // Send the verification email
            $emailSent = $this->sendVerificationEmail(
                $email,
                $firstName,
                $lastName,
                $otp
            );

            if (!$emailSent) {
                error_log(
                    'HostelLink: OTP email delivery failed for student ID '
                    . $studentId
                );

                return [
                    'success' => false,
                    'message' => 'Your account was created, but we could not send the verification email. Please use the resend verification option.'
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

    // Resend a verification OTP
    public function resendOtp(array $data): array
    {
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

        // Validate email
        if (
            $email === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        try {

            // Find the student account
            $student = $this->student->findByEmail($email);

            // Do not disclose whether an account exists
            if (!$student || $student['email_verified_at'] !== null) {
                return [
                    'success' => false,
                    'message' => 'We could not process your request. Check your email address and make sure your account still needs verification.'
                ];
            }

            // Check the 60-second resend cooldown
            if (!$this->student->canResendOtp((int) $student['id'])) {
                return [
                    'success' => false,
                    'message' => 'Please wait at least 60 seconds before requesting another verification code.'
                ];
            }

            // Generate a new six-digit OTP
            $otp = (string) random_int(100000, 999999);

            // Hash the OTP before saving it
            $otpHash = hash('sha256', $otp);

            // Give the new OTP a fresh 10-minute expiry
            $otpExpiresAt = date(
                'Y-m-d H:i:s',
                time() + 600
            );

            // Save the new OTP and enforce the cooldown in the database
            $saved = $this->student->saveOtp(
                (int) $student['id'],
                $otpHash,
                $otpExpiresAt
            );

            if (!$saved) {
                return [
                    'success' => false,
                    'message' => 'Please wait at least 60 seconds before requesting another verification code.'
                ];
            }

            // Send the new verification email
            $emailSent = $this->sendVerificationEmail(
                $email,
                $student['first_name'],
                $student['last_name'],
                $otp
            );

            if (!$emailSent) {

                error_log(
                    'HostelLink: Resend OTP email delivery failed for student ID '
                    . $student['id']
                );

                return [
                    'success' => false,
                    'message' => 'We could not send your new verification code. Please wait 60 seconds and try again.'
                ];
            }

            return [
                'success' => true,
                'message' => 'A new verification code has been sent to your university email.'
            ];

        } catch (Throwable $e) {

            error_log(
                'HostelLink Resend OTP Error: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'Something went wrong while requesting a new verification code. Please try again.'
            ];
        }
    }

    // Send a verification email for registration or OTP resend
    private function sendVerificationEmail(
        string $email,
        string $firstName,
        string $lastName,
        string $otp
    ): bool {

        $subject = 'Verify Your HostelLink Account';

        $safeName = htmlspecialchars(
            $firstName,
            ENT_QUOTES,
            'UTF-8'
        );

        $message = '
            <div style="font-family: Arial, sans-serif; padding: 20px;">
                <h2>HostelLink Email Verification</h2>

                <p>Hello ' . $safeName . ',</p>

                <p>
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
                    If you did not request this code,
                    you can ignore this email.
                </p>

                <p>Thank you,<br>HostelLink Team</p>
            </div>
        ';

        return sendEmail(
            $email,
            $firstName . ' ' . $lastName,
            $subject,
            $message
        );
    }

    // Log in an existing student
    public function login(array $data): array
    {
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

        $password = is_string($data['password'] ?? null)
            ? $data['password'] : '';

        // Check required fields
        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Please enter your email and password.'
            ];
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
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

        return [
            'success' => true,
            'message' => 'Login successful.',
            'student_id' => (int) $student['id']
        ];
    }
}
