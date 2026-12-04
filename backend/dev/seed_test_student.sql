-- HostelLink: DEVELOPMENT-ONLY test student
-- NEVER import this into a shared or live database: the password is public.
--
-- Adds one student whose email is already verified, so you can log in
-- locally without setting up email sending.
--   Email:    test.student@ashesi.edu.gh
--   Password: Test@1234
--
-- Import after backend/000_create_student_auth_tables.sql. Safe to run twice.

USE hostelink_db;

INSERT IGNORE INTO students (
    first_name, last_name, university, study_level,
    phone, email, password_hash, email_verified_at
) VALUES (
    'Test', 'Student', 'ashesi', 'undergraduate',
    '0241234567', 'test.student@ashesi.edu.gh',
    '$2y$10$PzHl/rjmw4TIxp7IJa33fOAcD4uo/jdirAiBs/LirumPmrDFAZXjW',
    NOW()
);
