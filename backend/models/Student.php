<?php

declare(strict_types=1);

class Student
{
    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    /**
     * Find a student using their email address.
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "SELECT * FROM students WHERE email = :email LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':email' => strtolower(trim($email))
        ]);

        return $stmt->fetch();
    }

    /**
     * Find a student using their ID.
     */
    public function findById(int $id): array|false
    {
        $sql = "SELECT * FROM students WHERE id = :id LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);

        return $stmt->fetch();
    }

    /**
     * Create a new student account.
     */
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO students (
                first_name,
                middle_name,
                last_name,
                university,
                study_level,
                phone,
                email,
                password_hash,
                verification_token_hash,
                verification_expires_at
            ) VALUES (
                :first_name,
                :middle_name,
                :last_name,
                :university,
                :study_level,
                :phone,
                :email,
                :password_hash,
                :verification_token_hash,
                :verification_expires_at
            )
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':first_name' => $data['first_name'],
            ':middle_name' => $data['middle_name'] ?: null,
            ':last_name' => $data['last_name'],
            ':university' => $data['university'],
            ':study_level' => $data['study_level'],
            ':phone' => $data['phone'],
            ':email' => strtolower(trim($data['email'])),
            ':password_hash' => $data['password_hash'],
            ':verification_token_hash' => $data['verification_token_hash'],
            ':verification_expires_at' => $data['verification_expires_at']
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Verify a student's email address.
     */
    public function verifyEmail(string $tokenHash): bool
    {
        $sql = "
            UPDATE students
            SET
                email_verified_at = NOW(),
                verification_token_hash = NULL,
                verification_expires_at = NULL
            WHERE
                verification_token_hash = :token_hash
                AND verification_expires_at > NOW()
                AND email_verified_at IS NULL
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':token_hash' => $tokenHash
        ]);

        return $stmt->rowCount() === 1;
    }
}
