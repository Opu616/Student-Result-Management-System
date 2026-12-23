-- StudentHub assessment + attendance upgrade for the existing database.
-- Back up student_result_db before importing this file.
-- Uses signed INT(11) foreign-key columns to match the existing users/students
-- structure shown in the project's phpMyAdmin screenshots.

CREATE TABLE IF NOT EXISTS teachers (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  department VARCHAR(150) DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_teachers_user_id (user_id),
  CONSTRAINT fk_teachers_user_assessment FOREIGN KEY (user_id)
    REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS parent_student (
  parent_user_id INT(11) NOT NULL,
  student_id INT(11) NOT NULL,
  PRIMARY KEY (parent_user_id, student_id),
  KEY idx_parent_student_student_id (student_id),
  CONSTRAINT fk_parent_student_parent_assessment FOREIGN KEY (parent_user_id)
    REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_parent_student_student_assessment FOREIGN KEY (student_id)
    REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS mark_components (
  id INT(11) NOT NULL AUTO_INCREMENT,
  mark_id INT(11) NOT NULL,
  component_type ENUM('quiz','assignment','midterm','final','attendance','other') NOT NULL,
  component_name VARCHAR(100) NOT NULL,
  score DECIMAL(7,2) NOT NULL,
  max_score DECIMAL(7,2) NOT NULL,
  weight DECIMAL(7,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mark_components_mark_id (mark_id),
  CONSTRAINT fk_assessment_component_mark FOREIGN KEY (mark_id)
    REFERENCES marks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS grade_history (
  id BIGINT(20) NOT NULL AUTO_INCREMENT,
  mark_id INT(11) NOT NULL,
  old_marks DECIMAL(7,2) DEFAULT NULL,
  new_marks DECIMAL(7,2) NOT NULL,
  changed_by INT(11) DEFAULT NULL,
  changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_grade_history_mark_id (mark_id),
  KEY idx_grade_history_changed_by (changed_by),
  CONSTRAINT fk_assessment_history_mark FOREIGN KEY (mark_id)
    REFERENCES marks(id) ON DELETE CASCADE,
  CONSTRAINT fk_assessment_history_user FOREIGN KEY (changed_by)
    REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ensure teacher accounts already in users have corresponding staff profiles.
INSERT IGNORE INTO teachers (user_id, department)
SELECT id, '' FROM users WHERE role = 'teacher';
