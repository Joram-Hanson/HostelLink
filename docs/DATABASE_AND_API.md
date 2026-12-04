# HostelLink database and API guide

For Members 2-4. This covers the tables that already exist, the IDs you can rely on, the hostel APIs with real responses, and the rules for adding your own tables. All hostel data is **synthetic demo data**.

## 1. Setting up the database

Import these files **once each, in this order** (phpMyAdmin Import tab, or `mysql -u root -p < file.sql`):

| # | File | What it does |
|---|------|--------------|
| 1 | `backend/000_create_student_auth_tables.sql` | Creates the `hostelink_db` database, `students` and `login_attempts` |
| 2 | `backend/001_create_hostel_tables.sql` | Creates `hostels`, `room_types`, `rooms`, `hostel_images`, `facilities`, `hostel_facilities` |
| 3 | `backend/002_seed_hostel_data.sql` | Seeds the 5 Ashesi hostels (IDs 1-5) |
| 4 | `backend/003_seed_remaining_hostels.sql` | Seeds the other 20 hostels (IDs 6-25) |
| 5 | `backend/004_seed_demo_rooms.sql` | Adds 2 demo rooms per room type (`DEMO-<room_type_id>-1` and `-2`) |
| 6 | `backend/005_add_hostel_stats.sql` | Adds `total_rooms`, `floors`, `year_built` to `hostels` |
| 7 | `backend/006_add_room_status.sql` | Adds `rooms.status` and marks some demo rooms occupied/reserved |
| - | `backend/dev/seed_test_student.sql` | Optional, local only: verified student `test.student@ashesi.edu.gh` / `Test@1234` |

An error like `Duplicate entry '1' for key 'PRIMARY'` or `Duplicate column name ...` means that file was already imported; move on. To start clean, `DROP DATABASE hostelink_db;` and import from `000` again.

Then copy `backend/config/db.example.php` to `db.php` and `mail.example.php` to `mail.php` (both gitignored).

