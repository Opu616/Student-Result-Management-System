<?php
// Local defaults are suitable for a standard XAMPP setup.
// Override with environment variables on other environments.
$host = getenv("DB_HOST") ?: "localhost";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "";
$database = getenv("DB_NAME") ?: "student_result_db";

$conn = new mysqli($host, $username, $password, $database);
if ($conn->connect_error) {
    http_response_code(500);
    die("Database connection failed. Check your database settings and make sure MySQL is running.");
}
$conn->set_charset("utf8mb4");
