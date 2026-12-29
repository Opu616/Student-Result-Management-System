STUDENTHUB - UIU STUDENT RESULT MANAGEMENT SYSTEM
================================================

WHAT CHANGED
- Colorful, responsive interface with separate teacher and student dashboards.
- Teacher can enter and update marks for each student and subject.
- Student sees results only after marks have been saved.
- UIU grading scale is used for letter grades and GPA.
- Student IDs use the usual 9-digit numeric format, for example 011253188.
- CSS paths work on pages inside the teacher and student folders.
- Admin-only Student Management page can add, edit and delete student accounts.
- Creating a student also creates their login account with a securely hashed password.
- UIU Student IDs are validated as exactly 9 digits; leading zeroes are preserved.

INSTALLATION
1. Extract the folder named student-result-management into C:\xampp\htdocs\
2. Start Apache and MySQL from XAMPP.
3. Open http://localhost/phpmyadmin/
4. Select the existing database: student_result_db.
5. Keep your existing users, students, subjects and marks tables/data. Do not recreate them.
6. If the demo student's ID is still STU-001, run this once in the database SQL tab:
   UPDATE students SET student_id='011253188' WHERE student_id='STU-001';
7. If you want to change the demo ID, run: UPDATE students SET student_id='011253188' WHERE student_id='STU-001';
8. Open http://localhost/student-result-management/

DEMO ACCOUNTS
Admin:   admin@gmail.com / admin123
Teacher: teacher@gmail.com / teacher123
Student: student@gmail.com / student123
Parent:  parent@gmail.com / parent123

STUDENT MANAGEMENT (ADMIN)
1. Sign in as admin@gmail.com / admin123.
2. Open Student Management from the top navigation or admin dashboard.
3. Add a student's name, email, 9-digit UIU Student ID, department, trimester and initial password.
4. The new student can sign in with the email and password you created.
5. Use Edit to change the Student ID or profile details. Leave the password blank to keep it unchanged.
6. Delete removes the student login, profile and saved marks after confirmation.

TEST THE RESULT WORKFLOW
1. Sign in as teacher@gmail.com / teacher123.
2. Click "Enter student marks".
3. Select 011253188 (Student One), choose a subject, enter marks out of 100, and save.
4. Log out.
5. Sign in as student@gmail.com / student123.
6. Open My Results to see the grade and GPA based on the saved marks.

UIU OFFICIAL GRADING SCALE
Marks      Letter Grade    Grade Point
90-100     A               4.00
86-89      A-              3.67
82-85      B+              3.33
78-81      B               3.00
74-77      B-              2.67
70-73      C+              2.33
66-69      C               2.00
62-65      C-              1.67
58-61      D+              1.33
55-57      D               1.00
0-54       F               0.00

GPA is credit-weighted over subjects with marks. Multi-semester CGPA, parent-child
linking and full user administration are not implemented in this version.

DATABASE REQUIREMENTS
The project expects these existing tables:
- users: id, name, email, password, role, created_at
- students: id, user_id, student_id, department, semester
- subjects: id, subject_code, subject_name, credit
- marks: id, student_id, subject_id, marks, comments
The marks table needs a UNIQUE constraint on (student_id, subject_id) so an
existing subject mark can be updated instead of duplicated.

SECURITY NOTE
The sample passwords are for local coursework testing only. Change them before
using real personal data. The login page upgrades the supplied demo plain-text
passwords to password hashes after a successful login.


UPDATE — SEARCH, NOTIFICATIONS & 10-DIGIT STUDENT IDS

- Header search now searches student profiles, subjects and accessible results based on the signed-in role.
- Notification bell opens recent result updates from the last 7 days.
- New student IDs can be 10 digits; existing 9-digit IDs remain accepted for backward compatibility.
- New auto-generated IDs use 10 digits.

For an EXISTING database, import database/student_id_10_digit_upgrade.sql in phpMyAdmin:
1. Select the student_result_db database.
2. Open Import and choose student_id_10_digit_upgrade.sql.
3. Click Import. This changes the student_id column to VARCHAR(10) and preserves existing IDs.

For a fresh database, database/schema.sql already uses VARCHAR(10).

VISUAL UPDATE (2026-12-28)
- Light transparent glassmorphism theme across authenticated portal pages.
- Responsive Crystal Gateway login page with education-inspired CSS 3D motion.
- Floating graduation cap, books, trophy, ambient glass orbs and gentle pointer depth.
- Reduced-motion accessibility support and readability-first contrast.
- Existing PHP authentication, database queries and academic calculations retained.

PASSWORD RECOVERY (GMAIL SMTP)
1. Import database/password_reset_upgrade.sql in phpMyAdmin after selecting student_result_db.
   If users.session_version already exists, remove/skip the first ALTER TABLE statement.
2. Copy config/mail.local.example.php to config/mail.local.php.
3. In config/mail.local.php, enter your Gmail address and its 16-character Google App Password.
   Do not use your normal Gmail password. Enable Google 2-Step Verification first.
4. Keep config/mail.local.php private. It is excluded by .gitignore.
5. Confirm $appBaseUrl is http://localhost/student-result-management for this XAMPP folder.
6. Open the login page and select Forgot password? Use the registered account email.
7. The email contains a one-time reset link valid for 15 minutes.

Password recovery is available to all four account roles through their registered email.
Reset tokens are random, stored as SHA-256 hashes, expire after 15 minutes and are single-use.
Requests are rate-limited, forms use CSRF tokens, passwords are hashed, and a password reset
increments users.session_version to invalidate existing authenticated sessions.
The reset log records requests and successful resets. Configure SMTP before testing delivery.

DEVELOPER & CONTACT
-------------------
For more updates or contact, visit GitHub: https://github.com/Opu616
Developer handle: Opu616
