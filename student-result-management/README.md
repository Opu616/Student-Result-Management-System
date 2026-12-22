# StudentHub — UIU Student Result Management System

A PHP and MySQL web application for managing student accounts, entering course marks, and viewing results using the United International University (UIU) grading scale.

## Features

- Role-based login for administrators, teachers, and students.
- Admin dashboard for creating, editing, and deleting student accounts.
- UIU student IDs are validated as exactly 9 digits and stored as text, so leading zeroes are preserved.
- Teachers can enter marks for multiple students and courses.
- Saving marks for an existing student-course pair updates the existing record instead of creating a duplicate (requires the unique database key shown below).
- Students can view published marks, letter grades, grade points, and credit-weighted GPA.
- Responsive interface for desktop and mobile screens.
- Passwords created through student management are stored using PHP password hashing.

## Technology

- PHP 8+
- MySQL 5.7+ or MariaDB
- HTML, CSS, JavaScript
- XAMPP (recommended for local development)

## Project structure

```text
student-result-management/
├── admin/
│   └── students.php
├── config/
│   └── database.php
├── css/
│   └── style.css
├── database/
│   └── schema.sql
├── includes/
│   ├── auth.php
│   ├── footer.php
│   └── header.php
├── js/
│   └── script.js
├── student/
│   └── results.php
├── teacher/
│   └── grades.php
├── dashboard.php
├── index.php
├── login.php
└── logout.php
```

## Run locally with XAMPP

1. Install and open XAMPP.
2. Start **Apache** and **MySQL**.
3. Copy this project folder into `C:\xampp\htdocs\`.
4. Open `http://localhost/phpmyadmin/`.
5. Create a database named `student_result_db`.
6. Select the database, open the **Import** tab, and import `database/schema.sql`.
7. Open `config/database.php` and confirm the host, username, password, and database name match your local MySQL setup.
8. Visit `http://localhost/student-result-management/`.

### Database configuration

The default configuration is intended for a standard local XAMPP installation:

```php
$host = "localhost";
$username = "root";
$password = "";
$database = "student_result_db";
```

Change these values if your local MySQL credentials are different. Never commit real production database passwords to a public repository.

## First-time account setup

The SQL file creates the database tables and sample course records, but does **not** create public demo user accounts.

Create the first administrator account directly in phpMyAdmin. First generate a password hash using a local PHP command:

```bash
php -r "echo password_hash('Choose-A-Strong-Password', PASSWORD_DEFAULT), PHP_EOL;"
```

Then run this SQL, replacing the example name, email, and hash with your own values:

```sql
INSERT INTO users (name, email, password, role)
VALUES (
  'Administrator',
  'admin@example.com',
  'PASTE_THE_GENERATED_PASSWORD_HASH_HERE',
  'admin'
);
```

Sign in with that email and the password you chose. From **Student Management**, the administrator can create student accounts and set their initial passwords. Teachers and students should be created by an administrator.

## Using the application

### Administrator
1. Sign in using the administrator account.
2. Open **Student Management**.
3. Add a student's name, email, 9-digit UIU Student ID, department, trimester, and initial password.
4. Use **Edit** to update a student profile. Leave the password field blank to keep the current password.
5. Use **Delete** to remove a student profile, its saved marks, and its linked student login.

### Teacher
1. Sign in using a teacher account created in the database.
2. Open **Grade Management**.
3. Select a student and course, enter marks from 0 to 100, and save.
4. Saving the same student-course combination again updates the existing mark.

To create a teacher account, an administrator can insert a user with role `teacher` and a PHP-generated password hash, using the same SQL pattern as the administrator setup above.

### Student
1. Sign in using the email and password provided by the administrator.
2. Open **My Results** to view published course marks, grades, grade points, and GPA.

## UIU grading scale

| Marks | Letter grade | Grade point |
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

GPA is calculated as the sum of `(grade point × course credit)` divided by the total credits of courses with published marks. The scale is also provided in `UIU-GRADING-SCALE.txt`.

Reference: [UIU — Grading Performance Evaluation](https://www.uiu.ac.bd/academics/grading-performance-evaluation/).

## Database notes

- The application expects the `users`, `students`, `subjects`, and `marks` tables.
- `students.student_id` must be a character field, not an integer, to preserve leading zeroes.
- `marks` must have a unique constraint on `(student_id, subject_id)` for the update-on-save behavior.
- The included SQL schema creates these tables and a small set of sample subjects.

## Current limitations

- GPA is calculated from the marks currently published; multi-trimester CGPA is not implemented.
- Parent-to-student account linking is not implemented.
- The project is intended as a local academic/demo application, not a production student information system. Before production use, add deployment-specific security controls, HTTPS, stronger audit logging, and formal privacy protections.

## License

This project is available for educational and portfolio use. Add a license file if you want to grant explicit reuse permissions.
