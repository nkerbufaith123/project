# QR Code Based Attendance System - Specification Document

## 1. Project Overview

### Project Name
**QR Attendance System** - A comprehensive school attendance management system

### Project Type
Full-stack web application (PHP, MySQL, HTML, CSS, JavaScript)

### Core Functionality
A QR code-based attendance system that allows schools to track student attendance through generated QR codes linked to courses and teachers. The system includes separate dashboards for administrators, teachers, and students with real-time updates.

### Target Users
- School Administrators
- Teachers/Lecturers
- Students

---

## 2. UI/UX Specification

### Color Palette
| Color | Hex Code | Usage |
|-------|----------|-------|
| Primary Blue | #1E88E5 | Buttons, links, highlights |
| Navy Blue | #0D47A1 | Headers, navigation, sidebar |
| Dark Navy | #0A2463 | Footer, dark sections |
| Gray Light | #F5F7FA | Background |
| Gray Medium | #E0E0E0 | Borders, dividers |
| Gray Dark | #424242 | Text |
| White | #FFFFFF | Cards, content areas |
| Success Green | #4CAF50 | Success messages, present status |
| Error Red | #F44336 | Error messages, absent status |
| Warning Orange | #FF9800 | Warnings, delete notices |

### Typography
| Element | Font Family | Size | Weight |
|---------|-------------|------|--------|
| Headings H1 | 'Poppins', sans-serif | 36px | 700 |
| Headings H2 | 'Poppins', sans-serif | 28px | 600 |
| Headings H3 | 'Poppins', sans-serif | 22px | 600 |
| Body Text | 'Open Sans', sans-serif | 16px | 400 |
| Small Text | 'Open Sans', sans-serif | 14px | 400 |
| Button Text | 'Poppins', sans-serif | 14px | 500 |

### Layout Structure
- **Responsive Breakpoints:**
  - Mobile: < 768px
  - Tablet: 768px - 1024px
  - Desktop: > 1024px

### Spacing System
- Base unit: 8px
- Margins: 8px, 16px, 24px, 32px, 48px
- Padding: 8px, 12px, 16px, 24px, 32px

---

## 3. Page Specifications

### 3.1 Landing Page (index.html)
**Purpose:** Marketing page explaining the importance of school and the attendance system

**Sections:**
1. **Navigation Bar**
   - Logo (left)
   - Links: Home, Features, About, Contact (center)
   - Login/Register buttons (right)

2. **Hero Section**
   - Large headline about school importance
   - Subtext about modern attendance tracking
   - Call-to-action buttons

3. **About School Importance Section**
   - Image + text about education value
   - Statistics cards

4. **Features Section**
   - Grid of 6 feature cards with icons
   - QR Code, Real-time Tracking, Analytics, etc.

5. **How It Works Section**
   - Step-by-step process (3-4 steps)

6. **Footer**
   - Contact info, social links, copyright

### 3.2 Login Page (login.html)
**Components:**
- Centered login card
- Logo at top
- Email input field
- Password input field
- "Remember me" checkbox
- Login button
- "Forgot Password?" link
- "Register Now" link
- Error message display area

### 3.3 Register Page (register.html)
**Components:**
- Centered registration card
- Role selection (Admin/Teacher/Student)
- Form fields based on role:
  - Common: Full Name, Email, Password, Confirm Password
  - Student: Matricle Number, Department
  - Teacher: Employee ID, Department
- Terms & Conditions checkbox
- Register button
- "Already have account?" link

### 3.4 Admin Dashboard (admin_dashboard.html)
**Layout:** Sidebar + Main Content

**Sidebar:**
- Admin profile section
- Navigation menu:
  - Dashboard (home)
  - Students
  - Teachers/Lecturers
  - Courses
  - Attendance Records
  - Departments
  - Settings
  - Logout

**Main Content Areas:**

1. **Overview Cards (Top)**
   - Total Students (count + trend)
   - Total Teachers (count + trend)
   - Total Courses (count)
   - Today's Attendance (%)

