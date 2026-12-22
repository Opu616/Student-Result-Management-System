<?php
session_start();
require_once "config/database.php";
if (isset($_SESSION["user_id"])) { header("Location: dashboard.php"); exit; }
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $stmt = $conn->prepare("SELECT id,name,email,password,role FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    // Supports the temporary plain-text sample passwords created earlier.
    $valid = $user && (password_verify($password, $user["password"]) || hash_equals($user["password"], $password));
    if ($valid) {
        if (hash_equals($user["password"], $password)) {
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $up->bind_param("si", $new_hash, $user["id"]);
            $up->execute();
        }
        session_regenerate_id(true);
        $_SESSION["user_id"] = (int)$user["id"];
        $_SESSION["name"] = $user["name"];
        $_SESSION["role"] = $user["role"];
        header("Location: dashboard.php"); exit;
    }
    $error = "Incorrect email or password.";
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · Student Result Management</title><link rel="stylesheet" href="css/style.css">
</head><body class="login-page">
<div class="login-card">
  <div class="logo-mark">SR</div>
  <p class="eyebrow">ACADEMIC PORTAL</p>
  <h1>Welcome back</h1><p class="muted">Sign in to manage or view academic results.</p>
  <?php if ($error): ?><div class="alert error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Email address</label><input type="email" name="email" placeholder="you@example.com" required>
    <label>Password</label><input type="password" name="password" placeholder="Enter password" required>
    <button class="btn primary full" type="submit">Sign in</button>
  </form>
  <p class="hint">Use the login credentials provided by your administrator.</p>
</div></body></html>
