<?php
declare(strict_types=1);

/*
   Hostel, room, booking and tour management for the staff dashboards.

   The same class serves admins and managers. The difference is the "scope":
     - admins get null, which means every hostel
     - managers get the list of hostel IDs assigned to them

   Every query that reads or changes a hostel, room, booking or tour goes
   through the scope, so a manager can't reach another hostel's data just by
   changing an ID in the request.

   Bookings come from Member 2's booking_requests table and tours from
   Member 3's tour_requests table. If either table hasn't been imported yet,
   the lists just come back empty instead of crashing.
*/

class HostelManagement
{
    public const UNIVERSITIES = [
        'Ashesi University',
        'Academic City University',
        'UPSA',
        'Kwame Nkrumah University of Science and Technology',
        'University of Ghana (Legon)'
    ];

    public const ROOM_STATUSES = ['available', 'reserved', 'occupied'];

    private PDO $db;
    private ?array $scope;

    public function __construct(PDO $pdo, ?array $hostelIds)
    {
        $this->db = $pdo;
        $this->scope = $hostelIds === null ? null : array_values(array_map('intval', $hostelIds));
    }

    public function isAdminScope(): bool
    {
        return $this->scope === null;
    }

    // Builds "column IN (?, ?)" for the current scope
    private function scopeWhere(string $column): array
    {
        if ($this->scope === null) {
            return ['1 = 1', []];
        }

        if ($this->scope === []) {
            return ['1 = 0', []];
        }

        $marks = implode(', ', array_fill(0, count($this->scope), '?'));

        return ["{$column} IN ({$marks})", $this->scope];
    }

    public function canAccessHostel(int $hostelId): bool
    {
        if ($this->scope !== null) {
            return in_array($hostelId, $this->scope, true);
        }

        $stmt = $this->db->prepare('SELECT 1 FROM hostels WHERE id = ?');
        $stmt->execute([$hostelId]);

        return (bool) $stmt->fetchColumn();
    }

    public function bookingsReady(): bool
    {
        return tableExists($this->db, 'booking_requests');
    }

    public function toursReady(): bool
    {
        return tableExists($this->db, 'tour_requests');
    }


    // ================= Overview numbers =================

