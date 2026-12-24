-- Run ONLY if you already have the older StudentHub database.
-- Back up student_result_db first. Run this in phpMyAdmin after selecting the database.
ALTER TABLE users MODIFY role ENUM('admin','teacher','student','parent') NOT NULL;
CREATE TABLE IF NOT EXISTS teachers (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id INT UNSIGNED NOT NULL UNIQUE,department VARCHAR(150) DEFAULT '',FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB;
ALTER TABLE marks ADD COLUMN semester VARCHAR(80) NOT NULL DEFAULT 'Unspecified';
ALTER TABLE marks ADD COLUMN updated_by INT UNSIGNED NULL;
ALTER TABLE marks ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE marks DROP INDEX uq_marks_student_subject;
ALTER TABLE marks ADD UNIQUE KEY uq_student_subject_semester(student_id,subject_id,semester);
ALTER TABLE marks ADD CONSTRAINT fk_marks_editor FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL;
CREATE TABLE IF NOT EXISTS mark_components (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,mark_id INT UNSIGNED NOT NULL,component_type ENUM('quiz','assignment','midterm','final','attendance','other') NOT NULL,component_name VARCHAR(100) NOT NULL,score DECIMAL(6,2) NOT NULL,max_score DECIMAL(6,2) NOT NULL,weight DECIMAL(6,2) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(mark_id) REFERENCES marks(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS grade_history (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,mark_id INT UNSIGNED NOT NULL,old_marks DECIMAL(5,2) NULL,new_marks DECIMAL(5,2) NOT NULL,changed_by INT UNSIGNED NULL,changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(mark_id) REFERENCES marks(id) ON DELETE CASCADE,FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS parent_student (parent_user_id INT UNSIGNED NOT NULL,student_id INT UNSIGNED NOT NULL,PRIMARY KEY(parent_user_id,student_id),FOREIGN KEY(parent_user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(student_id) REFERENCES students(id) ON DELETE CASCADE) ENGINE=InnoDB;
