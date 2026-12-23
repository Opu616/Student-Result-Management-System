# StudentHub — Student Result Management System

A PHP and MySQL web application for managing students, teachers, courses, assessment marks, and academic results. Built as an academic project using XAMPP.

<p align="center">
  <strong>PHP · MySQL · HTML · CSS · JavaScript</strong>
</p>

## Overview

StudentHub provides role-based access for administrators, teachers, students, and parents. It brings student administration, course setup, marks entry, and academic performance reporting into one application.

## Features

- **Role-based login** for administrators, teachers, students, and parents.
- **Student management:** create, update, and remove student accounts; generate or enter student IDs.
- **Student ID login:** students can sign in using their registered email address or student ID with their account password.
- **Teacher management:** create and manage teacher accounts.
- **Parent access:** link parent accounts to student profiles and restrict parent reports to linked students.
- **Course management:** configure course codes, names, and credit hours.
- **Assessment management:** enter midterm, final, class test, attendance, and assignment marks.
- **Academic results:** calculate course totals, letter grades, grade points, semester GPA, and cumulative CGPA.
- **Performance analytics:** view GPA/CGPA trends and attendance visualizations.
- **Grade history:** retain grade-change and assessment-component records.

## Technology Stack

| Layer | Technologies |
|---|---|
| Backend | PHP 8 |
| Database | MySQL |
| Frontend | HTML, CSS, JavaScript |
| Charts | Chart.js |
| Local development | XAMPP |
| Database administration | phpMyAdmin |

## Project Structure

The application is located in the `student-result-management/` directory.

```text
Student-Result-Management-System/
└── student-result-management/
    ├── admin/
    ├── config/
    ├── css/
    ├── database/
    ├── includes/
    ├── js/
    ├── student/
    ├── teacher/
    ├── dashboard.php
    ├── index.php
    ├── login.php
    └── README.md
```

## Run Locally with XAMPP

1. Install and open [XAMPP](https://www.apachefriends.org/).
2. Start **Apache** and **MySQL**.
3. Clone or download this repository.
4. Copy the `student-result-management` folder into your XAMPP `htdocs` directory.
5. Open phpMyAdmin at `http://localhost/phpmyadmin/`.
6. Import `student-result-management/database/schema.sql` into MySQL.
7. Check the database settings in `student-result-management/config/database.php`. The default local settings are host `localhost`, user `root`, blank password, and database `student_result_db`.
8. Create an administrator password hash using PHP:

   ```bash
   php -r "echo password_hash('YourStrongPassword', PASSWORD_DEFAULT), PHP_EOL;"
   ```

9. In phpMyAdmin, insert an administrator account using the generated hash:

   ```sql
   INSERT INTO users (name, email, password, role)
   VALUES ('Administrator', 'admin@example.com', 'PASTE_HASH_HERE', 'admin');
   ```

10. Visit [http://localhost/student-result-management/](http://localhost/student-result-management/) and sign in with the administrator email and password you configured.

> **Existing installation:** Back up your database before upgrading. Read the migration instructions in [the application README](student-result-management/README.md). Do not import the fresh-install schema over an existing database.

## Assessment and Results

The application supports component-based assessment entry for midterm, final, class tests, attendance, and assignments. The detailed calculation rules and migration notes are documented in the [application README](student-result-management/README.md).

GPA and CGPA are credit-weighted from recorded course results. Confirm institutional grading policies before using this academic/demo application for official records.

## Screenshots

Screenshots can be added here as the project UI is captured.

## Notes

- Chart.js is loaded from a CDN, so charts require an internet connection.
- This project is intended for local academic/demo use. Before public deployment, configure HTTPS, review authentication and authorization, protect database credentials, and implement appropriate backups and privacy controls.
- Use sample data while testing. Avoid committing real student records, passwords, or database credentials.

## Author

**Ahamed Jobaer Opu**  
CSE Student · United International University

- GitHub: [@Opu616](https://github.com/Opu616)
- LinkedIn: [Ahamed Jobaer Opu](https://www.linkedin.com/in/jobaer616/)

---

<p align="center">Built to learn, practise, and improve web development skills.</p>
