-- Run once in phpMyAdmin after selecting student_result_db.
-- This is safe for an already-upgraded StudentHub database.
ALTER TABLE users MODIFY role ENUM('admin','teacher','student','parent') NOT NULL;
CREATE TABLE IF NOT EXISTS teachers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  department VARCHAR(150) DEFAULT '',
  CONSTRAINT fk_teachers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS parent_student (
  parent_user_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (parent_user_id, student_id),
  CONSTRAINT fk_parent_student_parent FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_parent_student_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- Backfill teacher profile rows for teacher accounts created before this fix.
INSERT IGNORE INTO teachers (user_id, department)
SELECT id, '' FROM users WHERE role='teacher';
