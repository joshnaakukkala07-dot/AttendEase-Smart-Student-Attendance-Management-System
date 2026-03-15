# Student Attendance Management Portal

A web-based Student Attendance Management Portal built with PHP, MySQL, and HTML/CSS. Features role-based access for Admin, Teachers, and Students to automate attendance tracking, calculate real-time analytics, and eliminate paper registers.

## 📑 Table of Contents
- [About the Project](#about-the-project)
- [Technical Stack](#technical-stack)
- [System Architecture](#system-architecture)
- [Features & Working](#features--working)
- [File Structure](#file-structure)
- [Installation & Setup](#installation--setup)
- [Future Enhancements](#future-enhancements)

## 📌 About the Project
In many educational institutions, student attendance is still recorded manually utilizing paper-based registers. This traditional approach is prone to significant drawbacks, including loss of instructional time, proxy attendance, and human error when compiling monthly attendance metrics.

The **Student Attendance Management Portal** digitalizes this entire workflow. It provides distinct, secure dashboards for Administrators, Teachers, and Students. Teachers can log in securely to mark the presence or absence of their students via a digital matrix. The system automatically computes aggregate attendance percentages in real time, preventing administrative bottlenecks at the end of academic terms, while students remain continuously informed regarding their standing.

## 🛠️ Technical Stack
**Frontend:**
- HTML5 (Semantic Structure)
- CSS3 (Custom Styling & Responsive Design)
- Vanilla JavaScript (Form Validations & UI Interactivity)

**Backend:**
- PHP 7.x/8.x (Core Application Logic, Session Management, RBAC)

**Database:**
- MySQL / MariaDB (Relational Data Storage, Structured Schemas)

**Architecture:**
- Three-Tier Architecture (Presentation, Business Logic, Data Layers)

## 🏛️ System Architecture
The portal leverages a classical **Three-Tier Architecture** ensuring high security, separation of concerns, and maintainability.

1. **Presentation Layer (Client-Side):** Developed using native HTML5, CSS3, and JavaScript to deliver a lightweight, highly responsive user interface tailored for browsers.
2. **Business Logic Layer (Server-Side):** Built with PHP. It processes all business rules, including HTTP request interception, secure session management, role-based access control, and mathematical aggregation of attendance data.
3. **Data Access Layer (Database):** Hosted on MySQL. The PHP backend communicates securely with the database via PDO or MySQLi using parameterized queries to prevent SQL Injection attacks.

## 🚀 Features & Working
The system workflows are segmented by three core user roles:

### 1. Admin Module
- **User Provisioning:** Create, manage, and delete profiles for Students and Teachers with secure password hashing (bcrypt).
- **System Configuration:** Setup academic terms, courses, and classes.
- **Master Metrics:** Oversee global attendance reports to monitor compliance across the institution.

### 2. Teacher Module
- **Attendance Execution:** Rapidly record daily attendance via a highly optimized grid interface (Present/Absent/Late toggles).
- **Record Modification:** Correct errant attendance logs within an allowable timeframe.
- **Class Analytics:** View dynamically generated default lists of students falling below required attendance thresholds.

### 3. Student Module
- **Read-Only Dashboard:** A highly transparent, self-service portal to monitor personal attendance.
- **Percentage Tracking:** Instantly view aggregated subject-wise metrics—Total Classes Held vs. Attended.
- **Detailed Logs:** Access exact dates of specific absences to prevent disputes.

## 📂 File Structure
```text
attendance-system/
├── admin/                  # Admin dashboard and management logic
│   └── dashboard.php
├── config/                 # Database connection & global constants
│   └── db.php
├── css/                    # Centralized styling logic
│   └── styles.css
├── student/                # Student read-only metrics and views
│   └── dashboard.php
├── teacher/                # Faculty operations and attendance marking
│   └── dashboard.php
├── documentation.md        # Comprehensive Academic Project Documentation
├── database.sql            # Master database schema and dummy data
├── index.html              # Main landing page / Login View
├── login.php               # Authentication & session generation logic
├── logout.php              # Session destruction and redirection
└── README.md               # Project overview and setup instructions (You are here)
```

## ⚙️ Installation & Setup
To run this project locally on your machine, follow these steps:

1. **Prerequisites:** Ensure you have a local server environment like XAMPP, WAMP, or LAMP installed.
2. **Clone the Repository:**
   ```bash
   git clone https://github.com/yourusername/attendance-system.git
   ```
3. **Move Files:** Place the extracted folder into your local server's public directory:
   - For XAMPP: `htdocs/`
   - For WAMP: `www/`
4. **Database Configuration:**
   - Open phpMyAdmin (`http://localhost/phpmyadmin`).
   - Create a new database named `attendance_db` (or whatever is defined in your `config/db.php`).
   - Import the `database.sql` file provided in the repository to generate tables.
5. **Environment Configuration:** Check `config/db.php` and update the database credentials (username, password, database name) if they differ from your local setup.
6. **Launch:** Open your browser and navigate to: `http://localhost/attendance-system`

## 🔮 Future Enhancements
- Integration of Biometric/RFID scanners for automated data entry.
- Background CRON jobs coupled with SMS/Email APIs to alert parents of strict absences.
- Machine Learning models to predict chronic absenteeism based on semester pipeline data.
- React Native / Flutter mobile application wrappers for dedicated Push Notifications.
