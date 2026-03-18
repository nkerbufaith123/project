# School System Web App

Simple PHP application with teacher and student dashboards, authentication, and attendance tracking. Uses Bootstrap for responsive design.

## Setup
1. Put the project folder under XAMPP's `htdocs`, e.g. `c:\xamp\htdocs\my project`.
2. Start XAMPP and ensure Apache/MySQL are running.
3. Create the database: open phpMyAdmin or the MySQL console and run
   ```sql
   SOURCE c:/xamp/htdocs/my\ project/db_init.sql;
   ```
4. The default connection in `includes/config.php` uses XAMPP's settings (127.0.0.1:3306 with user `root` and empty password). Change if you have modified them.
5. Browse to `http://localhost/my%20project/` to view the app.

## Features
- Login for teachers and students
- Teacher dashboard:
  - Add/remove teachers
  - Add/remove students
  - Mark attendance
- Student dashboard:
  - Toggle presence flag
  - Responsive QR code (scans student ID)
- Uses PDO for database interactions
- Mobile/desktop responsive via Bootstrap

## Notes
- Passwords hashed using `password_hash`.
- QR codes generated via Google Chart API.

## Next steps
- Protect against CSRF
- Add registration or reset password
- Improve QR functionality (e.g. scan on teacher side)
- Include more fields (phone, role, etc.) as needed

