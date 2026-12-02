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

    private const OTP_RESEND_COOLDOWN = 60;

    public function __construct()
    {
        global $pdo;

        $this->student = new Student($pdo);
    }

    
    // REGISTRATION
    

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

        $phone = $normalizedPhone;

        // Validate email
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

        // Validate university email domain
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

            // Generate registration OTP
            $otp = (string) random_int(100000, 999999);

            $otpHash = hash('sha256', $otp);

            $otpExpiresAt = date(
                'Y-m-d H:i:s',
                time() + 600
            );

            // Hash password
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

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

            // Create student
            $studentId = $this->student->create(
                $studentData,
                $otpHash,
                $otpExpiresAt
            );

            // Send verification email
            $emailSent = $this->sendVerificationEmail(
                $email,
                $firstName,
                $lastName,
                $otp
            );

            if (!$emailSent) {

                error_log(
                    'HostelLink: Registration OTP email failed for student ID '
                    . $studentId
                );

                return [
                    'success' => false,
                    'message' => 'Your account was created, but we could not send the verification email. Please wait 60 seconds and use the resend verification option.'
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

    // =====================================================
    // REGISTRATION OTP RESEND
    // =====================================================

    public function resendOtp(array $data): array
    {
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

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

            $student = $this->student->findByEmail($email);

            if (!$student || $student['email_verified_at'] !== null) {
                return [
                    'success' => false,
                    'message' => 'We could not process your request. Check your email address and account verification status.'
                ];
            }

            if (!$this->student->canResendOtp((int) $student['id'])) {
                return [
                    'success' => false,
                    'message' => 'Please wait 60 seconds before requesting another verification code.'
                ];
            }

            $otp = (string) random_int(100000, 999999);
            $otpHash = hash('sha256', $otp);

            $otpExpiresAt = date(
                'Y-m-d H:i:s',
                time() + 600
            );

            $saved = $this->student->saveOtp(
                (int) $student['id'],
                $otpHash,
                $otpExpiresAt
            );

            if (!$saved) {
                return [
                    'success' => false,
                    'message' => 'Please wait 60 seconds before requesting another verification code.'
                ];
            }

            $emailSent = $this->sendVerificationEmail(
                $email,
                $student['first_name'],
                $student['last_name'],
                $otp
            );

            if (!$emailSent) {

                error_log(
                    'HostelLink: Resend OTP email failed for student ID '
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
                'message' => 'Something went wrong while requesting a new verification code.'
            ];
        }
    }

    
    // REGISTRATION VERIFICATION EMAIL
    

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

                <h1 style="letter-spacing: 8px; color: #2563eb;">
                    ' . $otp . '
                </h1>

                <p>This code expires in 10 minutes.</p>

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

    
    // PASSWORD RESET: REQUEST OTP
    

    public function forgotPassword(array $data): array
    {
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

        if (
            $email === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        // Use a generic response to avoid revealing account existence.
        $genericResponse = [
            'success' => true,
            'message' => 'If an eligible account exists with that email, a password-reset code will be sent. Please check your inbox.'
        ];

        try {

            $student = $this->student->findByEmail($email);

            // Only verified accounts can reset passwords.
            if (
                !$student ||
                $student['email_verified_at'] === null
            ) {
                return $genericResponse;
            }

            // Enforce the resend cooldown.
            if (!$this->student->canResendPasswordResetOtp(
                (int) $student['id']
            )) {
                return [
                    'success' => false,
                    'message' => 'Please wait at least 60 seconds before requesting another password-reset code.'
                ];
            }

            // Generate a secure six-digit reset OTP.
            $otp = (string) random_int(100000, 999999);

            // Store only its hash.
            $otpHash = hash('sha256', $otp);

            // Expire after 10 minutes.
            $otpExpiresAt = date(
                'Y-m-d H:i:s',
                time() + 600
            );

            $saved = $this->student->savePasswordResetOtp(
                (int) $student['id'],
                $otpHash,
                $otpExpiresAt
            );

            if (!$saved) {
                return [
                    'success' => false,
                    'message' => 'Please wait at least 60 seconds before requesting another password-reset code.'
                ];
            }

            // Send password-reset email.
            $emailSent = $this->sendPasswordResetEmail(
                $email,
                $student['first_name'],
                $otp
            );

            if (!$emailSent) {

                error_log(
                    'HostelLink: Password reset email failed for student ID '
                    . $student['id']
                );

                return [
                    'success' => false,
                    'message' => 'We could not send your password-reset code. Please wait 60 seconds and try again.'
                ];
            }

            return $genericResponse;

        } catch (Throwable $e) {

            error_log(
                'HostelLink Forgot Password Error: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'We could not process your password-reset request. Please try again.'
            ];
        }
    }

    
    // PASSWORD RESET: VERIFY OTP AND CHANGE PASSWORD
    

    public function resetPassword(array $data): array
    {
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

        $otp = is_string($data['otp'] ?? null)
            ? trim($data['otp']) : '';

        $newPassword = is_string($data['new_password'] ?? null)
            ? $data['new_password'] : '';

        $confirmPassword = is_string($data['confirm_password'] ?? null)
            ? $data['confirm_password'] : '';

        // Validate email.
        if (
            $email === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }

        // Validate OTP format.
        if (!preg_match('/^[0-9]{6}$/', $otp)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid six-digit password-reset code.'
            ];
        }

        // Validate password confirmation.
        if (
            $newPassword === '' ||
            $confirmPassword === ''
        ) {
            return [
                'success' => false,
                'message' => 'Please enter and confirm your new password.'
            ];
        }

        if ($newPassword !== $confirmPassword) {
            return [
                'success' => false,
                'message' => 'Your passwords do not match.'
            ];
        }

        // Enforce the same password rules used during registration.
        if (
            preg_match_all('/./us', $newPassword) < 8 ||
            !preg_match('/[A-Z]/', $newPassword) ||
            !preg_match('/[a-z]/', $newPassword) ||
            !preg_match('/[0-9]/', $newPassword)
        ) {
            return [
                'success' => false,
                'message' => 'Your password must contain at least 8 characters, including uppercase, lowercase and a number.'
            ];
        }

        try {

            // Hash the new password before saving.
            $newPasswordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            if ($newPasswordHash === false) {
                return [
                    'success' => false,
                    'message' => 'We could not process your new password. Please try again.'
                ];
            }

            // Student model checks the OTP, expiry and attempts,
            // then updates the password if everything is valid.
            $updated = $this->student->resetPasswordWithOtp(
                $email,
                $otp,
                $newPasswordHash
            );

            if (!$updated) {
                return [
                    'success' => false,
                    'message' => 'The password-reset code is incorrect, expired or no longer valid. Please request a new code if necessary.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Your password has been changed successfully. You can now log in using your new password.'
            ];

        } catch (Throwable $e) {

            error_log(
                'HostelLink Reset Password Error: '
                . $e->getMessage()
            );

            return [
                'success' => false,
                'message' => 'We could not reset your password. Please try again.'
            ];
        }
    }

    
    // PASSWORD RESET EMAIL
    

    private function sendPasswordResetEmail(
        string $email,
        string $firstName,
        string $otp
    ): bool {

        $subject = 'HostelLink Password Reset Code';

        $safeName = htmlspecialchars(
            $firstName,
            ENT_QUOTES,
            'UTF-8'
        );

        $message = '
            <div style="font-family: Arial, sans-serif; padding: 20px;">
                <h2>HostelLink Password Reset</h2>

                <p>Hello ' . $safeName . ',</p>

                <p>
                    We received a request to reset your HostelLink
                    account password.
                </p>

                <p>
                    Use the six-digit code below to reset your password:
                </p>

                <h1 style="letter-spacing: 8px; color: #2563eb;">
                    ' . $otp . '
                </h1>

                <p>
                    This code expires in 10 minutes.
                </p>

                <p>
                    You have a maximum of five attempts to enter
                    the correct code.
                </p>

                <p>
                    If you did not request a password reset,
                    you can safely ignore this email.
                </p>

                <p>Thank you,<br>HostelLink Team</p>
            </div>
        ';

        return sendEmail(
            $email,
            $firstName,
            $subject,
            $message
        );
    }

    
    // LOGIN
    

    public function login(array $data): array
    {
        $email = is_string($data['email'] ?? null)
            ? strtolower(trim($data['email'])) : '';

        $password = is_string($data['password'] ?? null)
            ? $data['password'] : '';

        if ($email === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Please enter your email and password.'
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Invalid email or password.'
            ];
        }

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

        // Check login lockout.
        if ($this->student->isLoginLocked($email, $ipAddress)) {
            return [
                'success' => false,
                'message' => 'Too many unsuccessful login attempts. Please try again in 15 minutes.'
            ];
        }

        $student = $this->student->findByEmail($email);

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

        // Require verified email.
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

        // Verify password.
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

        // Clear failed attempts after successful login.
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
