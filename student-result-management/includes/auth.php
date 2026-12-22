<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . "/../config/database.php";

function require_login(): void {
    if (empty($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }
}
function require_role(array $roles): void {
    require_login();
    if (!in_array($_SESSION["role"] ?? "", $roles, true)) {
        http_response_code(403);
        exit("Access denied.");
    }
}
function h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
function grade_from_marks(float $marks): array {
    // UIU official grading scale (marks out of 100).
    if ($marks >= 90) return ["A", 4.00];
    if ($marks >= 86) return ["A-", 3.67];
    if ($marks >= 82) return ["B+", 3.33];
    if ($marks >= 78) return ["B", 3.00];
    if ($marks >= 74) return ["B-", 2.67];
    if ($marks >= 70) return ["C+", 2.33];
    if ($marks >= 66) return ["C", 2.00];
    if ($marks >= 62) return ["C-", 1.67];
    if ($marks >= 58) return ["D+", 1.33];
    if ($marks >= 55) return ["D", 1.00];
    return ["F", 0.00];
}
