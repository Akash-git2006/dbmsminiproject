
DROP DATABASE IF EXISTS timetable_db;
CREATE DATABASE timetable_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE timetable_db;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(200) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','teacher','student') NOT NULL,
  phone VARCHAR(30),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  title VARCHAR(200) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE classrooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  capacity INT DEFAULT 30
);

CREATE TABLE timetable (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  teacher_id INT NOT NULL,
  classroom_id INT NOT NULL,
  day ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  semester VARCHAR(50) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE CASCADE
);
)
INSERT INTO users (name, email, password, role, phone)
VALUES ('Super Admin', 'admin@example.com', 
        '$2y$10$wHqkXkq0Cq2z1Q8jv7Z7yOzvM3R0dGBgYz5Kq1lQbZ9H1mM8u0W6a', -- hash for Admin@123
        'admin', '9999999999');

INSERT INTO users (name,email,password,role,phone) VALUES
('John Teacher','teacher1@example.com','$2y$10$7gQ1uWvWbqzv6hJ5o6uV2u3rVfXlBE9eG1bIv8h9yJ0rFQ0W9bZq','teacher','8888888888'),
('Anita Student','student1@example.com','$2y$10$7gQ1uWvWbqzv6hJ5o6uV2u3rVfXlBE9eG1bIv8h9yJ0rFQ0W9bZq','student','7777777777');

INSERT INTO subjects (code,title) VALUES ('CS101','Computer Science I'), ('MA101','Calculus I');
INSERT INTO classrooms (name, capacity) VALUES ('Room A',40), ('Room B',30);
