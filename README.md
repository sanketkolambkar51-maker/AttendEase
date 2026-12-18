# Attendance System

This is a PHP and MySQL attendance management project designed to run on XAMPP.

## Requirements

- XAMPP installed on Windows
- Apache and MySQL started from the XAMPP Control Panel
- Project folder placed inside `C:\xampp\htdocs\attendance_system`

## Project Location

Make sure the project is available at:

```text
C:\xampp\htdocs\attendance_system
```

## How To Run

1. Open the XAMPP Control Panel.
2. Start `Apache`.
3. Start `MySQL`.
4. Open your browser.
5. Go to:

```text
http://localhost/attendance_system/login.php
```

## Database Setup

The project now creates its own database automatically when it first runs.

- Database name: `attendance_system`
- Required tables are created automatically
- Default classes and subjects are inserted automatically
- A default admin account is also created automatically if none exists

## Default Login

Use these credentials on the login page:

- Username: `admin`
- Password: `admin123`

After login, you can change the password from the Settings page.

## Main Pages

- `login.php` - Admin login page
- `dashboard.php` - Main dashboard
- `add_student.php` - Add student records
- `view_students.php` - View and delete students
- `mark_attendance.php` - Mark attendance
- `view_attendance.php` - View attendance report
- `settings.php` - Change admin password

## Troubleshooting

If the project does not open:

- Confirm Apache is running
- Confirm MySQL is running
- Confirm the folder name is exactly `attendance_system`
- Confirm the project is inside `C:\xampp\htdocs\`
- Open `http://localhost/attendance_system/test_connection.php` to check database connection

## Notes

- The project uses PHP with MySQLi
- The database is created automatically on first run
- If you already have old tables with different columns, some pages may still need schema cleanup to match this version exactly
