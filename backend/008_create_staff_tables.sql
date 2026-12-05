USE hostelink_db;

-- Admin and hostel manager accounts (Member 4).
-- Import once, after 000-006 (and 007 if you have the booking requests file).
-- Safe to run more than once.
--
-- There is no public sign up for these accounts. The first admin is created
-- from the command line with backend/scripts/create_admin.php, and after that
-- admins create every other admin or manager from the Admin Dashboard.
--
-- status values:
--   active    can log in
--   inactive  blocked from logging in (also kicked out on their next request)

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin') NOT NULL DEFAULT 'admin',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email),
    CONSTRAINT fk_admins_created_by
        FOREIGN KEY (created_by) REFERENCES admins (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hostel_managers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('manager') NOT NULL DEFAULT 'manager',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_by INT UNSIGNED NULL,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hostel_managers_email (email),
    CONSTRAINT fk_hostel_managers_created_by
        FOREIGN KEY (created_by) REFERENCES admins (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Which hostels each manager looks after. One manager can have many hostels,
-- and a hostel can have more than one manager if needed.
CREATE TABLE IF NOT EXISTS manager_hostels (
    manager_id INT UNSIGNED NOT NULL,
    hostel_id INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (manager_id, hostel_id),
    KEY idx_manager_hostels_hostel (hostel_id),
    CONSTRAINT fk_manager_hostels_manager_id
        FOREIGN KEY (manager_id) REFERENCES hostel_managers (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_manager_hostels_hostel_id
        FOREIGN KEY (hostel_id) REFERENCES hostels (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_manager_hostels_assigned_by
        FOREIGN KEY (assigned_by) REFERENCES admins (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Failed staff logins, kept apart from the student login_attempts table.
-- 5 failed tries within 15 minutes locks that email + role + IP for 15 minutes.
CREATE TABLE IF NOT EXISTS staff_login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager') NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    failed_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    first_attempt_at DATETIME NOT NULL,
    locked_until DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_staff_login_attempts (email, role, ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
