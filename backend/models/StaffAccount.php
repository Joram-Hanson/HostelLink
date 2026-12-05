<?php
declare(strict_types=1);

/*
   Admin and hostel manager accounts, their hostel assignments,
   and the staff login lockout.
*/

class StaffAccount
{
    private const MAX_FAILED_LOGINS = 5;
    private const LOCK_MINUTES = 15;

    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    // Admins and managers live in different tables
    private function table(string $role): string
    {
        if ($role === 'admin') {
            return 'admins';
        }

        if ($role === 'manager') {
            return 'hostel_managers';
        }

        throw new InvalidArgumentException('Unknown staff role.');
    }


    // ---------- Looking accounts up ----------

    public function findByEmail(string $role, string $email): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT id, full_name, email, password_hash, role, status
             FROM {$this->table($role)}
             WHERE email = ?
             LIMIT 1"
        );
        $stmt->execute([strtolower(trim($email))]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findById(string $role, int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT id, full_name, email, role, status, created_at, last_login_at
             FROM {$this->table($role)}
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // An email should only belong to one staff account, admin or manager
    public function emailInUse(string $email): bool
    {
        $stmt = $this->db->prepare(
            'SELECT (SELECT COUNT(*) FROM admins WHERE email = ?)
                  + (SELECT COUNT(*) FROM hostel_managers WHERE email = ?)'
        );
        $email = strtolower(trim($email));
        $stmt->execute([$email, $email]);

        return (int) $stmt->fetchColumn() > 0;
    }


    // ---------- Creating and changing accounts ----------

    public function create(string $role, array $data, ?int $createdBy): int
    {
        $hash = password_hash($data['password'], PASSWORD_DEFAULT);

        if ($role === 'manager') {
            $stmt = $this->db->prepare(
                'INSERT INTO hostel_managers (full_name, email, phone, password_hash, created_by)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['full_name'],
                strtolower(trim($data['email'])),
                $data['phone'] !== '' ? $data['phone'] : null,
                $hash,
                $createdBy
            ]);
        } else {
            $stmt = $this->db->prepare(
                'INSERT INTO admins (full_name, email, password_hash, created_by)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['full_name'],
                strtolower(trim($data['email'])),
                $hash,
                $createdBy
            ]);
        }

        return (int) $this->db->lastInsertId();
    }

    public function setStatus(string $role, int $id, string $status): bool
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE {$this->table($role)} SET status = ? WHERE id = ?"
        );
        $stmt->execute([$status, $id]);

        return $stmt->rowCount() > 0 || $this->findById($role, $id) !== false;
    }

    public function setPassword(string $role, int $id, string $newPassword): void
    {
        $stmt = $this->db->prepare(
            "UPDATE {$this->table($role)} SET password_hash = ? WHERE id = ?"
        );
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    }

    public function checkPassword(string $role, int $id, string $password): bool
    {
        $stmt = $this->db->prepare(
            "SELECT password_hash FROM {$this->table($role)} WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $hash = $stmt->fetchColumn();

        return is_string($hash) && password_verify($password, $hash);
    }

    public function markLoggedIn(string $role, int $id, string $password, string $currentHash): void
    {
        // If PHP's default hashing gets stronger later, upgrade the stored hash
        if (password_needs_rehash($currentHash, PASSWORD_DEFAULT)) {
            $this->setPassword($role, $id, $password);
        }

        $stmt = $this->db->prepare(
            "UPDATE {$this->table($role)} SET last_login_at = NOW() WHERE id = ?"
        );
        $stmt->execute([$id]);
    }


    // ---------- Lists for the admin dashboard ----------

    public function listAdmins(): array
    {
        return $this->db->query(
            'SELECT id, full_name, email, status, created_at, last_login_at
             FROM admins
             ORDER BY full_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listManagers(): array
    {
        $managers = $this->db->query(
            'SELECT id, full_name, email, phone, status, created_at, last_login_at
             FROM hostel_managers
             ORDER BY full_name'
        )->fetchAll(PDO::FETCH_ASSOC);

        // Attach each manager's hostels in one extra query
        $rows = $this->db->query(
            'SELECT mh.manager_id, h.id, h.name
             FROM manager_hostels mh
             JOIN hostels h ON h.id = mh.hostel_id
             ORDER BY h.name'
        )->fetchAll(PDO::FETCH_ASSOC);

        $hostelsByManager = [];
        foreach ($rows as $row) {
            $hostelsByManager[(int) $row['manager_id']][] = [
                'id' => (int) $row['id'],
                'name' => $row['name']
            ];
        }

        foreach ($managers as &$manager) {
            $manager['id'] = (int) $manager['id'];
            $manager['hostels'] = $hostelsByManager[$manager['id']] ?? [];
        }

        return $managers;
    }


    // ---------- Manager to hostel assignments ----------

    // The hostel IDs a manager is allowed to touch. This is read from the
    // database on every request, never trusted from the browser.
    public function getManagerHostelIds(int $managerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT hostel_id FROM manager_hostels WHERE manager_id = ? ORDER BY hostel_id'
        );
        $stmt->execute([$managerId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // Replaces a manager's hostel list with the one given
    public function setManagerHostels(int $managerId, array $hostelIds, int $adminId): void
    {
        $this->db->beginTransaction();

        try {
            $delete = $this->db->prepare('DELETE FROM manager_hostels WHERE manager_id = ?');
            $delete->execute([$managerId]);

            $insert = $this->db->prepare(
                'INSERT INTO manager_hostels (manager_id, hostel_id, assigned_by) VALUES (?, ?, ?)'
            );

            foreach ($hostelIds as $hostelId) {
                $insert->execute([$managerId, $hostelId, $adminId]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }


    // ---------- Login lockout ----------

    public function isLoginLocked(string $email, string $role, string $ip): bool
    {
        $stmt = $this->db->prepare(
            'SELECT locked_until FROM staff_login_attempts
             WHERE email = ? AND role = ? AND ip_address = ?
             LIMIT 1'
        );
        $stmt->execute([strtolower(trim($email)), $role, $ip]);

        $lockedUntil = $stmt->fetchColumn();

        return is_string($lockedUntil) && strtotime($lockedUntil) > time();
    }

    public function recordFailedLogin(string $email, string $role, string $ip): void
    {
        // If the first failure was over 15 minutes ago, start counting again.
        // Otherwise add one, and lock once we reach the limit.
        $stmt = $this->db->prepare(
            'INSERT INTO staff_login_attempts
                (email, role, ip_address, failed_attempts, first_attempt_at, locked_until)
             VALUES (?, ?, ?, 1, NOW(), NULL)
             ON DUPLICATE KEY UPDATE
                locked_until = CASE
                    WHEN first_attempt_at < NOW() - INTERVAL ' . self::LOCK_MINUTES . ' MINUTE THEN NULL
                    WHEN failed_attempts + 1 >= ' . self::MAX_FAILED_LOGINS . '
                        THEN NOW() + INTERVAL ' . self::LOCK_MINUTES . ' MINUTE
                    ELSE locked_until
                END,
                failed_attempts = CASE
                    WHEN first_attempt_at < NOW() - INTERVAL ' . self::LOCK_MINUTES . ' MINUTE THEN 1
                    ELSE failed_attempts + 1
                END,
                first_attempt_at = CASE
                    WHEN first_attempt_at < NOW() - INTERVAL ' . self::LOCK_MINUTES . ' MINUTE THEN NOW()
                    ELSE first_attempt_at
                END'
        );
        $stmt->execute([strtolower(trim($email)), $role, $ip]);
    }

    public function clearFailedLogins(string $email, string $role, string $ip): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM staff_login_attempts WHERE email = ? AND role = ? AND ip_address = ?'
        );
        $stmt->execute([strtolower(trim($email)), $role, $ip]);
    }
}
