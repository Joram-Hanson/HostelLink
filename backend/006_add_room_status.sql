USE hostelink_db;

-- Adds a status to every room so the site can show how many rooms of each
-- room type are still free ("2 left" / "Fully booked").
-- Run once, after 000-005. If it stops with "Duplicate column name 'status'",
-- it was already imported and your data is fine.
--
-- Status values (see docs/DATABASE_AND_API.md):
--   available  the room can be booked
--   reserved   held for a student while a booking/request is being processed
--   occupied   taken for the semester
-- Only 'available' rooms count towards available_count in the API.
-- Member 2 (bookings) should move rooms between these values; do not rename
-- them or add new ones without telling the team.

ALTER TABLE rooms
    ADD COLUMN status ENUM('available', 'reserved', 'occupied')
        NOT NULL DEFAULT 'available' AFTER room_number,
    ADD KEY idx_rooms_type_status (room_type_id, status);

-- DEMO DATA ONLY (synthetic, like the rest of the seed).
-- Every room type has two demo rooms from 004 (DEMO-<room_type_id>-1 and -2).
-- So the front end has something to show, this marks:
--   * room types 5, 10, 15, ... 75: both rooms occupied  -> "Fully booked"
--   * room types 3, 6, 9, ...:      room 1 occupied        -> "1 left"
--   * room types 7, 14, 21, ...:    room 2 reserved        -> "1 left"
--     (21, 42 and 63 match both rules above, so they are fully booked too)
-- Each hostel keeps at least one room type with a free room.
-- To reset the demo, run: UPDATE rooms SET status = 'available';

UPDATE rooms
SET status = 'occupied'
WHERE room_number LIKE 'DEMO-%'
  AND room_type_id BETWEEN 1 AND 75
  AND room_type_id % 5 = 0;

UPDATE rooms
SET status = 'occupied'
WHERE room_number = CONCAT('DEMO-', room_type_id, '-1')
  AND room_type_id BETWEEN 1 AND 75
  AND room_type_id % 3 = 0
  AND room_type_id % 5 <> 0;

UPDATE rooms
SET status = 'reserved'
WHERE room_number = CONCAT('DEMO-', room_type_id, '-2')
  AND room_type_id BETWEEN 1 AND 75
  AND room_type_id % 7 = 0
  AND room_type_id % 5 <> 0;
