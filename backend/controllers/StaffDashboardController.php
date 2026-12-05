<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/StaffHelpers.php';
require_once __DIR__ . '/../models/StaffAccount.php';
require_once __DIR__ . '/../models/HostelManagement.php';

/*
   Actions that both dashboards have: hostels, rooms, bookings, tours and
   the "My Account" page.

   admin.php and manager.php check who is logged in first, then build
   HostelManagement with the right scope (all hostels for an admin, only
   their assigned hostels for a manager) and pass it in here. So the checks
   below never have to ask "is this a manager?", the scope already limits
   what they can see and change.
*/

class StaffDashboardController
{
    private const BOOKING_STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];
    private const TOUR_STATUSES = ['pending', 'approved', 'rejected', 'cancelled', 'completed'];

    public function __construct(
        private PDO $db,
        private StaffAccount $accounts,
        private HostelManagement $hostels,
        private string $role,
        private array $me
    ) {
    }

    private function isAdmin(): bool
    {
        return $this->role === 'admin';
    }


    // ---------- GET ----------

    // Returns false if the action isn't one of the shared ones
    public function handleGet(string $action): bool
    {
        switch ($action) {
            case 'me':
                staffReply(200, true, 'Account loaded.', ['account' => $this->me]);

            case 'overview':
                staffReply(200, true, 'Overview loaded.', [
                    'stats' => $this->hostels->stats(),
                    'recent_bookings' => $this->hostels->recentBookings(),
                    'bookings_ready' => $this->hostels->bookingsReady(),
                    'tours_ready' => $this->hostels->toursReady()
                ]);

            case 'hostels':
                staffReply(200, true, 'Hostels loaded.', [
                    'hostels' => $this->hostels->listHostels(),
                    'universities' => HostelManagement::UNIVERSITIES
                ]);

            case 'hostel':
                $hostelId = positiveId($_GET['id'] ?? null);
                $hostel = $hostelId ? $this->hostels->getHostel($hostelId) : false;

                if (!$hostel) {
                    staffReply(404, false, 'Hostel not found.');
                }

                staffReply(200, true, 'Hostel loaded.', ['hostel' => $hostel]);

            case 'bookings':
                [$status, $hostelId] = $this->readListFilters(self::BOOKING_STATUSES);

                staffReply(200, true, 'Booking requests loaded.', [
                    'ready' => $this->hostels->bookingsReady(),
                    'bookings' => $this->hostels->listBookings($status, $hostelId),
                    'hostels' => $this->hostels->hostelOptions()
                ]);

            case 'booking_rooms':
                $bookingId = positiveId($_GET['booking_id'] ?? null);
                $rooms = $bookingId ? $this->hostels->roomsForBooking($bookingId) : false;

                if ($rooms === false) {
                    staffReply(404, false, 'Booking request not found.');
                }

                staffReply(200, true, 'Free rooms loaded.', ['rooms' => $rooms]);

            case 'tours':
                [$status, $hostelId] = $this->readListFilters(self::TOUR_STATUSES);

                staffReply(200, true, 'Tour requests loaded.', [
                    'ready' => $this->hostels->toursReady(),
                    'tours' => $this->hostels->listTours($status, $hostelId),
                    'hostels' => $this->hostels->hostelOptions()
                ]);
        }

        return false;
    }

    // ?status=pending&hostel_id=3, both optional
    private function readListFilters(array $allowedStatuses): array
    {
        $status = $_GET['status'] ?? '';
        $status = is_string($status) && in_array($status, $allowedStatuses, true) ? $status : null;

        $hostelId = null;

        if (isset($_GET['hostel_id']) && $_GET['hostel_id'] !== '') {
            $hostelId = positiveId($_GET['hostel_id']);

            // Asking for a hostel outside your scope is treated as an error,
            // not quietly ignored
            if ($hostelId === null || !$this->hostels->canAccessHostel($hostelId)) {
                staffReply(403, false, 'You do not have access to that hostel.');
            }
        }

        return [$status, $hostelId];
    }


    // ---------- POST ----------

    public function handlePost(string $action, array $data): bool
    {
        switch ($action) {
            case 'update_hostel':
                $this->updateHostel($data);

            case 'add_room_type':
                $this->addRoomType($data);

            case 'update_room_type':
                $this->updateRoomType($data);

            case 'add_room':
                $this->addRoom($data);

            case 'update_room':
                $this->updateRoom($data);

            case 'decide_booking':
                $bookingId = positiveId($data['booking_id'] ?? null);
                $decision = $data['decision'] ?? '';

                if (!$bookingId || !in_array($decision, ['approved', 'rejected'], true)) {
                    staffReply(422, false, 'Choose a booking request and approve or reject it.');
                }

                $error = $this->hostels->decideBooking($bookingId, $decision);
                if ($error !== null) {
                    staffReply(409, false, $error);
                }

                staffReply(200, true, $decision === 'approved' ? 'Request approved. A room is now held for this student.' : 'Request rejected.');

            case 'assign_room':
                $bookingId = positiveId($data['booking_id'] ?? null);
                $roomId = positiveId($data['room_id'] ?? null);

                if (!$bookingId || !$roomId) {
                    staffReply(422, false, 'Choose a room to assign.');
                }

                $error = $this->hostels->assignRoom($bookingId, $roomId);
                if ($error !== null) {
                    staffReply(409, false, $error);
                }

                staffReply(200, true, 'Room assigned.');

            case 'decide_tour':
                $tourId = positiveId($data['tour_id'] ?? null);
                $decision = $data['decision'] ?? '';

                if (!$tourId || !in_array($decision, ['approved', 'rejected'], true)) {
                    staffReply(422, false, 'Choose a tour request and approve or reject it.');
                }

                $error = $this->hostels->decideTour($tourId, $decision);
                if ($error !== null) {
                    staffReply(409, false, $error);
                }

                staffReply(200, true, $decision === 'approved' ? 'Tour approved.' : 'Tour rejected.');

            case 'change_password':
                $this->changeOwnPassword($data);
        }

        return false;
    }


    private function updateHostel(array $data): void
    {
        $hostelId = positiveId($data['hostel_id'] ?? null);

        if (!$hostelId || !$this->hostels->canAccessHostel($hostelId)) {
            staffReply(404, false, 'Hostel not found.');
        }

        $fields = $this->readHostelFields($data, $this->isAdmin());
        $this->hostels->updateHostel($hostelId, $fields);

        staffReply(200, true, 'Hostel details saved.', [
            'hostel' => $this->hostels->getHostel($hostelId)
        ]);
    }

    /*
       Checks the hostel form. Managers can edit location, description and
       building stats. Only admins can rename a hostel or move it to another
       university, so those fields are ignored for managers even if sent.
    */
    public function readHostelFields(array $data, bool $includeAdminFields): array
    {
        $fields = [];

        if ($includeAdminFields) {
            $name = cleanText($data['name'] ?? null, 150);
            if ($name === null || mb_strlen($name) < 2) {
                staffReply(422, false, 'Hostel name must be 2 to 150 characters.');
            }

            $university = $data['university'] ?? '';
            if (!in_array($university, HostelManagement::UNIVERSITIES, true)) {
                staffReply(422, false, 'Choose one of the listed universities.');
            }

            $fields['name'] = $name;
            $fields['university'] = $university;
        }

        $location = cleanText($data['location'] ?? null, 255);
        if ($location === null || mb_strlen($location) < 2) {
            staffReply(422, false, 'Location must be 2 to 255 characters.');
        }

        $description = cleanText($data['description'] ?? null, 2000, false);
        if ($description === null) {
            staffReply(422, false, 'Description can be at most 2000 characters.');
        }

        $totalRooms = intInRange($data['total_rooms'] ?? null, 0, 5000, true);
        $floors = intInRange($data['floors'] ?? null, 0, 100, true);
        $yearBuilt = intInRange($data['year_built'] ?? null, 1900, (int) date('Y') + 1, true);

        if ($totalRooms === false || $floors === false || $yearBuilt === false) {
            staffReply(422, false, 'Total rooms, floors and year built must be sensible whole numbers.');
        }

        $fields['location'] = $location;
        $fields['description'] = $description === '' ? null : $description;
        $fields['total_rooms'] = $totalRooms;
        $fields['floors'] = $floors;
        $fields['year_built'] = $yearBuilt;

        return $fields;
    }

    // "5900", "5900.5" or "5900.50"; up to 1,000,000 cedis
    private function readPrice(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (
            !is_string($value) ||
            !preg_match('/^[0-9]{1,7}(\.[0-9]{1,2})?$/', trim($value)) ||
            (float) $value > 1000000
        ) {
            staffReply(422, false, 'Enter a valid price, for example 5900 or 5900.50.');
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function addRoomType(array $data): void
    {
        $hostelId = positiveId($data['hostel_id'] ?? null);

        if (!$hostelId || !$this->hostels->canAccessHostel($hostelId)) {
            staffReply(404, false, 'Hostel not found.');
        }

        // Room types follow the "N-in-1" naming used across the site
        $capacity = intInRange($data['capacity'] ?? null, 1, 6);
        if ($capacity === false || $capacity === null) {
            staffReply(422, false, 'Choose how many students share the room (1 to 6).');
        }

        $price = $this->readPrice($data['price_per_semester'] ?? null);

        try {
            $this->hostels->addRoomType($hostelId, $capacity . '-in-1', $capacity, $price);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                staffReply(409, false, 'This hostel already has a ' . $capacity . '-in-1 room type.');
            }
            throw $e;
        }

        staffReply(201, true, 'Room type added.', ['hostel' => $this->hostels->getHostel($hostelId)]);
    }

    private function updateRoomType(array $data): void
    {
        $roomTypeId = positiveId($data['room_type_id'] ?? null);
        $hostelId = $roomTypeId ? $this->hostels->roomTypeHostel($roomTypeId) : null;

        if ($hostelId === null) {
            staffReply(404, false, 'Room type not found.');
        }

        $price = $this->readPrice($data['price_per_semester'] ?? null);
        $active = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL);

        $this->hostels->updateRoomType($roomTypeId, $price, $active);

        staffReply(200, true, 'Room type saved.', ['hostel' => $this->hostels->getHostel($hostelId)]);
    }

    private function addRoom(array $data): void
    {
        $roomTypeId = positiveId($data['room_type_id'] ?? null);
        $hostelId = $roomTypeId ? $this->hostels->roomTypeHostel($roomTypeId) : null;

        if ($hostelId === null) {
            staffReply(404, false, 'Room type not found.');
        }

        $roomNumber = cleanText($data['room_number'] ?? null, 50);

        if ($roomNumber === null || !preg_match('/^[A-Za-z0-9][A-Za-z0-9 \/-]*$/', $roomNumber)) {
            staffReply(422, false, 'Room numbers can use letters, numbers, spaces, / and - (up to 50).');
        }

        try {
            $this->hostels->addRoom($roomTypeId, $roomNumber);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                staffReply(409, false, 'That room number already exists for this room type.');
            }
            throw $e;
        }

        staffReply(201, true, 'Room added.', ['hostel' => $this->hostels->getHostel($hostelId)]);
    }

    private function updateRoom(array $data): void
    {
        $roomId = positiveId($data['room_id'] ?? null);
        $room = $roomId ? $this->hostels->findRoom($roomId) : false;

        if (!$room) {
            staffReply(404, false, 'Room not found.');
        }

        $status = $data['status'] ?? '';
        if (!in_array($status, HostelManagement::ROOM_STATUSES, true)) {
            staffReply(422, false, 'Room status must be available, reserved or occupied.');
        }

        $active = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOL);

        // Don't let someone free up a room a student has been given
        $changingSomething = $status !== $room['status'] || $active !== ((int) $room['is_active'] === 1);

        if ($changingSomething && $this->hostels->roomIsAssigned($roomId)) {
            staffReply(409, false, 'This room is assigned to an approved booking, so it can\'t be changed here.');
        }

        $this->hostels->updateRoom($roomId, $status, $active);

        staffReply(200, true, 'Room saved.', [
            'hostel' => $this->hostels->getHostel((int) $room['hostel_id'])
        ]);
    }

    private function changeOwnPassword(array $data): void
    {
        $current = $data['current_password'] ?? '';
        $new = $data['new_password'] ?? '';
        $confirm = $data['confirm_password'] ?? '';

        if (!is_string($current) || !is_string($new) || !is_string($confirm) ||
            $current === '' || $new === '' || $confirm === '') {
            staffReply(422, false, 'Please fill in all the password fields.');
        }

        if (!isStrongPassword($new)) {
            staffReply(422, false, PASSWORD_RULES_MESSAGE);
        }

        if ($new !== $confirm) {
            staffReply(422, false, 'The new passwords don\'t match.');
        }

        if ($current === $new) {
            staffReply(422, false, 'Your new password has to be different from the current one.');
        }

        $id = (int) $this->me['id'];

        if (!$this->accounts->checkPassword($this->role, $id, $current)) {
            staffReply(422, false, 'Your current password is incorrect.');
        }

        $this->accounts->setPassword($this->role, $id, $new);

        // Fresh session ID after a password change
        session_regenerate_id(true);

        staffReply(200, true, 'Your password has been changed.');
    }
}
