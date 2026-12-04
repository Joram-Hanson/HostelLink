# Admin and Manager Dashboards

Member 4's part: staff login, the Admin Dashboard and the Hostel Manager Dashboard. Students, admins and managers are three separate access levels. The student login (`auth.php`, `Session.php`, `logout.php`) has not been changed.

## 1. Setup

1. Import the SQL files from the README in order (`000` to `006`, and Member 2's `007` once it's merged).
2. Import **`backend/008_create_staff_tables.sql`**. It adds `admins`, `hostel_managers`, `manager_hostels` and `staff_login_attempts`. It only references existing tables (`hostels.id`) and is safe to run twice.
3. Create the first admin from the project folder:

   ```
   php backend/scripts/create_admin.php
   ```

   On Windows with XAMPP: `C:\xampp\php\php.exe backend\scripts\create_admin.php`

   It asks for a full name, email and password (8+ characters, upper case, lower case and a number) and saves the password with `password_hash()`. The script refuses to run from a browser.
4. Log in at `http://localhost/HostelLink/pages/admin/login.php`.
5. In **Staff Accounts**, create hostel managers (with a temporary password you share with them privately), then click **Hostels** next to each manager to assign their hostel(s). Managers log in at `pages/manager/login.php` and can change their password under **My Account**.

There is no public sign up for staff. Only an existing admin can create admin or manager accounts.

## 2. Tables

| Table | Columns | Notes |
|-------|---------|-------|
| `admins` | `id`, `full_name`, `email` (unique), `password_hash`, `role` ('admin'), `status` ('active'/'inactive'), `created_by`, `last_login_at`, `created_at`, `updated_at` | |
| `hostel_managers` | same as `admins` plus `phone`, `role` is 'manager' | `created_by` points at the admin who made it |
| `manager_hostels` | `manager_id`, `hostel_id`, `assigned_by`, `assigned_at` | Many to many. A manager can have several hostels and a hostel can have more than one manager. `hostel_id` references `hostels.id`. |
| `staff_login_attempts` | `email`, `role`, `ip_address`, `failed_attempts`, `first_attempt_at`, `locked_until` | Separate from the student `login_attempts` table |

An email can only belong to one staff account (admin or manager).

## 3. Security

- **Passwords:** `password_hash()` / `password_verify()`. Hashes are upgraded on login if PHP's default algorithm changes.
- **Separate session:** staff use their own session cookie, `HOSTELINK_STAFF` (`backend/middleware/StaffSession.php`), so a student session never gives staff access and the other way round. Cookie is HttpOnly, SameSite=Lax, and Secure on HTTPS. `session.use_strict_mode` is on.
- **Login:** `session_regenerate_id(true)` after a correct password, and a new CSRF token is issued.
- **Timeouts:** logged out after 30 minutes of inactivity, and after 8 hours no matter what.
- **Account checks on every request:** the account is reloaded from the database on each request. If an admin deactivates someone, their next request fails with 401 and the session is destroyed.
- **CSRF:** every POST (including login and logout) needs the token. The pages print it in `<meta name="csrf-token">` and the JS sends it as `X-CSRF-TOKEN`. Checking reuses the existing `verifyCsrfToken()` in `backend/helpers/Csrf.php` without changing it.
- **Brute force:** 5 failed logins in 15 minutes for the same email + role + IP locks that combination for 15 minutes (HTTP 429).
- **Generic errors:** wrong email, wrong password and deactivated accounts all get `Incorrect email or password.` Unknown emails still run `password_verify()` against a dummy hash so the response time doesn't give them away.
- **Logout:** POST with CSRF token, clears `$_SESSION`, expires the cookie and calls `session_destroy()`.
- **Clickjacking:** dashboards and login pages send `X-Frame-Options: DENY`.

### How managers are kept to their own hostels

`backend/routes/manager.php` loads the manager's hostel IDs from `manager_hostels` **on every request** and passes them to `HostelManagement` as its scope. Every query in that class that reads or changes a hostel, room type, room, booking or tour adds a `hostel_id IN (...)` condition from that scope. Changing an ID in the URL or request body doesn't help:

