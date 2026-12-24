-- Run this only if the older project database was already upgraded before
-- parent login/linking was added. Select student_result_db in phpMyAdmin first.
ALTER TABLE users MODIFY role ENUM('admin','teacher','student','parent') NOT NULL;
CREATE TABLE IF NOT EXISTS parent_student (
  parent_user_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (parent_user_id, student_id),
  CONSTRAINT fk_parent_student_parent FOREIGN KEY (parent_user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_parent_student_student FOREIGN KEY (student_id)
    REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;
