<?php
declare(strict_types=1);

class Student
{
    private PDO $db;

    private const MAX_OTP_ATTEMPTS = 5;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Find a student using their email address
    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM students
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
            "SELECT * FROM students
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
                    otp_attempts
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
                    0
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

    // Save a new OTP when resending verification
    public function saveOtp(
        int $studentId,
        string $otpHash,
        string $otpExpiresAt
    ): bool {

        $stmt = $this->db->prepare(
            "UPDATE students
             SET otp_hash = :otp_hash,
                 otp_expires_at = :otp_expires_at,
                 otp_attempts = 0
             WHERE id = :id
             AND email_verified_at IS NULL"
        );

        $stmt->execute([
            'otp_hash' => $otpHash,
            'otp_expires_at' => $otpExpiresAt,
            'id' => $studentId
        ]);

        return $stmt->rowCount() === 1;
    }

    // Verify a student's six-digit OTP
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

        // Stop verification after five incorrect attempts
        if ((int) $student['otp_attempts'] >= self::MAX_OTP_ATTEMPTS) {
            return false;
        }

        // Check whether the OTP has expired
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
                 WHERE id = :id"
            )->execute(['id' => $student['id']]);

            return false;
        }

        // Compare the submitted OTP with the stored hash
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

        // Verify the email and remove the used OTP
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

        // No record means no login restriction
        if (!$record || empty($record['locked_until'])) {
            return false;
        }

        // Check whether the lockout period is still active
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
                    WHEN first_attempt_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                        THEN NULL
                    WHEN failed_attempts + 1 >= 5
                        THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                    ELSE locked_until
                END,

                failed_attempts = CASE
                    WHEN first_attempt_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)
                        THEN 1
                    ELSE failed_attempts + 1
                END,

                first_attempt_at = CASE
                    WHEN first_attempt_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE)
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

}
