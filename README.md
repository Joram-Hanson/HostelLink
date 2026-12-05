# HostelLink

A hostel finder for students at Ghanaian universities (Ashesi, Academic City, UPSA, KNUST and the University of Ghana). Students browse hostels by university, view hostel details, and sign up with their official university email.

Stack: HTML, CSS and vanilla JavaScript on the front end; PHP 8 with PDO and MySQL/MariaDB on the back end; PHPMailer for email (included in `backend/libs`).

## For team members

Tables, stable hostel and room type IDs, the hostel API endpoints with example responses, and the rules for adding your own tables are in [docs/DATABASE_AND_API.md](docs/DATABASE_AND_API.md). Read it before adding bookings, saved hostels, tours or dashboards.

Admin and hostel manager logins, both dashboards, their API endpoints and permissions are in [docs/ADMIN_AND_MANAGER.md](docs/ADMIN_AND_MANAGER.md).

## Local setup

1. Install PHP 8 and MySQL or MariaDB (XAMPP works) and put the project folder in your web root, e.g. `htdocs/HostelLink`.
2. Create the database. In phpMyAdmin (Import tab) or the MySQL command line, import each of these files **once**, in this order. Skip any file your copy of the repo doesn't have yet.
   1. `backend/000_create_student_auth_tables.sql` creates the `hostelink_db` database and the `students` and `login_attempts` tables.
   2. `backend/001_create_hostel_tables.sql` creates the hostel, room type and room tables.
   3. `backend/002_seed_hostel_data.sql` adds the Ashesi hostels and their room types.
   4. `backend/003_seed_remaining_hostels.sql` adds the hostels for the other universities.
   5. `backend/004_seed_demo_rooms.sql` adds demo rooms.
   6. `backend/005_add_hostel_stats.sql` adds total rooms, floors and year built (synthetic demo values) to each hostel.
   7. `backend/006_add_room_status.sql` adds a status (available / reserved / occupied) to each room and marks some demo rooms as taken, so the hostel pages can show "N rooms left" and "Fully booked". The hostel API needs this file.
   8. `backend/007_create_booking_requests.sql` adds the `booking_requests` table for student room requests.
   9. `backend/008_create_staff_tables.sql` adds the admin and hostel manager tables. Then create the first admin with `php backend/scripts/create_admin.php` (see [docs/ADMIN_AND_MANAGER.md](docs/ADMIN_AND_MANAGER.md)).
   10. `backend/009_create_saved_hostels_and_tours.sql` adds the `saved_hostels` and `tour_requests` tables (see [docs/SAVED_HOSTELS_AND_TOURS.md](docs/SAVED_HOSTELS_AND_TOURS.md)).
   11. Optional, for local testing only: `backend/dev/seed_test_student.sql` (see below).
3. Create your config files. `backend/config/` is gitignored, so your real settings are never committed:
   - Copy `backend/config/db.example.php` to `backend/config/db.php` and set your MySQL username and password.
   - Copy `backend/config/mail.example.php` to `backend/config/mail.php`. It must exist even if you don't send email. To send real verification emails, fill in a Gmail address and a Gmail App Password.
4. Open `http://localhost/HostelLink/` in your browser.

### Logging in without email setup

For local testing you can skip email verification by importing the development-only seed `backend/dev/seed_test_student.sql`. It adds an already-verified student:

- Email: `test.student@ashesi.edu.gh`
- Password: `Test@1234`

Never import this file into a shared or live database.