    public function stats(): array
    {
        [$where, $params] = $this->scopeWhere('h.id');

        $stmt = $this->db->prepare(
            "SELECT
                COUNT(DISTINCT h.id) AS hostels,
                COUNT(DISTINCT CASE WHEN h.is_active = 1 THEN h.id END) AS active_hostels,
                COUNT(DISTINCT CASE WHEN r.is_active = 1 THEN r.id END) AS rooms,
                COUNT(DISTINCT CASE WHEN r.is_active = 1 AND r.status = 'available' THEN r.id END) AS available_rooms
             FROM hostels h
             LEFT JOIN room_types rt ON rt.hostel_id = h.id AND rt.is_active = 1
             LEFT JOIN rooms r ON r.room_type_id = rt.id
             WHERE {$where}"
        );
        $stmt->execute($params);
        $stats = array_map('intval', $stmt->fetch(PDO::FETCH_ASSOC));

        $stats['pending_bookings'] = 0;
        $stats['approved_bookings'] = 0;
        $stats['pending_tours'] = 0;

        if ($this->bookingsReady()) {
            [$where, $params] = $this->scopeWhere('hostel_id');
            $stmt = $this->db->prepare(
                "SELECT
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status = 'approved'), 0) AS approved
                 FROM booking_requests WHERE {$where}"
            );
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['pending_bookings'] = (int) $row['pending'];
            $stats['approved_bookings'] = (int) $row['approved'];
        }

        if ($this->toursReady()) {
            [$where, $params] = $this->scopeWhere('hostel_id');
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM tour_requests WHERE status = 'pending' AND {$where}"
            );
            $stmt->execute($params);
            $stats['pending_tours'] = (int) $stmt->fetchColumn();
        }

        return $stats;
    }


    // ================= Hostels =================

    public function listHostels(): array
    {
        [$where, $params] = $this->scopeWhere('h.id');

        $stmt = $this->db->prepare(
            "SELECT
                h.id, h.name, h.slug, h.university, h.location, h.is_active,
                COUNT(DISTINCT CASE WHEN r.is_active = 1 THEN r.id END) AS room_count,
                COUNT(DISTINCT CASE WHEN r.is_active = 1 AND r.status = 'available' THEN r.id END) AS available_count,
                MIN(CASE WHEN rt.is_active = 1 THEN rt.price_per_semester END) AS lowest_price
             FROM hostels h
             LEFT JOIN room_types rt ON rt.hostel_id = h.id
             LEFT JOIN rooms r ON r.room_type_id = rt.id AND rt.is_active = 1
             WHERE {$where}
             GROUP BY h.id, h.name, h.slug, h.university, h.location, h.is_active
             ORDER BY h.university, h.name"
        );
        $stmt->execute($params);

        $hostels = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($hostels as &$hostel) {
            $hostel['id'] = (int) $hostel['id'];
            $hostel['is_active'] = (int) $hostel['is_active'];
            $hostel['room_count'] = (int) $hostel['room_count'];
            $hostel['available_count'] = (int) $hostel['available_count'];
        }

        return $hostels;
    }

    // Short list for dropdowns
    public function hostelOptions(): array
    {
        [$where, $params] = $this->scopeWhere('id');

        $stmt = $this->db->prepare(
            "SELECT id, name, university FROM hostels WHERE {$where} ORDER BY name"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // One hostel with its room types and rooms. False if it doesn't exist
    // or isn't in this user's scope.
    public function getHostel(int $hostelId): array|false
    {
        if (!$this->canAccessHostel($hostelId)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT id, name, slug, university, location, description,
                    total_rooms, floors, year_built, is_active
             FROM hostels WHERE id = ?'
        );
        $stmt->execute([$hostelId]);
        $hostel = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$hostel) {
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT id, name, capacity, price_per_semester, is_active
             FROM room_types WHERE hostel_id = ?
             ORDER BY capacity DESC, id'
        );
        $stmt->execute([$hostelId]);
        $hostel['room_types'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Rooms, plus which approved booking (if any) is holding each one
        $bookingColumn = $this->bookingsReady()
            ? "(SELECT b.id FROM booking_requests b
                WHERE b.room_id = r.id AND b.status = 'approved' LIMIT 1)"
            : 'NULL';

        $stmt = $this->db->prepare(
            "SELECT r.id, r.room_type_id, r.room_number, r.status, r.is_active,
                    {$bookingColumn} AS booking_id
             FROM rooms r
             JOIN room_types rt ON rt.id = r.room_type_id
             WHERE rt.hostel_id = ?
             ORDER BY rt.capacity DESC, r.room_number"
        );
        $stmt->execute([$hostelId]);
        $hostel['rooms'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $hostel;
    }

    public function updateHostel(int $hostelId, array $fields): void
    {
        $columns = [];
        $values = [];

        // Only these columns can ever be written from the dashboards
        $allowed = ['name', 'university', 'location', 'description', 'total_rooms', 'floors', 'year_built'];

        foreach ($fields as $column => $value) {
            if (in_array($column, $allowed, true)) {
                $columns[] = "{$column} = ?";
                $values[] = $value;
            }
        }

        if ($columns === []) {
            return;
        }

        $values[] = $hostelId;

        $stmt = $this->db->prepare('UPDATE hostels SET ' . implode(', ', $columns) . ' WHERE id = ?');
        $stmt->execute($values);
    }

    public function createHostel(array $fields): int
    {
        $slug = $this->uniqueSlug($fields['name']);

        $stmt = $this->db->prepare(
            'INSERT INTO hostels (name, slug, university, location, description, total_rooms, floors, year_built)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $fields['name'],
            $slug,
            $fields['university'],
            $fields['location'],
            $fields['description'],
            $fields['total_rooms'],
            $fields['floors'],
            $fields['year_built']
        ]);

        return (int) $this->db->lastInsertId();
    }

    // "Heaven's Gate Hostel" -> "heavens-gate-hostel", with -2, -3... if taken
    private function uniqueSlug(string $name): string
    {
        $base = strtolower($name);
        $base = str_replace("'", '', $base);
        $base = trim((string) preg_replace('/[^a-z0-9]+/', '-', $base), '-');

        if ($base === '') {
            $base = 'hostel';
        }

        $base = substr($base, 0, 140);
        $slug = $base;
        $number = 2;

        $check = $this->db->prepare('SELECT 1 FROM hostels WHERE slug = ?');

        while (true) {
            $check->execute([$slug]);

            if (!$check->fetchColumn()) {
                return $slug;
            }

            $slug = $base . '-' . $number;
            $number++;
        }
    }

    public function setHostelActive(int $hostelId, bool $active): void
    {
        $stmt = $this->db->prepare('UPDATE hostels SET is_active = ? WHERE id = ?');
        $stmt->execute([$active ? 1 : 0, $hostelId]);
    }


    // ================= Room types and rooms =================

    // Returns the hostel ID a room type belongs to, if it's in scope
    public function roomTypeHostel(int $roomTypeId): ?int
    {
        $stmt = $this->db->prepare('SELECT hostel_id FROM room_types WHERE id = ?');
        $stmt->execute([$roomTypeId]);
        $hostelId = $stmt->fetchColumn();

        if ($hostelId === false || !$this->canAccessHostel((int) $hostelId)) {
            return null;
        }

        return (int) $hostelId;
    }

    public function addRoomType(int $hostelId, string $name, int $capacity, string $price): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO room_types (hostel_id, name, capacity, price_per_semester) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$hostelId, $name, $capacity, $price]);

        return (int) $this->db->lastInsertId();
    }

    public function updateRoomType(int $roomTypeId, string $price, bool $active): void
    {
        $stmt = $this->db->prepare(
            'UPDATE room_types SET price_per_semester = ?, is_active = ? WHERE id = ?'
        );
        $stmt->execute([$price, $active ? 1 : 0, $roomTypeId]);
    }

    public function addRoom(int $roomTypeId, string $roomNumber): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO rooms (room_type_id, room_number, status) VALUES (?, ?, 'available')"
        );
        $stmt->execute([$roomTypeId, $roomNumber]);

        return (int) $this->db->lastInsertId();
    }

    // The room, if it belongs to a hostel in scope
    public function findRoom(int $roomId): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.room_type_id, r.room_number, r.status, r.is_active, rt.hostel_id
             FROM rooms r
             JOIN room_types rt ON rt.id = r.room_type_id
             WHERE r.id = ?'
        );
        $stmt->execute([$roomId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$room || !$this->canAccessHostel((int) $room['hostel_id'])) {
            return false;
        }

        return $room;
    }

    // True if an approved booking has been given this room
    public function roomIsAssigned(int $roomId): bool
    {
        if (!$this->bookingsReady()) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT 1 FROM booking_requests WHERE room_id = ? AND status = 'approved' LIMIT 1"
        );
        $stmt->execute([$roomId]);

        return (bool) $stmt->fetchColumn();
    }

    public function updateRoom(int $roomId, string $status, bool $active): void
    {
        $stmt = $this->db->prepare('UPDATE rooms SET status = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$status, $active ? 1 : 0, $roomId]);
    }


    // ================= Booking requests =================

    public function listBookings(?string $status, ?int $hostelId, int $limit = 200): array
    {
        if (!$this->bookingsReady()) {
            return [];
        }

        [$where, $params] = $this->scopeWhere('b.hostel_id');

        if ($status !== null) {
            $where .= ' AND b.status = ?';
            $params[] = $status;
        }

        if ($hostelId !== null) {
            $where .= ' AND b.hostel_id = ?';
            $params[] = $hostelId;
        }

        $stmt = $this->db->prepare(
            "SELECT b.id, b.hostel_id, b.room_type_id, b.room_id, b.semester,
                    b.requested_move_in, b.price_per_semester, b.message, b.status, b.created_at,
                    h.name AS hostel_name, rt.name AS room_type_name, r.room_number,
                    r.status AS room_status,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    s.email AS student_email, s.phone AS student_phone
             FROM booking_requests b
             JOIN hostels h ON h.id = b.hostel_id
             JOIN room_types rt ON rt.id = b.room_type_id
             JOIN students s ON s.id = b.student_id
             LEFT JOIN rooms r ON r.id = b.room_id
             WHERE {$where}
             ORDER BY (b.status = 'pending') DESC, b.created_at DESC, b.id DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recentBookings(int $limit = 5): array
    {
        if (!$this->bookingsReady()) {
            return [];
        }

        [$where, $params] = $this->scopeWhere('b.hostel_id');

        $stmt = $this->db->prepare(
            "SELECT b.id, b.status, b.created_at, h.name AS hostel_name, rt.name AS room_type_name,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name
             FROM booking_requests b
             JOIN hostels h ON h.id = b.hostel_id
             JOIN room_types rt ON rt.id = b.room_type_id
             JOIN students s ON s.id = b.student_id
             WHERE {$where}
             ORDER BY b.created_at DESC, b.id DESC
             LIMIT " . (int) $limit
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Approve or reject a pending request. Returns an error message, or null if it worked.
    // Approving holds a free room of the requested type for the student: the room
    // is marked 'reserved' and saved on the booking, all in one transaction with
    // row locks so two staff can't approve into the same last room.
    public function decideBooking(int $bookingId, string $decision): ?string
    {
        if (!$this->bookingsReady()) {
            return 'Booking requests are not set up yet.';
        }

        [$where, $params] = $this->scopeWhere('hostel_id');

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT id, room_type_id, room_id, status
                 FROM booking_requests
                 WHERE id = ? AND {$where}
                 FOR UPDATE"
            );
            $stmt->execute(array_merge([$bookingId], $params));
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking || $booking['status'] !== 'pending') {
                $this->db->rollBack();
                return 'Only pending requests for your hostels can be approved or rejected.';
            }

            if ($decision === 'approved') {
                $stmt = $this->db->prepare(
                    "SELECT id FROM rooms
                     WHERE room_type_id = ? AND is_active = 1 AND status = 'available'
                     ORDER BY room_number, id
                     LIMIT 1
                     FOR UPDATE"
                );
                $stmt->execute([(int) $booking['room_type_id']]);
                $roomId = $stmt->fetchColumn();

                if ($roomId === false) {
                    $this->db->rollBack();
                    return 'There is no free room of this type left, so this request cannot be approved. ' .
                        'Free up or add a room first, or reject the request.';
                }

                $this->db->prepare("UPDATE rooms SET status = 'reserved' WHERE id = ?")
                    ->execute([(int) $roomId]);

                // active_marker is Member 2's trick for "one live request per
                // room type": it stays 1 while the booking is live
                $this->db->prepare(
                    "UPDATE booking_requests
                     SET status = 'approved', active_marker = 1, room_id = ?
                     WHERE id = ?"
                )->execute([(int) $roomId, $bookingId]);
            } else {
                $this->releaseReservedRoom($booking['room_id']);

                $this->db->prepare(
                    "UPDATE booking_requests
                     SET status = 'rejected', active_marker = NULL, room_id = NULL
                     WHERE id = ?"
                )->execute([$bookingId]);
            }

            $this->db->commit();
            return null;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Put a room that was only being held back to 'available'. A room that is
    // already 'occupied' is left alone. Call inside a transaction.
    private function releaseReservedRoom(mixed $roomId): void
    {
        if ($roomId === null) {
            return;
        }

        $this->db->prepare(
            "UPDATE rooms SET status = 'available' WHERE id = ? AND status = 'reserved'"
        )->execute([(int) $roomId]);
    }

    // Rooms that could be given to an approved booking: free rooms of the same
    // type, plus the room already being held for this booking (listed first)
    public function roomsForBooking(int $bookingId): array|false
    {
        if (!$this->bookingsReady()) {
            return false;
        }

        [$where, $params] = $this->scopeWhere('b.hostel_id');

        $stmt = $this->db->prepare(
            "SELECT r.id, r.room_number, (r.id = b.room_id) AS is_held
             FROM booking_requests b
             JOIN rooms r ON r.room_type_id = b.room_type_id
             WHERE b.id = ? AND {$where}
               AND r.is_active = 1
               AND (r.status = 'available' OR (r.id = b.room_id AND r.status = 'reserved'))
             ORDER BY is_held DESC, r.room_number"
        );
        $stmt->execute(array_merge([$bookingId], $params));

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Confirm the room for an approved booking: the held room, or a different
    // free room (the held one is then released). The chosen room becomes
    // 'occupied'. Transaction with row locks, as above.
    public function assignRoom(int $bookingId, int $roomId): ?string
    {
        if (!$this->bookingsReady()) {
            return 'Booking requests are not set up yet.';
        }

        [$where, $params] = $this->scopeWhere('hostel_id');

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "SELECT id, room_type_id, room_id, status
                 FROM booking_requests
                 WHERE id = ? AND {$where}
                 FOR UPDATE"
            );
            $stmt->execute(array_merge([$bookingId], $params));
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                $this->db->rollBack();
                return 'Booking request not found.';
            }

            if ($booking['status'] !== 'approved') {
                $this->db->rollBack();
                return 'Approve the request before assigning a room.';
            }

            $heldRoomId = $booking['room_id'] !== null ? (int) $booking['room_id'] : null;

            if ($heldRoomId !== null) {
                $stmt = $this->db->prepare('SELECT status FROM rooms WHERE id = ? FOR UPDATE');
                $stmt->execute([$heldRoomId]);

                if ($stmt->fetchColumn() === 'occupied') {
                    $this->db->rollBack();
                    return 'This booking already has a room.';
                }
            }

            $stmt = $this->db->prepare(
                'SELECT id, room_type_id, status, is_active FROM rooms WHERE id = ? FOR UPDATE'
            );
            $stmt->execute([$roomId]);
            $room = $stmt->fetch(PDO::FETCH_ASSOC);

            $isHeldRoom = $heldRoomId !== null && $roomId === $heldRoomId;
            $isFree = $room && ($room['status'] === 'available' ||
                ($isHeldRoom && $room['status'] === 'reserved'));

            if (
                !$room ||
                (int) $room['room_type_id'] !== (int) $booking['room_type_id'] ||
                (int) $room['is_active'] !== 1 ||
                !$isFree
            ) {
                $this->db->rollBack();
                return 'That room is not free for this room type any more.';
            }

            if (!$isHeldRoom) {
                $this->releaseReservedRoom($heldRoomId);
            }

            $this->db->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?")
                ->execute([$roomId]);

            $this->db->prepare('UPDATE booking_requests SET room_id = ? WHERE id = ?')
                ->execute([$roomId, $bookingId]);

            $this->db->commit();
            return null;

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }


    // ================= Tour requests =================

    public function listTours(?string $status, ?int $hostelId): array
    {
        if (!$this->toursReady()) {
            return [];
        }

        [$where, $params] = $this->scopeWhere('t.hostel_id');

        if ($status !== null) {
            $where .= ' AND t.status = ?';
            $params[] = $status;
        }

        if ($hostelId !== null) {
            $where .= ' AND t.hostel_id = ?';
            $params[] = $hostelId;
        }

        // Columns from Member 3's 009_create_saved_hostels_and_tours.sql
        $stmt = $this->db->prepare(
            "SELECT t.id, t.hostel_id, t.tour_date, t.preferred_time, t.message,
                    t.status, t.created_at, h.name AS hostel_name,
                    CONCAT(s.first_name, ' ', s.last_name) AS student_name,
                    s.email AS student_email, s.phone AS student_phone
             FROM tour_requests t
             JOIN hostels h ON h.id = t.hostel_id
             JOIN students s ON s.id = t.student_id
             WHERE {$where}
             ORDER BY (t.status = 'pending') DESC, t.id DESC
             LIMIT 200"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function decideTour(int $tourId, string $decision): ?string
    {
        if (!$this->toursReady()) {
            return 'Tour requests are not set up yet.';
        }

        [$where, $params] = $this->scopeWhere('hostel_id');

        $stmt = $this->db->prepare(
            "UPDATE tour_requests SET status = ?
             WHERE id = ? AND status = 'pending' AND {$where}"
        );
        $stmt->execute(array_merge([$decision, $tourId], $params));

        if ($stmt->rowCount() === 0) {
            return 'Only pending tour requests for your hostels can be approved or rejected.';
        }

        return null;
    }
}