**The API needs `006`.** If you pull this change and skip `006`, every hostel API call returns a 500 error (so listing and detail pages can't load prices), because the API reads `rooms.status`.

## 2. Tables and relationships

```
students (id INT UNSIGNED)                      login_attempts (by email + IP, no FK)

hostels (id) 1 ──< room_types (hostel_id) 1 ──< rooms (room_type_id)
   │
   ├──< hostel_images (hostel_id)
   └──< hostel_facilities (hostel_id) >── facilities (id)
```

| Table | Key columns | Notes |
|-------|-------------|-------|
| `students` | `id INT UNSIGNED`, `email` (unique), `university` ENUM(`ashesi`,`acity`,`ug`,`upsa`,`knust`) | Owned by auth. Read it, don't change its columns. |
| `login_attempts` | `email`, `ip_address` | Login lockout. Not for other features. |
| `hostels` | `id INT UNSIGNED`, `slug` (unique), `university`, `location`, `description`, `total_rooms`, `floors`, `year_built`, `is_active` | `university` holds the full display name (see below), not the student code. |
| `room_types` | `id INT UNSIGNED`, `hostel_id`, `name` (`1-in-1`/`2-in-1`/`3-in-1`), `capacity`, `price_per_semester DECIMAL(10,2)`, `is_active` | Unique per (`hostel_id`, `name`). |
| `rooms` | `id INT UNSIGNED`, `room_type_id`, `room_number`, `status`, `is_active` | One row per physical room. Unique per (`room_type_id`, `room_number`). |
| `hostel_images` | `hostel_id`, `image_path`, `alt_text`, `sort_order` | One image per hostel so far. Paths are relative to the site root. |
| `facilities`, `hostel_facilities` | | Empty for now (facilities are still "to be confirmed"). |

All tables are InnoDB, utf8mb4, and every `id` and foreign key is `INT UNSIGNED`. A new column that points at `students.id` **must** be `INT UNSIGNED` too, or MySQL refuses the foreign key.

`hostels.university` values (use these exactly in the `university` filter):
`Ashesi University`, `Academic City University`, `UPSA`, `Kwame Nkrumah University of Science and Technology`, `University of Ghana (Legon)`.
Student accounts use short codes instead: `ashesi`, `acity`, `upsa`, `knust`, `ug`.

## 3. Stable IDs

Hostel and room type IDs are fixed by the seed files, so you can hard-code them in test data. Room types are always in the order 3-in-1 / 2-in-1 / 1-in-1.

| Hostel ID | Name | Slug | University | Room type IDs (3-in-1 / 2-in-1 / 1-in-1) |
|---|---|---|---|---|
| 1 | Charlotte Courts | `charlotte-courts` | Ashesi University | 1 / 2 / 3 |
| 2 | Columbiana | `columbiana` | Ashesi University | 4 / 5 / 6 |
| 3 | Dufie Platinum | `dufie-platinum` | Ashesi University | 7 / 8 / 9 |
| 4 | Hosanna | `hosanna` | Ashesi University | 10 / 11 / 12 |
| 5 | Masere | `masere` | Ashesi University | 13 / 14 / 15 |
| 6 | Ghana Hostels Limited | `ghana-hostels-limited` | UPSA | 16 / 17 / 18 |
| 7 | Bani Hostel | `bani-hostel` | UPSA | 19 / 20 / 21 |
| 8 | Am Main Hostel | `am-main-hostel` | UPSA | 22 / 23 / 24 |
| 9 | Heaven's Gate Hostel | `heavens-gate-hostel` | UPSA | 25 / 26 / 27 |
| 10 | Green Hostel | `green-hostel` | UPSA | 28 / 29 / 30 |
| 11 | ACity Hostel A | `acity-hostel-a` | Academic City University | 31 / 32 / 33 |
| 12 | ACity Hostel B | `acity-hostel-b` | Academic City University | 34 / 35 / 36 |
| 13 | Xtracity Hostels and Apartments | `xtracity-hostels-and-apartments` | Academic City University | 37 / 38 / 39 |
| 14 | Emmanuel Hostel | `emmanuel-hostel` | Academic City University | 40 / 41 / 42 |
| 15 | Lin-Mart Hostels and Apartment | `lin-mart-hostels-and-apartment` | Academic City University | 43 / 44 / 45 |
| 16 | African Union Hall (Pentagon) | `african-union-hall-pentagon` | University of Ghana (Legon) | 46 / 47 / 48 |
| 17 | Evandy Hostel | `evandy-hostel` | University of Ghana (Legon) | 49 / 50 / 51 |
| 18 | Bani International Students Hostel | `bani-international-students-hostel` | University of Ghana (Legon) | 52 / 53 / 54 |
| 19 | James Topp Nelson Yankah Hostel (TF Hostel) | `james-topp-nelson-yankah-hostel-tf-hostel` | University of Ghana (Legon) | 55 / 56 / 57 |
| 20 | Aseda Hostel Annex | `aseda-hostel-annex` | University of Ghana (Legon) | 58 / 59 / 60 |
| 21 | Franco Main Kumasi | `franco-main-kumasi` | KNUST ¹ | 61 / 62 / 63 |
| 22 | Fordjour Memorial | `fordjour-memorial` | KNUST ¹ | 64 / 65 / 66 |
| 23 | ABC Hostel | `abc-hostel` | KNUST ¹ | 67 / 68 / 69 |
| 24 | Amandah Hostel | `amandah-hostel` | KNUST ¹ | 70 / 71 / 72 |
| 25 | White House Hostel | `white-house-hostel` | KNUST ¹ | 73 / 74 / 75 |

¹ Kwame Nkrumah University of Science and Technology.

**Room IDs are not fixed.** They are auto-increment. To find a room, use its `room_number`, which is `DEMO-<room_type_id>-1` or `DEMO-<room_type_id>-2` for every demo room, e.g.

```sql
SELECT id FROM rooms WHERE room_number = 'DEMO-5-1';
```

## 4. Room status and availability

`rooms.status` is one of:

| Status | Meaning |
|--------|---------|
| `available` | Free. Counts towards `available_count`. This is the default for new rooms. |
| `reserved` | Held for a student while a booking or request is being processed. |
| `occupied` | Taken for the semester. |

A room is counted only when `is_active = 1`. The API turns this into two numbers per room type:

- `room_count`: active rooms of that type.
- `available_count`: active rooms of that type with status `available`.

On the hostel detail pages, each room button shows "N rooms left", or "Fully booked" (button disabled) when `available_count` is 0. If a room type has no rooms entered (`room_count` 0), no badge is shown and it can still be selected.

Availability is per **room**, not per bed: a 3-in-1 room counts as one room.

Demo data from `006`: room types 5, 10, 15 ... 75 are fully booked; types divisible by 3 have room 1 occupied; types divisible by 7 have room 2 reserved (so 21, 42 and 63 are also fully booked). Every hostel still has at least one free room type. Reset with `UPDATE rooms SET status = 'available';`.

**For Member 2 (bookings):** when a booking is made, set the chosen room to `reserved`, then `occupied` once confirmed, and back to `available` if it is cancelled. Do this in the same transaction as your booking insert, and pick the room with `SELECT ... FOR UPDATE` so two students can't get the same room:

```sql
SELECT id FROM rooms
WHERE room_type_id = ? AND status = 'available' AND is_active = 1
ORDER BY id LIMIT 1
FOR UPDATE;
```

Your bookings table should reference `rooms.id` and `students.id` (both `INT UNSIGNED`). The API keeps working unchanged as long as room status is kept up to date.

## 5. API endpoints

Base path: `backend/api/`. All endpoints are `GET` only, return JSON, and need no login. Success responses wrap the result in `data`; errors return `{"error": "..."}` with a 4xx/5xx status. Prices are strings (`"5900.00"`) so no rounding is lost; IDs and counts are numbers. Room types are sorted cheapest first. The examples below are real responses from a fresh import of `000`-`006`, pretty-printed (the raw output escapes `/` as `\/`, which is the same JSON).

### `GET hostels.php` (list and search)

| Parameter | Optional | Meaning |
|-----------|----------|---------|
| `q` | yes | Part of the hostel name, case-insensitive |
| `university` | yes | Exact `hostels.university` value (see section 2) |
| `room_type` | yes | `1-in-1`, `2-in-1` or `3-in-1`: hostel must offer it |
| `max_budget` | yes | Hostel must have a room type at or under this price (with `room_type`, that room type must be) |

With no parameters it returns all 25 active hostels. The filters don't look at availability, so a fully booked room type still matches.

Example: `hostels.php?university=Ashesi%20University&room_type=1-in-1&max_budget=8000`

```json
{
    "data": [
        {
            "id": 2,
            "name": "Columbiana",
            "slug": "columbiana",
            "university": "Ashesi University",
            "location": "Berekuso, Eastern Region",
            "image_path": "assets/images/ashesi/Columbiana Hostel.jpeg",
            "room_types": [
                {
                    "id": 4,
                    "hostel_id": 2,
                    "name": "3-in-1",
                    "capacity": 3,
                    "price_per_semester": "5900.00",
                    "room_count": 2,
                    "available_count": 2
                },
                {
                    "id": 5,
                    "hostel_id": 2,
                    "name": "2-in-1",
                    "capacity": 2,
                    "price_per_semester": "6900.00",
                    "room_count": 2,
                    "available_count": 0
                },
                {
                    "id": 6,
                    "hostel_id": 2,
                    "name": "1-in-1",
                    "capacity": 1,
                    "price_per_semester": "7500.00",
                    "room_count": 2,
                    "available_count": 1
                }
            ]
        }
    ]
}
```

### `GET hostels.php?slug=<slug>` or `hostels.php?id=<id>` (one hostel)

Give `id` **or** `slug`, not both. Returns the full hostel with stats, images, facilities and room types. The detail pages call this with the slug made from their filename.

Example: `hostels.php?slug=charlotte-courts`

```json
{
    "data": {
        "id": 1,
        "name": "Charlotte Courts",
        "slug": "charlotte-courts",
        "university": "Ashesi University",
        "location": "Berekuso, Eastern Region",
        "description": null,
        "total_rooms": 55,
        "floors": 3,
        "year_built": 2018,
        "images": [
            {
                "image_path": "assets/images/ashesi/Charlotte Courts.jpeg",
                "alt_text": "Charlotte Courts"
            }
        ],
        "facilities": [],
        "room_types": [
            {
                "id": 1,
                "hostel_id": 1,
                "name": "3-in-1",
                "capacity": 3,
                "price_per_semester": "5900.00",
                "room_count": 2,
                "available_count": 2
            },
            {
                "id": 2,
                "hostel_id": 1,
                "name": "2-in-1",
                "capacity": 2,
                "price_per_semester": "6800.00",
                "room_count": 2,
                "available_count": 2
            },
            {
                "id": 3,
                "hostel_id": 1,
                "name": "1-in-1",
                "capacity": 1,
                "price_per_semester": "8300.00",
                "room_count": 2,
                "available_count": 1
            }
        ]
    }
}
```

### `GET room-types.php?hostel_id=<id>`

`hostel_id` is required. Returns only the room types of one hostel, with the same fields as above.

Example: `room-types.php?hostel_id=2` (Columbiana's 2-in-1 is fully booked in the demo data)

```json
{
    "data": [
        {
            "id": 4,
            "hostel_id": 2,
            "name": "3-in-1",
            "capacity": 3,
            "price_per_semester": "5900.00",
            "room_count": 2,
            "available_count": 2
        },
        {
            "id": 5,
            "hostel_id": 2,
            "name": "2-in-1",
            "capacity": 2,
            "price_per_semester": "6900.00",
            "room_count": 2,
            "available_count": 0
        },
        {
            "id": 6,
            "hostel_id": 2,
            "name": "1-in-1",
            "capacity": 1,
            "price_per_semester": "7500.00",
            "room_count": 2,
            "available_count": 1
        }
    ]
}
```

### Errors (real responses)

| Request | Status | Body |
|---------|--------|------|
| `hostels.php?id=999` | 404 | `{"error":"Hostel not found."}` |
| `hostels.php?id=1&slug=x` | 400 | `{"error":"Provide either id or slug."}` |
| `hostels.php?max_budget=abc` | 400 | `{"error":"max_budget must be a non-negative price."}` |
| `room-types.php` | 400 | `{"error":"hostel_id must be a positive integer."}` |
| `POST hostels.php` | 405 | `{"error":"Use GET for this endpoint."}` |
| Database down or `006` not imported | 500 | `{"error":"Unable to load hostels."}` |

## 6. Conventions

- **Don't rename or remove shared tables or columns** (`students`, `hostels`, `room_types`, `rooms`, `hostel_images`, `facilities`, `hostel_facilities`). Add new columns or tables instead, and tell the team.
- **Don't edit an existing numbered SQL file** once it's on `main`; teammates have already imported it. Add a new file instead.
- **New SQL files:** next free number (`007_...sql`, `008_...sql`), starting with `USE hostelink_db;`. Say in the PR which number you took so two members don't use the same one, and add it to the README import list.
- **New tables:** `InnoDB`, `DEFAULT CHARSET=utf8mb4`, `id INT UNSIGNED NOT NULL AUTO_INCREMENT`, foreign keys as `INT UNSIGNED` with a `CONSTRAINT fk_<table>_<column>` name.
- **Status columns:** lowercase ENUM values, documented in a comment in the SQL file and in this guide. `rooms.status` uses `available`, `reserved`, `occupied`; don't add values without agreeing with the team.
- **Seed data** is synthetic and must be labelled as demo data (`DEMO-` room numbers, comments in the SQL). Don't replace it with real-world data.
- **New APIs:** put them in `backend/api/`, reuse `hostel-api-common.php` helpers (`hostelApiResponse`, `hostelApiGetOnly`, `hostelApiParam`, `hostelApiId`), use prepared statements only, and return `{"data": ...}` / `{"error": "..."}` like the existing ones. Endpoints that change data need a logged-in student session and a CSRF token (see `backend/middleware/Session.php` and `backend/helpers/Csrf.php`).
- Never commit `backend/config/db.php` or `mail.php`.
