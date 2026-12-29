-- StudentHub login/session fix
-- Select the student_result_db database in phpMyAdmin before running this file.
-- Run this only if users.session_version does not already exist.
ALTER TABLE users
  ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 0;
