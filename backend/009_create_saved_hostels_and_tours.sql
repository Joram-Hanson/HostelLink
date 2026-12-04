USE hostelink_db;

-- Saved hostels and hostel tour requests (Member 3).
-- Import once, after 000-006. Safe to run more than once.
-- (007 is Member 2's booking requests and 008 is Member 4's staff tables.)

-- A student's saved (favourite) hostels. One row per student per hostel.
CREATE TABLE IF NOT EXISTS saved_hostels (
    student_id INT UNSIGNED NOT NULL,
    hostel_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (student_id, hostel_id),
    KEY idx_saved_hostels_hostel (hostel_id),
    CONSTRAINT fk_saved_hostels_student_id
        FOREIGN KEY (student_id) REFERENCES students (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_saved_hostels_hostel_id
        FOREIGN KEY (hostel_id) REFERENCES hostels (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tour requests from the "Tour This Hostel" form on each hostel page.
--
-- preferred_time matches the buttons on the form:
--   morning, afternoon, evening
--
-- status values:
--   pending    sent by the student, waiting for the hostel manager
--   approved   the manager accepted the visit
--   rejected   the manager turned it down
--   cancelled  the student cancelled it
--   completed  the visit happened
-- Students can only create (pending) and cancel. Managers and admins approve
-- or reject from their dashboards.

CREATE TABLE IF NOT EXISTS tour_requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    hostel_id INT UNSIGNED NOT NULL,
    tour_date DATE NOT NULL,
    preferred_time ENUM('morning', 'afternoon', 'evening') NOT NULL,
    message VARCHAR(500) NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled', 'completed')
        NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tour_requests_student (student_id, tour_date),
    KEY idx_tour_requests_hostel_status (hostel_id, status),
    CONSTRAINT fk_tour_requests_student_id
        FOREIGN KEY (student_id) REFERENCES students (id),
    CONSTRAINT fk_tour_requests_hostel_id
        FOREIGN KEY (hostel_id) REFERENCES hostels (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
