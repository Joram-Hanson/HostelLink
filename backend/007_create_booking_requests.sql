USE hostelink_db;

CREATE TABLE IF NOT EXISTS booking_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    hostel_id INT UNSIGNED NOT NULL,
    room_type_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NULL,
    semester VARCHAR(60) NOT NULL,
    requested_move_in DATE NOT NULL,
    price_per_semester DECIMAL(10,2) NOT NULL,
    message VARCHAR(500) NULL,
    status ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    active_marker TINYINT UNSIGNED NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bookings_student (student_id, created_at),
    KEY idx_bookings_hostel_status (hostel_id, status),
    UNIQUE KEY uq_student_active_room_request (student_id, room_type_id, semester, active_marker),
    CONSTRAINT fk_booking_student FOREIGN KEY (student_id) REFERENCES students(id),
    CONSTRAINT fk_booking_hostel FOREIGN KEY (hostel_id) REFERENCES hostels(id),
    CONSTRAINT fk_booking_room_type FOREIGN KEY (room_type_id) REFERENCES room_types(id),
    CONSTRAINT fk_booking_room FOREIGN KEY (room_id) REFERENCES rooms(id),
    CONSTRAINT chk_booking_price CHECK (price_per_semester >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Run after migrations 000 through 006.
-- Requires the students, hostels, room_types and rooms tables.
-- active_marker=1 for pending/approved; NULL for cancelled/rejected.
