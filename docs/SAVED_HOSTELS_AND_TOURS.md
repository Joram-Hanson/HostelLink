# Saved Hostels and Tours

Member 3's part: students can save hostels and request hostel tours, and see both on the Student Dashboard.

## Setup

Import `backend/009_create_saved_hostels_and_tours.sql` once, after `000` to `006`. It is safe to run twice. (`007` is Member 2's bookings and `008` is Member 4's staff tables, so this file took `009`.)

## Tables

| Table | Columns | Notes |
|-------|---------|-------|
| `saved_hostels` | `student_id`, `hostel_id`, `created_at` | One row per student per hostel (primary key on both). References `students.id` and `hostels.id`. |
| `tour_requests` | `id`, `student_id`, `hostel_id`, `tour_date`, `preferred_time`, `message`, `status`, `created_at`, `updated_at` | `preferred_time` is `morning`, `afternoon` or `evening` (the buttons on the form). `status` is `pending`, `approved`, `rejected`, `cancelled` or `completed`. |

Students create tours (always `pending`) and can cancel them. Hostel managers and admins approve or reject them from their dashboards (Member 4).

## What changed on the site

- **University pages:** the ♡ on each hostel card now saves the hostel to the student's account (♥ when saved). Logged out students are asked to log in.
- **Hostel pages:** a "Save hostel" button under the hostel name, and the "Tour This Hostel" form now sends a real request instead of the demo alert.
- **Student Dashboard:** Saved Hostels shows each saved hostel with a link to its page and a Remove button. My Tours lists upcoming and previous tours with their status, and upcoming ones can be cancelled. The summary cards show the real counts.

All of this is in one shared file, `js/saved-tours.js`, loaded on every hostel and university page. The 25 hostel scripts weren't edited: the new script handles the tour form first and stops the old demo alert from running, which also avoids merge conflicts with Member 2's edits to some of those files.

## API

Both routes need a logged-in student (the existing student session) and take the student ID from the session only, never from the request. POSTs need the student's CSRF token in the `X-CSRF-TOKEN` header.

### `backend/routes/saved-hostels.php`

| Method | Body | Result |
|--------|------|--------|
| GET | | The student's saved hostels with name, location, university, image, lowest price and a link to the hostel page, plus `ids` |
| POST | `{"action": "save", "hostel_id": 1}` | Saves it (saving twice is fine) |
| POST | `{"action": "remove", "hostel_id": 1}` | Removes it |

Sample GET response:

```json
{
    "success": true,
    "message": "Saved hostels loaded.",
    "data": [
        {
            "id": 23,
            "name": "ABC Hostel",
            "slug": "abc-hostel",
            "university": "Kwame Nkrumah University of Science and Technology",
            "location": "Kumasi, Ghana",
            "saved_at": "2026-12-04 22:58:57",
            "image_path": "assets/images/knust/ABCHostel.jpg",
            "lowest_price": "4500.00",
            "page": "pages/hostels/ABC%20Hostel.html"
        }
    ],
    "ids": [23]
}
```

### `backend/routes/tours.php`

| Method | Body | Result |
|--------|------|--------|
| GET | | The student's tour requests with hostel name |
| POST | `{"action": "create", "hostel_id": 1, "tour_date": "2026-12-10", "preferred_time": "afternoon", "message": "optional"}` | 201, new `pending` request |
| POST | `{"action": "cancel", "tour_id": 5}` | Cancels the student's own upcoming `pending` or `approved` tour |

Rules checked on the server: the hostel must exist and be active, the date must be a real date from today up to 90 days ahead, the time must be morning, afternoon or evening, the message is at most 500 characters, and a student can't have two live requests for the same hostel on the same day (409).

Errors: `401` not logged in, `403` bad CSRF token, `404` hostel not found, `409` duplicate or not cancellable, `422` invalid input.

## Testing done

Tested locally with two student accounts: saving, unsaving and saving twice, saving a hostel that doesn't exist, a second student unable to see or change the first student's saved hostels or cancel their tours, past, too-far and impossible dates, bad times, long messages, duplicate tours, cancelling and re-requesting, and missing CSRF tokens. In the browser: the hearts on a university page, the save button and tour form on a hostel page, and both dashboard sections.
