# HostelLink

HostelLink is a hostel finder for students at five Ghanaian universities: **Ashesi University, Academic City (ACity), UPSA, KNUST and the University of Ghana (Legon)**.

## The problem it solves

Finding a hostel near campus usually means asking around, visiting places one by one and calling managers to find out whether a room is still free. Information is scattered, prices are unclear and there is no easy way to request a room or a viewing.

HostelLink puts it all in one place. Students pick their university, compare hostels and room prices, see how many rooms are left, save hostels they like, request a tour and send a booking request, all from one account. Hostel managers and admins get their own dashboards to answer those requests and keep room availability up to date.

> **Note:** the hostel data (names, prices, room types, room counts, stats and images) is **synthetic demo data** created for this project. It is not real listing information.

## Features

### Accounts and security

- Student signup with an official **university email** only (the email domain must match a supported university).
- Email **OTP verification** before an account can be used (maximum of five attempts per code).
- Login with **lockout** after repeated failed attempts (try again after 15 minutes).
- Forgot password and password reset by email.
- Passwords stored with `password_hash()` and checked with `password_verify()`.
- Secure **sessions** with a 30-minute inactivity timeout.
- **CSRF** tokens on forms and POST requests.
- Student dashboard to edit the profile and change the password.

### Hostel browsing

- A page for each university listing its hostels, loaded from the hostel **API** (`backend/api/`).
- A detail page for each of the 25 hostels: description, photos, room types (1-in-1, 2-in-1, 3-in-1) and prices.
- **Room availability**: each room type shows "N rooms left" or "Fully booked", based on the status of each room (available, reserved or occupied).

### Booking requests

- Students choose a room type and send a booking request from any hostel page.
- Students track their requests (pending, approved, rejected, cancelled) on their dashboard and can cancel them.

### Saved hostels and tours

- Save a hostel with the heart on a university page or the "Save hostel" button on a hostel page.
- Request a hostel tour with a date and preferred time (morning, afternoon or evening).
- See saved hostels and upcoming or past tours on the student dashboard.

### Admin and manager dashboards

- **Admins** manage all hostels, booking requests, tour requests, staff accounts and students.
- **Hostel managers** see and manage only the hostels assigned to them.
- Approving a booking reserves a room; confirming it marks the room occupied; rejecting frees it.
- Staff use a separate login and session from students, with their own lockout, timeouts and CSRF protection.

## Tech stack

| Part         | Technology                                             |
| ------------ | ------------------------------------------------------ |
| Front end    | HTML, CSS and vanilla JavaScript                       |
| Back end     | PHP 8 with PDO                                         |
| Database     | MySQL / MariaDB                                        |
| Email        | PHPMailer (included in `backend/libs`) with Gmail SMTP |
| Local server | XAMPP (Apache + MySQL)                                 |

## Folder structure

```
HostelLink/
├── index.html              Home page
├── assets/                 Images, icons and logos
├── css/                    Stylesheets
├── js/                     Front-end scripts (pages, hostels, dashboards, saved hostels and tours)
├── pages/
│   ├── universities/       One page per university
│   ├── hostels/            One detail page per hostel
│   ├── student/            Student dashboard and room booking page
│   ├── admin/              Admin login and dashboard
│   ├── manager/            Hostel manager login and dashboard
│   ├── about us/           About page
│   ├── login.html
│   └── signup.html
├── backend/
│   ├── 000-009_*.sql       Database setup files (import in order)
│   ├── api/                Hostel and room type API
│   ├── routes/             Endpoints for auth, bookings, saved hostels, tours, admin and manager
│   ├── controllers/        Auth and staff dashboard logic
│   ├── models/             Database access (students, staff, hostel management)
│   ├── helpers/            CSRF, email and staff helpers
│   ├── middleware/         Student and staff sessions
│   ├── views/              Shared staff page sections
│   ├── scripts/            create_admin.php
│   ├── dev/                Development-only test student seed
│   ├── config/             Your local db.php and mail.php (gitignored)
│   └── libs/PHPMailer/
└── docs/                   Team guides
```

## Team guides

- [docs/DATABASE_AND_API.md](docs/DATABASE_AND_API.md): tables, stable hostel and room type IDs, the hostel API endpoints with example responses, and the rules for adding tables.
- [docs/ADMIN_AND_MANAGER.md](docs/ADMIN_AND_MANAGER.md): admin and manager logins, both dashboards, their API endpoints and permissions.
- [docs/SAVED_HOSTELS_AND_TOURS.md](docs/SAVED_HOSTELS_AND_TOURS.md): saved hostels and tour requests.

## Local setup

1. Install PHP 8 and MySQL or MariaDB (XAMPP works) and put the project folder in your web root, e.g. `htdocs/HostelLink`.
2. Create the database. In phpMyAdmin (Import tab) or the MySQL command line, import each of these files **once**, in this order:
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

## Team and roles

| Member           | Role         | What they built                                                                                                                                                                                                                                                                                          |
| ---------------- | ------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Joram Hanson** | Project Lead | Authentication and security: signup with university email, email OTP verification, login lockout, password reset, sessions and CSRF protection. Regulated and oversaw the whole project: coordinated the team, reviewed and fixed every member's branch, and integrated and merged all work into `main`. |
| **Eyram Fenu**   | Member 1     | Hostel database and API: hostel, room type and room tables, seed data for all 25 hostels, room status and availability, and the hostel API that the university and hostel pages load from.                                                                                                               |
| **Adwoa**        | Member 2     | Booking requests: the room booking page, the `booking_requests` table and API, and the student's booking list on the dashboard.                                                                                                                                                                          |
| **Jesse**        | Member 3     | Saved hostels and tour requests: saving hostels, the tour request form, their tables and API, and the dashboard tabs for both.                                                                                                                                                                           |
| **Davis**        | Member 4     | Admin and hostel manager dashboards: staff accounts and login, managing hostels, rooms, bookings and tours, and keeping managers limited to their own hostels.                                                                                                                                           |
