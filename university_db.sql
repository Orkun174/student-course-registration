-- Student Course Registration & Management System
-- Database structure and sample data

CREATE DATABASE IF NOT EXISTS university_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE university_db;

-- Drop the child table first because of the foreign key
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS courses;

-- --------------------------------------------------------
-- Table: courses
-- --------------------------------------------------------
CREATE TABLE courses (
    course_id   INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(10)  NOT NULL UNIQUE,
    course_name VARCHAR(100) NOT NULL,
    instructor  VARCHAR(100) NOT NULL,
    credits     INT          NOT NULL CHECK (credits > 0),
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- --------------------------------------------------------
-- Table: students (each student is registered to one course)
-- --------------------------------------------------------
CREATE TABLE students (
    student_id    INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    phone         VARCHAR(20)  NULL,
    course_id     INT          NOT NULL,
    registered_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_students_course
        FOREIGN KEY (course_id) REFERENCES courses (course_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE = InnoDB;

-- --------------------------------------------------------
-- Sample data
-- --------------------------------------------------------
INSERT INTO courses (course_code, course_name, instructor, credits) VALUES
('CS101',  'Introduction to Programming', 'Dr. Ayse Yilmaz',  4),
('CS202',  'Data Structures',             'Dr. Mehmet Kaya',  4),
('WEB301', 'Web Design and Programming',  'Dr. Elif Demir',   3),
('DB305',  'Database Management Systems', 'Dr. Can Ozturk',   3),
('MATH201','Discrete Mathematics',        'Dr. Zeynep Arslan',3);

INSERT INTO students (first_name, last_name, email, phone, course_id) VALUES
('Ali',     'Sahin',   'ali.sahin@example.com',     '0532 111 2233', 1),
('Selin',   'Koc',     'selin.koc@example.com',     '0533 222 3344', 3),
('Emre',    'Aydin',   'emre.aydin@example.com',    NULL,            2),
('Deniz',   'Celik',   'deniz.celik@example.com',   '0534 333 4455', 3),
('Burak',   'Yildiz',  'burak.yildiz@example.com',  '0535 444 5566', 4),
('Ece',     'Polat',   'ece.polat@example.com',     NULL,            1),
('Kaan',    'Erdogan', 'kaan.erdogan@example.com',  '0536 555 6677', 3),
('Merve',   'Kurt',    'merve.kurt@example.com',    '0537 666 7788', 5);
