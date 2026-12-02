CREATE DATABASE IF NOT EXISTS ai_timetable CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_timetable;

CREATE TABLE IF NOT EXISTS faculty (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  department VARCHAR(100) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  capacity INT NOT NULL DEFAULT 60,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  faculty_id INT NOT NULL,
  batch VARCHAR(50) NOT NULL,
  sessions_per_week INT NOT NULL DEFAULT 3,
  students INT NOT NULL DEFAULT 60,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_subject_faculty FOREIGN KEY (faculty_id) REFERENCES faculty(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS timetable_entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  room_id INT NOT NULL,
  batch VARCHAR(50) NOT NULL,
  day_name VARCHAR(15) NOT NULL,
  period_no TINYINT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_entry_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  CONSTRAINT fk_entry_faculty FOREIGN KEY (faculty_id) REFERENCES faculty(id) ON DELETE CASCADE,
  CONSTRAINT fk_entry_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  INDEX idx_slot (day_name, period_no)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS schedule_runs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  algorithm VARCHAR(40) NOT NULL,
  conflict_count INT NOT NULL DEFAULT 0,
  quality_score DECIMAL(5,2) NOT NULL DEFAULT 0,
  sessions_count INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Demo data is inserted only when the tables are empty.
INSERT INTO faculty (name, department)
SELECT * FROM (SELECT 'Dr. Anitha' AS name, 'Computer Science' AS department) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM faculty LIMIT 1);
INSERT INTO faculty (name, department)
SELECT 'Mr. Rahul', 'Computer Science' WHERE (SELECT COUNT(*) FROM faculty) < 2;
INSERT INTO faculty (name, department)
SELECT 'Ms. Priya', 'Information Technology' WHERE (SELECT COUNT(*) FROM faculty) < 3;

INSERT INTO rooms (name, capacity)
SELECT * FROM (SELECT 'Room 101' AS name, 60 AS capacity) AS tmp
WHERE NOT EXISTS (SELECT 1 FROM rooms LIMIT 1);
INSERT INTO rooms (name, capacity) SELECT 'Room 102', 60 WHERE (SELECT COUNT(*) FROM rooms) < 2;
INSERT INTO rooms (name, capacity) SELECT 'Computer Lab 1', 40 WHERE (SELECT COUNT(*) FROM rooms) < 3;

INSERT INTO subjects (name, code, faculty_id, batch, sessions_per_week, students)
SELECT 'Database Management Systems', 'CS301', (SELECT id FROM faculty ORDER BY id LIMIT 1), 'CSE-III-A', 3, 55
WHERE NOT EXISTS (SELECT 1 FROM subjects LIMIT 1);
INSERT INTO subjects (name, code, faculty_id, batch, sessions_per_week, students)
SELECT 'Operating Systems', 'CS302', (SELECT id FROM faculty ORDER BY id LIMIT 1,1), 'CSE-III-A', 3, 55
WHERE (SELECT COUNT(*) FROM subjects) < 2 AND (SELECT COUNT(*) FROM faculty) >= 2;
INSERT INTO subjects (name, code, faculty_id, batch, sessions_per_week, students)
SELECT 'Computer Networks', 'CS303', (SELECT id FROM faculty ORDER BY id LIMIT 2,1), 'CSE-III-B', 3, 40
WHERE (SELECT COUNT(*) FROM subjects) < 3 AND (SELECT COUNT(*) FROM faculty) >= 3;
