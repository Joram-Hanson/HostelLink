-- Synthetic inventory only. Import after both hostel seed files.
USE hostelink_db;

INSERT INTO rooms (room_type_id, room_number)
SELECT rt.id, CONCAT('DEMO-', rt.id, '-', slots.number)
FROM room_types AS rt
CROSS JOIN (SELECT 1 AS number UNION ALL SELECT 2) AS slots
WHERE rt.id BETWEEN 1 AND 75
ORDER BY rt.id, slots.number
ON DUPLICATE KEY UPDATE id = rooms.id;
