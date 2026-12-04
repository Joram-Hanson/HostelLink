# HostelLink

A hostel finder for students at Ghanaian universities (Ashesi, Academic City, UPSA, KNUST and the University of Ghana). Students browse hostels by university, view hostel details, and sign up with their official university email.

Stack: HTML, CSS and vanilla JavaScript on the front end; PHP 8 with PDO and MySQL/MariaDB on the back end; PHPMailer for email (included in `backend/libs`).

## Local setup

1. Install PHP 8 and MySQL or MariaDB (XAMPP works) and put the project folder in your web root, e.g. `htdocs/HostelLink`.
2. Create the database tables. In phpMyAdmin or the MySQL command line, import in this order:
   1. `backend/000_create_student_auth_tables.sql` creates the `hostelink_db` database and the `students` and `login_attempts` tables.
   2. Any other numbered SQL files in `backend/` (hostel tables and data), in number order.
3. Create your config files. `backend/config/` is gitignored, so your real settings are never committed:
   - Copy `backend/config/db.example.php` to `backend/config/db.php` and set your MySQL username and password.
   - Copy `backend/config/mail.example.php` to `backend/config/mail.php`. It must exist even if you don't send email. To send real verification emails, fill in a Gmail address and a Gmail App Password.
4. Open `http://localhost/HostelLink/` in your browser.

### Logging in without email setup

For local testing you can skip email verification by importing the development-only seed `backend/dev/seed_test_student.sql`. It adds an already-verified student:

- Email: `test.student@ashesi.edu.gh`
- Password: `Test@1234`

Never import this file into a shared or live database.
