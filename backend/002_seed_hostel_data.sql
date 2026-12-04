-- ONE-TIME SEED: Import this file once per hostelink_db database.
-- Run 001_create_hostel_tables.sql first.
-- Before importing, check that hostels, room_types, and hostel_images are empty.
-- If this seed was already imported successfully, skip this file.
-- Re-importing can cause duplicate-key errors because the seed uses fixed IDs.
-- If an import fails or any of these tables already contains data, check the
-- database state before retrying.

USE hostelink_db;

START TRANSACTION;

INSERT INTO hostels (id, name, slug, university, location)
VALUES
    (1, 'Charlotte Courts', 'charlotte-courts', 'Ashesi University', 'Berekuso, Eastern Region'),
    (2, 'Columbiana', 'columbiana', 'Ashesi University', 'Berekuso, Eastern Region'),
    (3, 'Dufie Platinum', 'dufie-platinum', 'Ashesi University', 'Berekuso, Eastern Region'),
    (4, 'Hosanna', 'hosanna', 'Ashesi University', 'Berekuso, Eastern Region'),
    (5, 'Masere', 'masere', 'Ashesi University', 'Berekuso, Eastern Region');

INSERT INTO room_types (id, hostel_id, name, capacity, price_per_semester)
VALUES
    (1,  1, '3-in-1', 3, 5900.00),
    (2,  1, '2-in-1', 2, 6800.00),
    (3,  1, '1-in-1', 1, 8300.00),
    (4,  2, '3-in-1', 3, 5900.00),
    (5,  2, '2-in-1', 2, 6900.00),
    (6,  2, '1-in-1', 1, 7500.00),
    (7,  3, '3-in-1', 3, 6100.00),
    (8,  3, '2-in-1', 2, 7400.00),
    (9,  3, '1-in-1', 1, 9300.00),
    (10, 4, '3-in-1', 3, 6300.00),
    (11, 4, '2-in-1', 2, 7500.00),
    (12, 4, '1-in-1', 1, 9500.00),
    (13, 5, '3-in-1', 3, 6100.00),
    (14, 5, '2-in-1', 2, 7400.00),
    (15, 5, '1-in-1', 1, 9300.00);

INSERT INTO hostel_images (hostel_id, image_path, alt_text, sort_order)
VALUES
    (1, 'assets/images/ashesi/Charlotte Courts.jpeg', 'Charlotte Courts', 0),
    (2, 'assets/images/ashesi/Columbiana Hostel.jpeg', 'Columbiana', 0),
    (3, 'assets/images/ashesi/Dufie Platinum.jpeg', 'Dufie Platinum', 0),
    (4, 'assets/images/ashesi/Hosanna Hostel.jpeg', 'Hosanna', 0),
    (5, 'assets/images/ashesi/masere.jpeg', 'Masere', 0);

COMMIT;
