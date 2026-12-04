-- HostelLink: student authentication tables
-- Creates the `students` and `login_attempts` tables that
-- backend/models/Student.php and backend/controllers/AuthController.php use.
-- No test data: see backend/dev/seed_test_student.sql.
--
-- Import this BEFORE the other numbered SQL files in backend/.
-- Safe to run more than once.

CREATE DATABASE IF NOT EXISTS hostelink_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE hostelink_db;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,

    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    university ENUM('ashesi', 'acity', 'ug', 'upsa', 'knust') NOT NULL,
    study_level ENUM('undergraduate', 'postgraduate') NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,

    -- Registration email verification (OTP stored as SHA-256 hex)
    email_verified_at DATETIME NULL,
    otp_hash CHAR(64) NULL,
    otp_expires_at DATETIME NULL,
    otp_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    otp_last_sent_at DATETIME NULL,

    -- Password reset (OTP stored as SHA-256 hex)
    password_reset_otp_hash CHAR(64) NULL,
    password_reset_expires_at DATETIME NULL,
    password_reset_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    password_reset_last_sent_at DATETIME NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_students_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per (email, IP address); the ON DUPLICATE KEY UPDATE
-- in recordFailedLoginAttempt() relies on this unique key.
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    failed_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    first_attempt_at DATETIME NOT NULL,
    locked_until DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_login_attempts_email_ip (email, ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