| Manager tries to... | Result |
|---|---|
| `GET manager.php?action=hostel&id=23` (not theirs) | 404 `Hostel not found.` |
| `GET manager.php?action=bookings&hostel_id=23` | 403 `You do not have access to that hostel.` |
| approve booking #3 (belongs to hostel 23) | 409, booking unchanged |
| edit a room, room type or price in hostel 23 | 404 |
| call an admin action (e.g. `create_staff`) on `manager.php` | 400 `Unknown action.` |
| call `admin.php` with a manager session | 401 |
| open `pages/admin/dashboard.php` | redirected to their own dashboard |

All of these were tested (see section 6).

## 4. Pages

| Page | Who | What |
|------|-----|------|
| `pages/admin/login.php` | anyone | Admin login |
| `pages/manager/login.php` | anyone | Manager login |
| `pages/admin/dashboard.php` | admins | Overview, Hostels, Booking Requests, Tour Requests, Staff Accounts, Students, My Account |
| `pages/manager/dashboard.php` | managers | Overview, My Hostels, Booking Requests, Tour Requests, My Account |

Both dashboards reuse `css/student.css` (same sidebar, cards, colours and breakpoints) plus `css/staff.css` for tables, badges, filters and pop-ups.

## 5. API endpoints

All responses are JSON: `{"success": true|false, "message": "...", ...}`. GET reads data (`?action=...`). POST changes data, with a JSON body containing `"action"` and the `X-CSRF-TOKEN` header.

### Login and logout

| Method | Endpoint | Body | Who |
|--------|----------|------|-----|
| POST | `backend/routes/staff-auth.php` | `{"role": "admin"\|"manager", "email", "password"}` | anyone (CSRF token from the login page) |
| POST | `backend/routes/staff-logout.php` | form field `csrf_token` | logged in staff |

### Shared actions (`admin.php` for admins, `manager.php` for managers)

Admins can act on every hostel. Managers only on their assigned hostels.

| Method | Action | Parameters | Notes |
|--------|--------|------------|-------|
| GET | `overview` | | Counts and the 5 latest booking requests. Admins also get `students`, `verified_students`, `active_managers`. |
| GET | `hostels` | | Hostel list with free/total rooms and lowest price |
| GET | `hostel` | `id` | One hostel with room types and rooms |
| GET | `bookings` | `status`, `hostel_id` (both optional) | Booking requests with student contact details |
| GET | `booking_rooms` | `booking_id` | Free rooms of the requested room type |
| GET | `tours` | `status`, `hostel_id` (both optional) | Tour requests |
| GET | `me` | | Logged-in account |
| POST | `update_hostel` | `hostel_id`, `location`, `description`, `total_rooms`, `floors`, `year_built` (+ `name`, `university` for admins) | Managers can't rename a hostel or change its university |
| POST | `add_room_type` | `hostel_id`, `capacity` (1-6), `price_per_semester` | Name becomes `N-in-1` |
| POST | `update_room_type` | `room_type_id`, `price_per_semester`, `is_active` | |
| POST | `add_room` | `room_type_id`, `room_number` | New rooms start as `available` |
| POST | `update_room` | `room_id`, `status` (available/reserved/occupied), `is_active` | Blocked if an approved booking holds the room |
| POST | `decide_booking` | `booking_id`, `decision` (approved/rejected) | Pending requests only |
| POST | `assign_room` | `booking_id`, `room_id` | Approved bookings without a room. Uses a transaction with `SELECT ... FOR UPDATE`, sets the room to `occupied` |
| POST | `decide_tour` | `tour_id`, `decision` (approved/rejected) | Pending tours only |
| POST | `change_password` | `current_password`, `new_password`, `confirm_password` | Own account |

### Admin-only actions (`admin.php`)

