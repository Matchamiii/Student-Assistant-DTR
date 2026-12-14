CREATE DATABASE IF NOT EXISTS student_assistant_dtr CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_assistant_dtr;

CREATE TABLE IF NOT EXISTS roles (
  role_id INT AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(40) NOT NULL UNIQUE
);
INSERT IGNORE INTO roles (role_name) VALUES ('Admin'), ('Student Assistant');

CREATE TABLE IF NOT EXISTS departments (
  department_id INT AUTO_INCREMENT PRIMARY KEY,
  department_name VARCHAR(120) NOT NULL,
  description TEXT NULL
);

CREATE TABLE IF NOT EXISTS students (
  student_id INT AUTO_INCREMENT PRIMARY KEY,
  student_no VARCHAR(40) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  course VARCHAR(100) NULL,
  year_level VARCHAR(30) NULL,
  contact_no VARCHAR(30) NULL,
  department_id INT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(department_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NULL,
  username VARCHAR(80) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  email VARCHAR(150) NULL,
  status ENUM('Active','Inactive','Pending') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE SET NULL,
  FOREIGN KEY (role_id) REFERENCES roles(role_id)
);

CREATE TABLE IF NOT EXISTS schedules (
  schedule_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  location VARCHAR(150) NULL,
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS attendance (
  attendance_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  schedule_id INT NULL,
  attendance_date DATE NOT NULL,
  check_in_time DATETIME NULL,
  check_out_time DATETIME NULL,
  status ENUM('Present','Late','Absent','Incomplete') NOT NULL DEFAULT 'Present',
  remarks VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
  FOREIGN KEY (schedule_id) REFERENCES schedules(schedule_id) ON DELETE SET NULL,
  UNIQUE KEY one_record_per_day (student_id, attendance_date)
);

CREATE TABLE IF NOT EXISTS activity_logs (
  activity_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  student_id INT NULL,
  activity_type VARCHAR(80) NOT NULL,
  description TEXT NULL,
  date_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL,
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  report_type VARCHAR(50) NOT NULL,
  report_date DATE NOT NULL,
  details TEXT NULL,
  status ENUM('Pending','Reviewed','Approved','Rejected') DEFAULT 'Pending',
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

INSERT INTO departments (department_name, description)
SELECT 'General Administration', 'Default department. Edit this from the database as needed.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM departments);

-- Upgrades a database made with the old file (adds the Pending status for registrations).
ALTER TABLE users MODIFY status ENUM('Active','Inactive','Pending') NOT NULL DEFAULT 'Active';

-- Default administrator. Username: admin   Password: Admin@12345
-- Change this password after your first login. An existing 'admin' account is left as it is.
INSERT IGNORE INTO users (username, password_hash, role_id, email)
SELECT 'admin', '$2y$10$9lI69svdj3JmOZjJ.WICDuq.sjB499Z2Ju9/7Ktza.CryKh8U1DxW', role_id, 'admin@example.com'
FROM roles WHERE role_name = 'Admin';
