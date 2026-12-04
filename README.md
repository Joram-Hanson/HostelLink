# HostelLink

A hostel finder for students at Ghanaian universities (Ashesi, Academic City, UPSA, KNUST and the University of Ghana). Students browse hostels by university, view hostel details, and sign up with their official university email.

Stack: HTML, CSS and vanilla JavaScript on the front end; PHP 8 with PDO and MySQL/MariaDB on the back end; PHPMailer for email (included in `backend/libs`).

## Local setup

1. Install PHP 8 and MySQL or MariaDB (XAMPP works) and put the project folder in your web root, e.g. `htdocs/HostelLink`.
2. Create the database. In phpMyAdmin (Import tab) or the MySQL command line, import each of these files **once**, in this order. Skip any file your copy of the repo doesn't have yet.
   1. `backend/000_create_student_auth_tables.sql` creates the `hostelink_db` database and the `students` and `login_attempts` tables.
   2. `backend/001_create_hostel_tables.sql` creates the hostel, room type and room tables.
   3. `backend/002_seed_hostel_data.sql` adds the Ashesi hostels and their room types.
   4. `backend/003_seed_remaining_hostels.sql` adds the hostels for the other universities.
   5. `backend/004_seed_demo_rooms.sql` adds demo rooms.
   6. `backend/005_add_hostel_stats.sql` adds total rooms, floors and year built (synthetic demo values) to each hostel.
   7. Optional, for local testing only: `backend/dev/seed_test_student.sql` (see below).

   From the command line, run `mysql -u root -p < backend/000_create_student_auth_tables.sql` and so on for each file.

   If an import stops with an error like `Duplicate entry '1' for key 'PRIMARY'`, (or `Duplicate column name 'total_rooms'` for `005`), that file was already imported and your data is fine. Move on to the next file. To start over from scratch, drop the `hostelink_db` database and import everything again from `000`.
3. Create your config files. `backend/config/` is gitignored, so your real settings are never committed:
   - Copy `backend/config/db.example.php` to `backend/config/db.php` and set your MySQL username and password.
   - Copy `backend/config/mail.example.php` to `backend/config/mail.php`. It must exist even if you don't send email. To send real verification emails, fill in a Gmail address and a Gmail App Password.
4. Open `http://localhost/HostelLink/` in your browser.

### Logging in without email setup

For local testing you can skip email verification by importing the development-only seed `backend/dev/seed_test_student.sql`. It adds an already-verified student:

- Email: `test.student@ashesi.edu.gh`
- Password: `Test@1234`

Never import this file into a shared or live database.
