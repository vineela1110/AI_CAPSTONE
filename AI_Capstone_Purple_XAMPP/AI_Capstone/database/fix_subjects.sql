
USE ai_timetable;

ALTER TABLE subjects
ADD COLUMN name VARCHAR(120) NULL,
ADD COLUMN code VARCHAR(20) NULL,
ADD COLUMN faculty_id INT NULL,
ADD COLUMN sessions_per_week INT NOT NULL DEFAULT 3,
ADD COLUMN students INT NOT NULL DEFAULT 60;

UPDATE subjects
SET name = subject,
    code = CONCAT('OLD-', LPAD(id, 3, '0'));

INSERT INTO faculty (name, department)
SELECT DISTINCT s.faculty, 'Department not specified'
FROM subjects s
LEFT JOIN faculty f ON f.name = s.faculty
WHERE f.id IS NULL AND s.faculty <> '';

UPDATE subjects s
JOIN faculty f ON f.name = s.faculty
SET s.faculty_id = f.id;

ALTER TABLE subjects
MODIFY name VARCHAR(120) NOT NULL,
MODIFY code VARCHAR(20) NOT NULL,
MODIFY faculty_id INT NOT NULL,
ADD UNIQUE KEY uq_subject_code (code),
ADD CONSTRAINT fk_subject_faculty
FOREIGN KEY (faculty_id) REFERENCES faculty(id)
ON UPDATE CASCADE ON DELETE RESTRICT;
