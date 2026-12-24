# StudentHub — UIU Student Result Management System

A PHP 8 + MySQL academic result management project for XAMPP. It includes role-based accounts, student and staff administration, course setup, component-based marks calculation, UIU grades, semester GPA and cumulative CGPA charts.

## Features
- Admin: create/edit/delete student accounts; student IDs are generated automatically when the ID field is left blank (9-digit text, preserving leading zeroes).
- Admin: dedicated Teacher Management page to create teacher login accounts, list teachers and remove teacher accounts; Staff page remains available for broader staff administration.
- Admin: create parent accounts, select existing parent and student profiles from dropdowns to link them, and unlink or delete parent accounts. One parent can be linked to multiple students.
- Parent: sign in and view GPA, CGPA charts and course results only for student profiles linked by an administrator.
- Admin: add/edit courses and configure credit hours.
- Teacher/admin: enter quiz, assignment, midterm, final and attendance scores. The weighted course total is calculated as quiz 10%, assignment 10%, midterm 25%, final 45%, attendance 10%.
- Student: see marks, letter grades, grade points, semester GPA and cumulative CGPA.
- GPA/CGPA line graph: semester GPA and cumulative CGPA across recorded semesters, credit-weighted by course credits.
- Grade change history is stored in `grade_history`; individual component scores and weights are stored in `mark_components`.
- Passwords are stored using PHP `password_hash`; login verifies hashes.

## Install on XAMPP (fresh database)
1. Copy `student-result-management` into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Open `http://localhost/phpmyadmin/`.
4. Import `database/schema.sql` (it creates/selects `student_result_db`).
5. Check `config/database.php`; defaults are host `localhost`, user `root`, blank password, database `student_result_db`.
6. Create an admin password hash in a terminal where PHP is available: `php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT), PHP_EOL;"`
7. In phpMyAdmin run (replace the hash):

```sql
INSERT INTO users(name,email,password,role)
VALUES('Administrator','admin@example.com','PASTE_HASH_HERE','admin');
```

8. Open `http://localhost/student-result-management/` and sign in with the admin email and password you chose.

## Existing database upgrade
If your previous version already has the old `users`, `students`, `subjects`, and `marks` tables, **do not import `schema.sql` as a replacement**. Back up the database, then run `database/upgrade_existing.sql` once in phpMyAdmin. The migration also extends the `users.role` enum to include `parent`. This script assumes the previous marks unique key is named `uq_marks_student_subject` and that `marks` does not yet have the new semester/audit columns. If you have already partially upgraded, review the script and skip statements for columns/indexes that already exist.

## Workflows
- Admin → Students: add a student. Leave the Student ID blank to auto-generate a unique 9-digit ID; you may also enter a valid 9-digit ID manually.
- Admin → Teachers: create teacher accounts directly. Admin → Staff: manage teacher/admin accounts.
- Admin → Courses: configure course code, name and credit.
- Grades: choose a student, course and semester; enter all five component scores out of 100. The fixed weights total 100%.
- Student → My Results: view course details and GPA/CGPA graph. Semester labels are sorted as recorded in the database; use consistent labels such as `Spring 2026`, `Summer 2026`, `Fall 2026` for sensible ordering.

## UIU grading scale used in this project
| Marks | Grade | Grade point |
|---:|:---:|---:|
| 90–100 | A | 4.00 |
| 86–89 | A− | 3.67 |
| 82–85 | B+ | 3.33 |
| 78–81 | B | 3.00 |
| 74–77 | B− | 2.67 |
| 70–73 | C+ | 2.33 |
| 66–69 | C | 2.00 |
| 62–65 | C− | 1.67 |
| 58–61 | D+ | 1.33 |
| 55–57 | D | 1.00 |
| 0–54 | F | 0.00 |

GPA = sum(grade point × course credit) / sum(course credits). CGPA is calculated cumulatively across all semesters with recorded results. This project is an academic/demo application; confirm current institutional policies before using it for official records.

## Notes
- `schema.sql` is the complete schema for a fresh install; `upgrade_existing.sql` is a one-time migration for the earlier version.
- The graph uses Chart.js from a CDN, so the graph requires an internet connection when viewing the page. The interface uses Google Fonts as progressive enhancement; it falls back to system fonts if offline. The rest of the PHP app runs locally.
- Parent/student linking is implemented in Admin → Parents. For an existing parent, submit the same parent email with another student ID to add another link; leave the password blank to keep the existing password. If you already ran the earlier upgrade script before parent linking was added, run `database/parent_link_upgrade.sql` once.
- Test on a local copy before using real student data. Add HTTPS, stronger operational security, backups and privacy controls before deployment.


## Teacher and parent linking fix (existing database)
If you are upgrading an existing installation, back up your database and run `database/teacher_parent_fix.sql` once in phpMyAdmin after selecting `student_result_db`. This ensures the teacher and parent-link tables exist, enables the `parent` role, and backfills missing teacher profile rows. Then replace the old project folder with this updated project folder. The Admin navigation now has a dedicated **Teachers** page and the **Parents** page has separate steps to create a parent account and link it to a student using profile dropdowns.

## UIU assessment and attendance calculation (updated)

The assessment entry page uses this 100-mark structure:

- Midterm: 30 marks.
- Final: 40 marks.
- Class tests: 20 marks, calculated as the average of the best 3 scores out of 4 CTs (each CT is entered out of 20).
- Attendance: 5 marks across 24 classes. Attendance marks = attended classes / 24 × 5. For example, 4 missed classes means 20/24 × 5 = 4.17/5.
- Assignment: 5 marks.

Total = Midterm + Final + best-three CT average + attendance marks + assignment, out of 100.

### Existing database upgrade

Back up `student_result_db` in phpMyAdmin first. Select the `student_result_db` database, choose **Import**, select `database/assessment_attendance_upgrade.sql`, and click **Import/Go**. This creates the component/history tables if they do not exist and uses signed `INT(11)` keys to match the existing database structure. It does not delete student or result records.

The student/parent result report includes semester GPA/CGPA, course result graphs, and attendance percentage graphs. Admins and teachers can select a student from the Analytics page; students see their own report, and parents see only linked student reports.


## Login with a student ID
Students can sign in using either their registered email address or the Student ID stored in the `students.student_id` field, together with the same account password. The login resolves the student ID to its linked `users` account. Admin, teacher and parent accounts continue to sign in with their registered email address. No database migration is required for this feature.


## First-time administrator setup (empty users table)

If your `student_result_db` already has the project tables but the `users` table contains zero rows, copy this updated project folder into `C:\\xampp\\htdocs\\student-result-management`, then open:

`http://localhost/student-result-management/admin_setup.php`

Enter your name, email and a password of at least 10 characters to create the first admin account. The page is automatically locked once any user account exists. After successfully creating the admin account, **delete `admin_setup.php`** from the project folder, then sign in at `http://localhost/student-result-management/login.php`.

Do not run `schema.sql` again over an existing database just to create an admin account; the setup page inserts only the first admin user and does not delete or rebuild tables.
