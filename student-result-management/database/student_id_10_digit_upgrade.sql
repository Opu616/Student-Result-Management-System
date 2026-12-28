-- StudentHub: allow 10-digit UIU student IDs. Existing IDs remain unchanged.
USE student_result_db;
ALTER TABLE students MODIFY student_id VARCHAR(10) NOT NULL;