| Method | Action | Parameters |
|--------|--------|------------|
| GET | `staff` | Managers (with their hostels), admins, hostel list |
| GET | `students` | `q` (name/email search), `university` (ashesi, acity, ug, upsa, knust) |
| POST | `create_staff` | `role`, `full_name`, `email`, `phone` (optional), `password` |
| POST | `set_staff_status` | `role`, `id`, `status` (active/inactive). Admins can't deactivate themselves. |
| POST | `reset_staff_password` | `role`, `id`, `new_password` |
| POST | `set_manager_hostels` | `manager_id`, `hostel_ids` (array, replaces the current list) |
| POST | `create_hostel` | `name`, `university`, `location`, `description`, `total_rooms`, `floors`, `year_built` |
| POST | `set_hostel_active` | `hostel_id`, `is_active` (hidden hostels don't show to students) |
| POST | `verify_student` | `student_id`. Marks the email verified for a student who never got their code. Only touches `email_verified_at` and the OTP columns. |

### Sample responses (real, from local testing)

Manager login:

```json
{"success":true,"message":"Login successful.","role":"manager","redirect":"../manager/dashboard.php"}
```

Wrong password, unknown email or deactivated account (401):

```json
{"success":false,"message":"Incorrect email or password."}
```

`GET manager.php?action=overview` for a manager with 2 hostels:

```json
{
    "success": true,
    "message": "Overview loaded.",
    "stats": {
        "hostels": 2,
        "active_hostels": 2,
        "rooms": 13,
        "available_rooms": 8,
        "pending_bookings": 0,
        "approved_bookings": 1,
        "pending_tours": 0
    },
    "recent_bookings": [
        {
            "id": 1,
            "status": "approved",
            "created_at": "2026-12-04 22:11:56",
            "hostel_name": "Charlotte Courts",
            "room_type_name": "3-in-1",
            "student_name": "Test Student"
        }
    ],
    "bookings_ready": true,
    "tours_ready": true
}
```

`GET manager.php?action=bookings&status=approved`:

```json
{
    "success": true,
    "message": "Booking requests loaded.",
    "ready": true,
    "bookings": [
        {
            "id": 1,
            "hostel_id": 1,
            "room_type_id": 1,
            "room_id": 1,
            "semester": "2026/2027 Semester 2",
            "requested_move_in": "2027-01-10",
            "price_per_semester": "5900.00",
            "message": null,
            "status": "approved",
            "created_at": "2026-12-04 22:11:56",
            "hostel_name": "Charlotte Courts",
            "room_type_name": "3-in-1",
            "room_number": "DEMO-1-1",
            "student_name": "Test Student",
            "student_email": "test.student@ashesi.edu.gh",
            "student_phone": "0241234567"
        }
    ],
    "hostels": [
        {"id": 1, "name": "Charlotte Courts", "university": "Ashesi University"},
        {"id": 2, "name": "Columbiana", "university": "Ashesi University"}
    ]
}
```

Other errors:

| Situation | Status | Body |
|-----------|--------|------|
| Not logged in / timed out / deactivated | 401 | `{"success":false,"message":"Please log in as a hostel manager."}` |
| Missing or wrong CSRF token | 403 | `{"success":false,"message":"Security check failed. Refresh the page and try again."}` |
| Too many failed logins | 429 | `{"success":false,"message":"Too many failed attempts. Please wait 15 minutes and try again."}` |
| Filtering by someone else's hostel | 403 | `{"success":false,"message":"You do not have access to that hostel."}` |
| Room already taken when assigning | 409 | `{"success":false,"message":"That room is not free for this room type any more."}` |

## 6. Testing done

Tested locally on PHP 8.5 and MariaDB with `ONLY_FULL_GROUP_BY` and strict mode switched on (the same rules as MySQL 8), with all SQL files imported plus Member 2's `007`. 63 API checks covering login, CSRF, lockout, cookies, admin actions, manager scope (every row of the table in section 3), the booking and room flow, deactivation, logout, and confirming student login and the Student Dashboard still work. The pages were also checked in the browser on desktop and mobile widths.

## 7. Depends on teammates

- **Bookings (Member 2):** uses `booking_requests` from `007_create_booking_requests.sql` on `feature/booking-requests` (statuses `pending`, `approved`, `rejected`, `cancelled`; `room_id` for room assignment; `active_marker` set to NULL on reject, same as Member 2's cancel). Until that's merged, the booking pages say requests aren't set up yet instead of failing.
- **Tours (Member 3):** expects a `tour_requests` table with `id`, `student_id`, `hostel_id`, `status` (`pending`, `approved`, `rejected`, ...) and a date/time column. The list reads `t.*`, and the page looks for `tour_date`/`preferred_date`/`requested_date` and `tour_time`/`preferred_time`/`requested_time`. If Member 3 uses different names or statuses, only `listTours()` / `decideTour()` in `HostelManagement.php` and `loadTours()` in `staff-common.js` need updating. Until the table exists, the tours page shows an empty state.
- **Student accounts:** admins can view, search and email-verify students. Suspending a student would need a status check inside the student login, which belongs to the project lead's auth code, so it's not included here.