2. **Quick Actions**
   - Add Student button
   - Add Teacher button
   - Add Course button

3. **Recent Activity Table**
   - Shows recent additions/deletions
   - Columns: Action, User Type, Name, Date, Details

4. **Delete Notice Alert**
   - Appears when student/teacher is deleted
   - Shows who was deleted, when

5. **Statistics Section**
   - Teachers: Added, Removed, Current
   - Students: Added, Removed, Current
   - Courses: Offered

6. **Attendance Overview Chart**
   - Weekly attendance bar chart

### 3.5 Teacher Dashboard (teacher_dashboard.html)
**Layout:** Sidebar + Main Content

**Sidebar:**
- Teacher profile
- Navigation: Dashboard, My Courses, QR Codes, Attendance, Settings, Logout

**Main Content:**

1. **Welcome Section**
   - "Welcome, [Teacher Name]"

2. **My Courses Grid**
   - Cards for each course assigned
   - Each card shows:
     - Course name
     - Total students enrolled
     - Present count
     - Absent count
     - "Generate QR" button

3. **QR Code Section**
   - QR code display (generated on demand)
   - Timer showing 20-minute validity
   - Course name displayed
   - "Refresh QR" button

4. **Attendance Table**
   - List of students
   - Status (Present/Absent)
   - Date

### 3.6 Student Dashboard (student_dashboard.html)
**Layout:** Sidebar + Main Content

**Sidebar:**
- Student profile
- Navigation: Dashboard, My Courses, Scan QR, History, Settings, Logout

**Main Content:**

1. **Welcome Section**
   - "Welcome, [Student Name]"
   - Matricle number display

2. **QR Scanner Section**
   - Camera viewfinder (using WebRTC)
   - "Start Scanner" button
   - On successful scan:
     - Course name displayed
     - "Mark as Present" button
     - Confirmation message

3. **My Attendance History**
   - Table of attended courses
   - Columns: Course, Date, Status, Time

4. **My Courses**
   - List of enrolled courses

### 3.7 Settings Page (settings.html)
**Sections:**
- Profile Information (editable)
- Change Password
- Notification Preferences (optional)

---

## 4. Database Schema

### Tables:

1. **users**
   - id (INT, PK, AUTO_INCREMENT)
   - full_name (VARCHAR 100)
   - email (VARCHAR 100, UNIQUE)
   - password (VARCHAR 255)
   - role (ENUM: 'admin', 'teacher', 'student')
   - matricle_number (VARCHAR 50, NULL) - for students
   - employee_id (VARCHAR 50, NULL) - for teachers
   - department (VARCHAR 100)
   - created_at (TIMESTAMP)
   - updated_at (TIMESTAMP)
   - deleted_at (TIMESTAMP, NULL) - soft delete

2. **departments**
   - id (INT, PK, AUTO_INCREMENT)
   - name (VARCHAR 100)
   - created_at (TIMESTAMP)

3. **courses**
   - id (INT, PK, AUTO_INCREMENT)
   - course_name (VARCHAR 100)
   - course_code (VARCHAR 20)
   - department_id (INT, FK)
   - teacher_id (INT, FK, NULL)
   - created_at (TIMESTAMP)
   - updated_at (TIMESTAMP)

4. **course_students**
   - id (INT, PK, AUTO_INCREMENT)
   - course_id (INT, FK)
   - student_id (INT, FK)
   - enrolled_at (TIMESTAMP)

5. **qr_codes**
   - id (INT, PK, AUTO_INCREMENT)
   - course_id (INT, FK)
   - code (VARCHAR 255, UNIQUE)
   - generated_at (TIMESTAMP)
   - expires_at (TIMESTAMP)
   - is_active (BOOLEAN)

6. **attendance**
   - id (INT, PK, AUTO_INCREMENT)
   - student_id (INT, FK)
   - course_id (INT, FK)
   - qr_code_id (INT, FK)
   - status (ENUM: 'present', 'absent')
   - marked_at (TIMESTAMP)

