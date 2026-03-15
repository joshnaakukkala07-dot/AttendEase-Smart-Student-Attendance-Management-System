CREATE DATABASE IF NOT EXISTS attendance_system;
USE attendance_system;

CREATE TABLE Students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    roll_number VARCHAR(50) UNIQUE NOT NULL,
    class VARCHAR(50) NOT NULL,
    section VARCHAR(10) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE Teachers (
    teacher_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

CREATE TABLE Classes (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL,
    section VARCHAR(10) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    teacher_id INT,
    FOREIGN KEY (teacher_id) REFERENCES Teachers(teacher_id) ON DELETE SET NULL
);

CREATE TABLE Attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    class_id INT,
    date DATE NOT NULL,
    status ENUM('Present', 'Absent') NOT NULL,
    FOREIGN KEY (student_id) REFERENCES Students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES Classes(class_id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (student_id, class_id, date)
);

CREATE TABLE Admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'Admin'
);

-- Note: Passwords are in plain text for simplicity in this DBMS project context.
-- In a production environment, use PHP's password_hash() and password_verify().

-- Insert Sample Admin
INSERT INTO Admin (name, email, password, role) VALUES 
('System Admin', 'admin@school.com', 'admin123', 'Principal');

-- Insert Sample Teachers
INSERT INTO Teachers (name, subject, email, password) VALUES 
('John Doe', 'Mathematics', 'john@school.com', 'teacher123'),
('Jane Smith', 'Physics', 'jane@school.com', 'teacher123');

-- Insert Sample Classes
INSERT INTO Classes (class_name, section, subject, teacher_id) VALUES 
('10th Grade', 'A', 'Mathematics', 1),
('10th Grade', 'A', 'Physics', 2),
('11th Grade', 'B', 'Mathematics', 1);

-- Insert Sample Students
INSERT INTO Students (name, roll_number, class, section, email, password) VALUES 
('Alice Johnson', '10A01', '10th Grade', 'A', 'alice@student.com', 'student123'),
('Bob Williams', '10A02', '10th Grade', 'A', 'bob@student.com', 'student123'),
('Charlie Brown', '10A03', '10th Grade', 'A', 'charlie@student.com', 'student123'),
('David Miller', '11B01', '11th Grade', 'B', 'david@student.com', 'student123');

-- Insert Sample Attendance
INSERT INTO Attendance (student_id, class_id, date, status) VALUES 
(1, 1, CURDATE() - INTERVAL 1 DAY, 'Present'),
(2, 1, CURDATE() - INTERVAL 1 DAY, 'Absent'),
(3, 1, CURDATE() - INTERVAL 1 DAY, 'Present'),
(1, 2, CURDATE() - INTERVAL 1 DAY, 'Present'),
(2, 2, CURDATE() - INTERVAL 1 DAY, 'Present'),
(3, 2, CURDATE() - INTERVAL 1 DAY, 'Absent');
