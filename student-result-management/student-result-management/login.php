<?php
session_start();
require_once "config/database.php";

if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$identifier = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $identifier = trim($_POST["identifier"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($identifier === "" || $password === "") {
        $error = "Enter your email address or student ID and password.";
    } else {
        /*
         * Students can sign in with their 10-digit (or stored) student ID.
         * All account roles can continue signing in with their email.
         * The student ID is matched only against student profiles and then
         * resolves to the associated users account.
         */
        $stmt = $conn->prepare(
            "SELECT u.id, u.name, u.email, u.password, u.role
             FROM users AS u
             LEFT JOIN students AS s ON s.user_id = u.id
             WHERE u.email = ?
                OR (s.student_id = ? AND u.role = 'student')
             LIMIT 1"
        );

        if (!$stmt) {
            $error = "Unable to process login right now. Please contact the administrator.";
        } else {
            $stmt->bind_param("ss", $identifier, $identifier);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            // Keep compatibility with older demo accounts that used plain-text passwords.
            $valid = $user && (
                password_verify($password, $user["password"]) ||
                hash_equals((string)$user["password"], $password)
            );

            if ($valid) {
                // Upgrade a legacy plain-text password to a secure password hash.
                if (hash_equals((string)$user["password"], $password)) {
                    $new_hash = password_hash($password, PASSWORD_DEFAULT);
                    $up = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $up->bind_param("si", $new_hash, $user["id"]);
                    $up->execute();
                }

                session_regenerate_id(true);
                $_SESSION["user_id"] = (int)$user["id"];
                $_SESSION["name"] = $user["name"];
                $_SESSION["role"] = $user["role"];
                header("Location: dashboard.php");
                exit;
            }

            $error = "Incorrect email/student ID or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · StudentHub</title>
<link rel="stylesheet" href="css/style.css?v=20261224d">
<link rel="stylesheet" href="css/premium-upgrade.css?v=20261224d">
</head>
<body class="login-page">
<div class="login-card">
  <div class="logo-mark">SH</div>
  <p class="eyebrow">STUDENTHUB · UIU ACADEMIC PORTAL</p>
  <h1>Welcome back</h1>
  <p class="muted">Sign in to manage or view academic results.</p>
  <?php if (isset($_GET["admin_created"])): ?>
    <div class="alert success">Administrator account created. You can now sign in.</div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <form method="post" autocomplete="on">
    <label for="identifier">Email address or Student ID</label>
    <input
      id="identifier"
      type="text"
      name="identifier"
      value="<?= htmlspecialchars($identifier, ENT_QUOTES, 'UTF-8') ?>"
      placeholder="Enter your email or 10-digit student ID"
      autocomplete="username"
      required
    >
    <label for="password">Password</label>
    <input
      id="password"
      type="password"
      name="password"
      placeholder="Enter your password"
      autocomplete="current-password"
      required
    >
    <button class="btn primary full" type="submit">Sign in</button>
  </form>
  <p class="hint">Students can use their UIU Student ID or email. Teachers, parents and administrators should use their registered email.</p>
</div>
</body>
</html>