7. **activity_log**
   - id (INT, PK, AUTO_INCREMENT)
   - user_id (INT, FK)
   - action (VARCHAR 50)
   - description (TEXT)
   - created_at (TIMESTAMP)

---

## 5. Functionality Specifications

### Authentication
- Login with email/password
- Role-based access control
- Session management
- Password hashing (bcrypt)
- One-step verification (password only)

### QR Code Generation
- Unique code generated for each course session
- 20-minute expiration timer
- QR contains: course_id, teacher_id, timestamp, unique_token
- Stored in database with expiration

### QR Code Scanning
- Use device camera (getUserMedia API)
- Decode QR using jsQR library
- Validate QR code existence and expiration
- Mark attendance as "present" in database

### Real-time Updates
- Dashboard auto-refreshes every 30 seconds
- Activity log updates immediately on changes
- Delete notices appear in real-time

### Admin Functions
- Add/Edit/Delete students
- Add/Edit/Delete teachers
- Add/Edit/Delete courses
- Assign teachers to courses
- View all attendance records
- View statistics and reports

### Teacher Functions
- View assigned courses
- Generate QR codes for courses
- View attendance for each course
- Mark students as absent manually

### Student Functions
- Scan QR codes to mark attendance
- View attendance history
- View enrolled courses
- Update profile information

---

## 6. Technical Implementation

### File Structure
```
/qr-attendance-system/
├── index.html
├── login.html
├── register.html
├── admin_dashboard.html
├── teacher_dashboard.html
├── student_dashboard.html
├── settings.html
├── scan_qr.html
├── css/
│   ├── style.css (landing page)
│   ├── login.css
│   ├── register.css
│   ├── admin_dashboard.css
│   ├── teacher_dashboard.css
│   ├── student_dashboard.css
│   └── settings.css
├── js/
│   ├── main.js
│   ├── login.js
│   ├── register.js
│   ├── admin_dashboard.js
│   ├── teacher_dashboard.js
│   ├── student_dashboard.js
│   └── qr_scanner.js
├── php/
│   ├── config.php
│   ├── database.sql
│   ├── auth.php
│   ├── login.php
│   ├── register.php
│   ├── admin_functions.php
│   ├── teacher_functions.php
│   ├── student_functions.php
│   ├── qr_generate.php
│   ├── qr_validate.php
│   └── logout.php
└── assets/
    └── images/
```

### External Libraries
- Bootstrap 5 (CSS framework)
- Poppins & Open Sans fonts (Google Fonts)
- jsQR (QR code scanning)
- QRCode.js (QR code generation)
- Chart.js (Statistics charts)
- Font Awesome (Icons)

---

## 7. Acceptance Criteria

### Landing Page
- [ ] Hero section displays with proper typography
- [ ] All navigation links work
- [ ] Responsive on mobile/tablet/desktop
- [ ] Feature cards display correctly
- [ ] Footer contains all required info

### Authentication
- [ ] Login validates credentials
- [ ] Register creates new user based on role
- [ ] Passwords are securely hashed
- [ ] Sessions persist across pages
- [ ] Logout destroys session

### Admin Dashboard
- [ ] Shows accurate student/teacher counts
- [ ] Add student/teachers successfully
- [ ] Delete notices appear when users deleted
- [ ] Activity log updates in real-time
- [ ] Statistics show added/removed counts
- [ ] All CRUD operations work

### Teacher Dashboard
- [ ] Shows assigned courses
- [ ] Generate QR codes (20-min validity)
- [ ] View attendance per course
- [ ] Present/Absent counts accurate

### Student Dashboard
- [ ] Camera scanner works on mobile
- [ ] QR scan marks attendance as "present"
- [ ] Shows course name after scan
- [ ] Attendance history displays correctly

### General
- [ ] All pages use blue/navy blue/gray color scheme
- [ ] Code is well-commented and easy to understand
- [ ] CSS is separated from HTML
- [ ] JavaScript is separated from HTML
- [ ] Database stores all information correctly
- [ ] Changes reflect automatically on dashboards
