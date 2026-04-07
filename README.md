# Online Leave Application System 🎓

A modern, responsive, and paperless leave management platform designed for students and teachers. This system streamlines the process of applying for, reviewing, and tracking leave applications with integrated attendance tracking.

## 🚀 Key Features

### For Students 🧑‍🎓
- **Secure Authentication**: Register and login to your personal dashboard.
- **Leave Application**: Apply for 'Normal' or 'Emergency' leave.
- **Attendance-Based Eligibility**:
    - **>= 75% Attendance**: Eligible for all leave types.
    - **< 75% Attendance**: Eligibility restricted to **Emergency Leave** only.
- **Document Upload**: Attach supporting documents (PDF, DOC, DOCX) for leave requests.
- **Real-time Tracking**: Monitor the status of your applications (Pending, Approved, Rejected).
- **Attendance Overview**: View your attendance percentage and total classes.

### For Teachers 👨‍🏫
- **Teacher Dashboard**: Overview of all pending leave applications.
- **Leave Review**: Approve or reject leave requests with optional remarks.
- **Attendance Management**: Mark and update student attendance.
- **Secure Access**: Dedicated login for faculty members.

## 🛠️ Tech Stack
- **Frontend**: HTML5, Vanilla CSS, Vanilla JavaScript (Modern Dark Theme).
- **Backend**: PHP (7.4+).
- **Database**: MySQL.
- **Authentication**: Secure password hashing (bcrypt).

## 📂 Project Structure

```text
online-leave-application/
├── ajax/               # Frontend API endpoints for async updates
├── assets/             # CSS, JS, and Image assets
├── config/             # Database configuration
├── includes/           # Core logic, auth, and helper functions
├── student/            # Student module pages
├── teacher/            # Teacher module pages
├── uploads/            # Storage for leave documents (protected)
└── database.sql        # Database schema and seed data
```

## ⚙️ Getting Started

### Prerequisites
- **Web Server**: XAMPP, WAMP, or any Apache/NGINX server with PHP support.
- **PHP Version**: 7.4 or higher.
- **Database**: MySQL/MariaDB.

### Installation Steps

1. **Clone/Download**: Download the project files into your server's root directory (e.g., `htdocs`).
2. **Database Setup**:
   - Open PHPMyAdmin or your preferred MySQL client.
   - Create a new database named `leave_system`.
   - Import the `database.sql` file provided in the root directory.
3. **Configuration**:
   - Open `config/db.php`.
   - Update `DB_USER` and `DB_PASS` if they differ from your local MySQL setup.
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'leave_system');
   ```
4. **Run**: Access the project in your browser via `http://localhost/online-leave-application/index.php`.

## 🔑 Test Credentials

| Role | Email | Password |
| :--- | :--- | :--- |
| **Teacher** | `teacher@school.com` | `password` |
| **Student** | `rahul@student.com` | `student123` |
| **Student** | `priya@student.com` | `student123` |

## 📜 License
This project is for academic/demonstration purposes.
