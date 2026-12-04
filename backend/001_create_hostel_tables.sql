USE hostelink_db;

CREATE TABLE IF NOT EXISTS hostels (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(150) NOT NULL,
    university VARCHAR(150) NOT NULL,
    location VARCHAR(255) NOT NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hostels_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS room_types (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    hostel_id INT UNSIGNED NOT NULL,
    name VARCHAR(50) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    price_per_semester DECIMAL(10, 2) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_room_types_hostel_name (hostel_id, name),
    CONSTRAINT fk_room_types_hostel
        FOREIGN KEY (hostel_id) REFERENCES hostels (id),
    CONSTRAINT chk_room_types_capacity CHECK (capacity > 0),
    CONSTRAINT chk_room_types_price CHECK (price_per_semester >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rooms (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    room_type_id INT UNSIGNED NOT NULL,
    room_number VARCHAR(50) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rooms_type_number (room_type_id, room_number),
    CONSTRAINT fk_rooms_room_type
        FOREIGN KEY (room_type_id) REFERENCES room_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hostel_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    hostel_id INT UNSIGNED NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    alt_text VARCHAR(255) NOT NULL DEFAULT '',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    CONSTRAINT fk_hostel_images_hostel
        FOREIGN KEY (hostel_id) REFERENCES hostels (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS facilities (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_facilities_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hostel_facilities (
    hostel_id INT UNSIGNED NOT NULL,
    facility_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (hostel_id, facility_id),
    CONSTRAINT fk_hostel_facilities_hostel
        FOREIGN KEY (hostel_id) REFERENCES hostels (id),
    CONSTRAINT fk_hostel_facilities_facility
        FOREIGN KEY (facility_id) REFERENCES facilities (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;