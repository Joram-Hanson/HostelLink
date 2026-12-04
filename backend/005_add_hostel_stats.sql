USE hostelink_db;

-- Adds building statistics shown on each hostel detail page
-- (Total rooms, Hostel floors, Year built / established).
-- Run once, after 001-004. The values are SYNTHETIC demo data, like the rest
-- of the hostel seed; Charlotte Courts and Columbiana keep the figures that
-- were already on their pages.

ALTER TABLE hostels
    ADD COLUMN total_rooms SMALLINT UNSIGNED NULL AFTER description,
    ADD COLUMN floors TINYINT UNSIGNED NULL AFTER total_rooms,
    ADD COLUMN year_built SMALLINT UNSIGNED NULL AFTER floors;

UPDATE hostels AS h
INNER JOIN (
    -- Ashesi University
    SELECT 'charlotte-courts' AS slug, 55 AS total_rooms, 3 AS floors, 2018 AS year_built
    UNION ALL SELECT 'columbiana', 60, 3, 2017
    UNION ALL SELECT 'dufie-platinum', 48, 4, 2019
    UNION ALL SELECT 'hosanna', 40, 3, 2016
    UNION ALL SELECT 'masere', 36, 2, 2015
    -- UPSA
    UNION ALL SELECT 'ghana-hostels-limited', 220, 5, 2008
    UNION ALL SELECT 'bani-hostel', 90, 4, 2012
    UNION ALL SELECT 'am-main-hostel', 120, 4, 2014
    UNION ALL SELECT 'heavens-gate-hostel', 75, 3, 2016
    UNION ALL SELECT 'green-hostel', 64, 3, 2018
    -- Academic City University
    UNION ALL SELECT 'acity-hostel-a', 80, 3, 2019
    UNION ALL SELECT 'acity-hostel-b', 80, 3, 2020
    UNION ALL SELECT 'xtracity-hostels-and-apartments', 110, 5, 2017
    UNION ALL SELECT 'emmanuel-hostel', 45, 3, 2015
    UNION ALL SELECT 'lin-mart-hostels-and-apartment', 70, 4, 2018
    -- University of Ghana (Legon)
    UNION ALL SELECT 'african-union-hall-pentagon', 350, 4, 2008
    UNION ALL SELECT 'evandy-hostel', 180, 5, 2005
    UNION ALL SELECT 'bani-international-students-hostel', 150, 4, 2010
    UNION ALL SELECT 'james-topp-nelson-yankah-hostel-tf-hostel', 400, 6, 2010
    UNION ALL SELECT 'aseda-hostel-annex', 90, 3, 2013
    -- KNUST
    UNION ALL SELECT 'franco-main-kumasi', 130, 4, 2011
    UNION ALL SELECT 'fordjour-memorial', 60, 3, 2009
    UNION ALL SELECT 'abc-hostel', 85, 4, 2014
    UNION ALL SELECT 'amandah-hostel', 70, 3, 2016
    UNION ALL SELECT 'white-house-hostel', 95, 4, 2012
) AS stats ON stats.slug = h.slug
SET h.total_rooms = stats.total_rooms,
    h.floors = stats.floors,
    h.year_built = stats.year_built;
