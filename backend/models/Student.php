<?php
declare(strict_types=1);

class Student
{
    private PDO $db;

    private const MAX_OTP_ATTEMPTS = 5;
    private const OTP_RESEND_COOLDOWN = 60;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Find a student using their email address
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM students
             WHERE email = :email
             LIMIT 1"
        );

        $stmt->execute([
            'email' => strtolower(trim($email))
        ]);

        return $stmt->fetch();
    }

    // Find a student using their ID
    public function findById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM students
             WHERE id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $id]);

        return $stmt->fetch();
    }

    // Create a student account with an OTP
    public function create(
        array $data,
        string $otpHash,
        string $otpExpiresAt
    ): int {

        $sql = "INSERT INTO students (
                    first_name,
                    middle_name,
                    last_name,
                    university,
                    study_level,
                    phone,
                    email,
                    password_hash,
                    otp_hash,
                    otp_expires_at,
                    otp_attempts,
                    otp_last_sent_at
                ) VALUES (
                    :first_name,
                    :middle_name,
                    :last_name,
                    :university,
                    :study_level,
                    :phone,
                    :email,
                    :password_hash,
                    :otp_hash,
                    :otp_expires_at,
                    0,
                    NOW()
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'first_name' => trim($data['first_name']),
            'middle_name' => !empty($data['middle_name'])
                ? trim($data['middle_name'])
                : null,
            'last_name' => trim($data['last_name']),
            'university' => $data['university'],
            'study_level' => $data['study_level'],
            'phone' => $data['phone'],
            'email' => strtolower(trim($data['email'])),
            'password_hash' => $data['password_hash'],
            'otp_hash' => $otpHash,
            'otp_expires_at' => $otpExpiresAt
        ]);

        return (int) $this->db->lastInsertId();
    }

    // Check whether a student can request another registration OTP
    public function canResendOtp(int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT id
             FROM students
             WHERE id = :id
             AND email_verified_at IS NULL
             AND (
                 otp_last_sent_at IS NULL
                 OR otp_last_sent_at <= DATE_SUB(
                     NOW(),
                     INTERVAL 60 SECOND
                 )
             )
             LIMIT 1"
        );

        $stmt->execute(['id' => $studentId]);

        return (bool) $stmt->fetch();
    }

    // Save a new registration OTP when resending verification
    public function saveOtp(
        int $studentId,
        string $otpHash,
        string $otpExpiresAt
    ): bool {

        $stmt = $this->db->prepare(
            "UPDATE students
             SET otp_hash = :otp_hash,
                 otp_expires_at = :otp_expires_at,
                 otp_attempts = 0,
                 otp_last_sent_at = NOW()
             WHERE id = :id
             AND email_verified_at IS NULL
             AND (
                 otp_last_sent_at IS NULL
                 OR otp_last_sent_at <= DATE_SUB(
                     NOW(),
                     INTERVAL 60 SECOND
                 )
             )"
        );

        $stmt->execute([
            'otp_hash' => $otpHash,
            'otp_expires_at' => $otpExpiresAt,
            'id' => $studentId
        ]);

        return $stmt->rowCount() === 1;
    }

    // Verify a student's registration OTP
    public function verifyOtp(
        string $email,
        string $otp
    ): bool {

        $student = $this->findByEmail($email);

        if (!$student || $student['email_verified_at'] !== null) {
            return false;
        }

        if (
            empty($student['otp_hash']) ||
            empty($student['otp_expires_at'])
        ) {
            return false;
        }

        if ((int) $student['otp_attempts'] >= self::MAX_OTP_ATTEMPTS) {
            return false;
        }

        // Check OTP expiry using database time
        $stmt = $this->db->prepare(
            "SELECT otp_expires_at > NOW() AS otp_valid
             FROM students
             WHERE id = :id"
        );

        $stmt->execute(['id' => $student['id']]);

        $expiry = $stmt->fetch();

        if (!$expiry || !(bool) $expiry['otp_valid']) {

            $this->db->prepare(
                "UPDATE students
                 SET otp_hash = NULL,
                     otp_expires_at = NULL
                 WHERE id = :id
                 AND email_verified_at IS NULL"
            )->execute(['id' => $student['id']]);

            return false;
        }

        // Compare submitted OTP with stored hash
        $submittedHash = hash('sha256', $otp);

        if (!hash_equals($student['otp_hash'], $submittedHash)) {

            $attempts = (int) $student['otp_attempts'] + 1;

            if ($attempts >= self::MAX_OTP_ATTEMPTS) {

                $stmt = $this->db->prepare(
                    "UPDATE students
                     SET otp_attempts = :attempts,
                         otp_hash = NULL,
                         otp_expires_at = NULL
                     WHERE id = :id
                     AND email_verified_at IS NULL"
                );

            } else {

                $stmt = $this->db->prepare(
                    "UPDATE students
                     SET otp_attempts = :attempts
                     WHERE id = :id
                     AND email_verified_at IS NULL"
                );
            }

            $stmt->execute([
                'attempts' => $attempts,
                'id' => $student['id']
            ]);

            return false;
        }

        // Verify email and remove used OTP
        $stmt = $this->db->prepare(
            "UPDATE students
             SET email_verified_at = NOW(),
                 otp_hash = NULL,
                 otp_expires_at = NULL,
                 otp_attempts = 0
             WHERE id = :id
             AND email_verified_at IS NULL"
        );

        $stmt->execute(['id' => $student['id']]);

        return $stmt->rowCount() === 1;
    }

    // =====================================================
    // PASSWORD RESET
    // =====================================================

    // Check whether a student can request a password-reset OTP
    public function canResendPasswordResetOtp(int $studentId): bool
    {
        $stmt = $this->db->prepare(
            "SELECT id
             FROM students
             WHERE id = :id
             AND email_verified_at IS NOT NULL
             AND (
                 password_reset_last_sent_at IS NULL
                 OR password_reset_last_sent_at <= DATE_SUB(
                     NOW(),
                     INTERVAL 60 SECOND
                 )
             )
             LIMIT 1"
        );

        $stmt->execute(['id' => $studentId]);

        return (bool) $stmt->fetch();
    }

    // Save a password-reset OTP
    public function savePasswordResetOtp(
        int $studentId,
        string $otpHash,
        string $otpExpiresAt
    ): bool {

        $stmt = $this->db->prepare(
            "UPDATE students
             SET password_reset_otp_hash = :otp_hash,
                 password_reset_expires_at = :otp_expires_at,
                 password_reset_attempts = 0,
                 password_reset_last_sent_at = NOW()
             WHERE id = :id
             AND email_verified_at IS NOT NULL
             AND (
                 password_reset_last_sent_at IS NULL
                 OR password_reset_last_sent_at <= DATE_SUB(
                     NOW(),
                     INTERVAL 60 SECOND
                 )
             )"
        );

        $stmt->execute([
            'otp_hash' => $otpHash,
            'otp_expires_at' => $otpExpiresAt,
            'id' => $studentId
        ]);

        return $stmt->rowCount() === 1;
    }

    // Reset a student's password using a valid reset OTP
    public function resetPasswordWithOtp(
        string $email,
        string $otp,
        string $newPasswordHash
    ): bool {

        $student = $this->findByEmail($email);

        // Account must exist and have a verified email
        if (
            !$student ||
            $student['email_verified_at'] === null
        ) {
            return false;
        }

        // A reset OTP must exist
        if (
            empty($student['password_reset_otp_hash']) ||
            empty($student['password_reset_expires_at'])
        ) {
            return false;
        }

        // Maximum of five incorrect reset attempts
        if (
            (int) $student['password_reset_attempts']
            >= self::MAX_OTP_ATTEMPTS
        ) {
            return false;
        }

        // Check whether the reset OTP has expired
        $stmt = $this->db->prepare(
            "SELECT password_reset_expires_at > NOW() AS otp_valid
             FROM students
             WHERE id = :id"
        );

        $stmt->execute(['id' => $student['id']]);

        $expiry = $stmt->fetch();

        if (!$expiry || !(bool) $expiry['otp_valid']) {

            $this->db->prepare(
                "UPDATE students
                 SET password_reset_otp_hash = NULL,
                     password_reset_expires_at = NULL,
                     password_reset_attempts = 0
                 WHERE id = :id"
            )->execute(['id' => $student['id']]);

            return false;
        }

        // Hash the submitted reset OTP
        $submittedHash = hash('sha256', $otp);

        // Check whether the OTP matches
        if (!hash_equals(
            $student['password_reset_otp_hash'],
            $submittedHash
        )) {

            $attempts = (int) $student['password_reset_attempts'] + 1;

            if ($attempts >= self::MAX_OTP_ATTEMPTS) {

                $stmt = $this->db->prepare(
                    "UPDATE students
                     SET password_reset_attempts = :attempts,
                         password_reset_otp_hash = NULL,
                         password_reset_expires_at = NULL
                     WHERE id = :id
                     AND password_reset_otp_hash = :old_hash
                     AND password_reset_attempts < 5"
                );

            } else {

                $stmt = $this->db->prepare(
                    "UPDATE students
                     SET password_reset_attempts = :attempts
                     WHERE id = :id
                     AND password_reset_otp_hash = :old_hash
                     AND password_reset_attempts < 5"
                );
            }

            $stmt->execute([
                'attempts' => $attempts,
                'id' => $student['id'],
                'old_hash' => $student['password_reset_otp_hash']
            ]);

            return false;
        }

        // OTP is correct: update password and invalidate reset OTP
        $stmt = $this->db->prepare(
            "UPDATE students
             SET password_hash = :password_hash,
                 password_reset_otp_hash = NULL,
                 password_reset_expires_at = NULL,
                 password_reset_attempts = 0,
                 password_reset_last_sent_at = NULL
             WHERE id = :id
             AND password_reset_otp_hash = :otp_hash
             AND password_reset_expires_at > NOW()
             AND password_reset_attempts < 5"
        );

        $stmt->execute([
            'password_hash' => $newPasswordHash,
            'id' => $student['id'],
            'otp_hash' => $student['password_reset_otp_hash']
        ]);

        return $stmt->rowCount() === 1;
    }

    // =====================================================
    // LOGIN SECURITY
    // =====================================================

    // Check whether a login combination is temporarily locked
    public function isLoginLocked(
        string $email,
        string $ipAddress
    ): bool {

        $stmt = $this->db->prepare(
            "SELECT locked_until
             FROM login_attempts
             WHERE email = :email
             AND ip_address = :ip_address
             LIMIT 1"
        );

        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip_address' => $ipAddress
        ]);

        $record = $stmt->fetch();

        if (!$record || empty($record['locked_until'])) {
            return false;
        }

        return strtotime($record['locked_until']) > time();
    }

    // Record an unsuccessful login attempt
    public function recordFailedLoginAttempt(
        string $email,
        string $ipAddress
    ): void {

        $stmt = $this->db->prepare(
            "INSERT INTO login_attempts (
                email,
                ip_address,
                failed_attempts,
                first_attempt_at,
                locked_until
            ) VALUES (
                :email,
                :ip_address,
                1,
                NOW(),
                NULL
            )
            ON DUPLICATE KEY UPDATE

                locked_until = CASE
                    WHEN first_attempt_at < DATE_SUB(
                        NOW(),
                        INTERVAL 15 MINUTE
                    )
                        THEN NULL
                    WHEN failed_attempts + 1 >= 5
                        THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                    ELSE locked_until
                END,

                failed_attempts = CASE
                    WHEN first_attempt_at < DATE_SUB(
                        NOW(),
                        INTERVAL 15 MINUTE
                    )
                        THEN 1
                    ELSE failed_attempts + 1
                END,

                first_attempt_at = CASE
                    WHEN first_attempt_at < DATE_SUB(
                        NOW(),
                        INTERVAL 15 MINUTE
                    )
                        THEN NOW()
                    ELSE first_attempt_at
                END"
        );

        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip_address' => $ipAddress
        ]);
    }

    // Clear failed login attempts after successful authentication
    public function clearLoginAttempts(
        string $email,
        string $ipAddress
    ): void {

        $stmt = $this->db->prepare(
            "DELETE FROM login_attempts
             WHERE email = :email
             AND ip_address = :ip_address"
        );

        $stmt->execute([
            'email' => strtolower(trim($email)),
            'ip_address' => $ipAddress
        ]);
    }

    // =====================================================
    // STUDENT DASHBOARD
    // =====================================================

    // Get basic student information for the dashboard
    public function getDashboardProfile(int $studentId): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT
                id,
                first_name,
                middle_name,
                last_name,
                university,
                study_level,
                phone,
                email
             FROM students
             WHERE id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $studentId]);

        return $stmt->fetch();
    }

    
    // UPDATE STUDENT PROFILE
    

    // Update the student's personal information
    public function updateProfile(int $studentId, array $data): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE students
            SET first_name = :first_name,
                middle_name = :middle_name,
                last_name = :last_name,
                phone = :phone
            WHERE id = :id"
        );

        return $stmt->execute([
            'first_name' => trim($data['first_name']),
            'middle_name' => trim($data['middle_name']) !== ''
                ? trim($data['middle_name'])
                : null,
            'last_name' => trim($data['last_name']),
            'phone' => trim($data['phone']),
            'id' => $studentId
        ]);
    }


    
    // CHANGE STUDENT PASSWORD
    

    public function changePassword(
        int $studentId,
        string $currentPassword,
        string $newPassword
    ): bool {

        // Retrieve the student's current password hash
        $stmt = $this->db->prepare(
            "SELECT password_hash
             FROM students
             WHERE id = :id
             LIMIT 1"
        );

        $stmt->execute(['id' => $studentId]);

        $student = $stmt->fetch();

        if (!$student) {
            return false;
        }

        // Confirm the current password
        if (!password_verify(
            $currentPassword,
            $student['password_hash']
        )) {
            return false;
        }

        // Hash the new password securely
        $newPasswordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        // Save the new password
        $update = $this->db->prepare(
            "UPDATE students
             SET password_hash = :password_hash
             WHERE id = :id
             AND password_hash = :old_password_hash"
        );

        $update->execute([
            'password_hash' => $newPasswordHash,
            'id' => $studentId,
            'old_password_hash' => $student['password_hash']
        ]);

        return $update->rowCount() === 1;
    }

}
