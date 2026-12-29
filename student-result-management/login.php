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
            "SELECT u.id, u.name, u.email, u.password, u.role, u.session_version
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
                $_SESSION["session_version"] = (int)$user["session_version"];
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
<meta name="theme-color" content="#edf6ff">
<title>Login · StudentHub</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/glass-3d.css?v=20261228b"><link rel="stylesheet" href="css/campus-atlas.css?v=20261228a">
<script>(function(){try{if(localStorage.getItem("studenthub-theme")==="dark")document.documentElement.classList.add("dark-mode");}catch(e){}})();</script>
</head>
<body class="login-page crystal-login">
<script>if(document.documentElement.classList.contains("dark-mode"))document.body.classList.add("dark-mode");</script>
<button class="theme-toggle login-theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" aria-pressed="false"><span class="theme-icon" id="themeIcon">☾</span><span class="theme-label" id="themeLabel">Dark mode</span></button>
<div class="login-atmosphere" aria-hidden="true">
  <span class="login-glow glow-one"></span><span class="login-glow glow-two"></span>
  <div class="login-orbit orbit-a"></div><div class="login-orbit orbit-b"></div>
  <div class="crystal-scene">
    <div class="crystal-platform"></div>
    <div class="crystal-cap">🎓</div>
    <div class="crystal-books">📚</div>
    <div class="crystal-trophy">🏆</div>
    <div class="crystal-label">LEARN · GROW · ACHIEVE</div>
  </div>
  <span class="login-particle particle-one">✦</span><span class="login-particle particle-two">✧</span><span class="login-particle particle-three">✦</span>
</div>
<main class="login-layout">
  <section class="login-story">
    <a class="login-brand" href="index.php"><span class="login-brand-mark">S</span><span>STUDENT<span>HUB</span><small>UIU ACADEMIC PORTAL</small></span></a>
    <div class="story-copy"><span class="story-kicker">YOUR JOURNEY, IN FOCUS</span><h1>Every result tells<br>part of your <em>story.</em></h1><p>A clearer way to follow academic progress, celebrate achievements and stay connected to your goals.</p></div>
    <div class="story-foot"><span class="story-check">✓</span><span><strong>One connected academic space</strong><small>For students, teachers, parents and administrators</small></span></div>
  </section>
  <section class="login-glass-card">
    <div class="login-card-top"><span class="login-card-icon">✦</span><span class="secure-label"><i></i> SECURE PORTAL</span></div>
    <p class="eyebrow">WELCOME TO STUDENTHUB</p>
    <h2>Welcome back</h2>
    <p class="login-subtitle">Sign in to continue to your academic workspace.</p>
    <?php if ($error): ?>
      <div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <form method="post" autocomplete="on" class="crystal-form">
      <label for="identifier">Email address or Student ID</label>
      <div class="login-input-wrap"><span>✉</span><input id="identifier" type="text" name="identifier" value="<?= htmlspecialchars($identifier, ENT_QUOTES, 'UTF-8') ?>" placeholder="Enter your email or student ID" autocomplete="username" required></div>
      <label for="password">Password</label>
      <div class="login-input-wrap"><span>⌑</span><input id="password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button type="button" class="password-toggle" id="passwordToggle" aria-label="Show password">◉</button></div>
      <div class="forgot-password-row"><a href="forgot-password.php">Forgot password?</a></div>
      <button class="crystal-submit" type="submit"><span>Sign in to portal</span><b>→</b></button>
    </form>
    <div class="login-divider"><span></span><small>ACCESS FOR YOUR ROLE</small><span></span></div>
    <div class="role-chips"><span>Student</span><span>Teacher</span><span>Parent</span><span>Admin</span></div>
    <p class="login-hint">Students may use their UIU Student ID or email. Other users should use their registered email.</p>
  </section>
</main>
<footer class="login-footer">© <?= date("Y") ?> StudentHub · UIU Academic Portal <span>Learn. Track. Achieve.</span><span class="developer-credit">For more updates or contact: <a href="https://github.com/Opu616" target="_blank" rel="noopener noreferrer">GitHub · Opu616</a></span></footer>
<script>
const themeButton=document.getElementById('themeToggle');
const themeIcon=document.getElementById('themeIcon');
const themeLabel=document.getElementById('themeLabel');
function setTheme(dark){document.body.classList.toggle('dark-mode',dark);document.documentElement.classList.toggle('dark-mode',dark);themeIcon.textContent=dark?'☀':'☾';themeLabel.textContent=dark?'Light mode':'Dark mode';themeButton.setAttribute('aria-pressed',String(dark));themeButton.setAttribute('aria-label',dark?'Switch to light mode':'Switch to dark mode');try{localStorage.setItem('studenthub-theme',dark?'dark':'light')}catch(e){}}
setTheme(document.documentElement.classList.contains('dark-mode'));
themeButton?.addEventListener('click',()=>setTheme(!document.body.classList.contains('dark-mode')));
document.getElementById('passwordToggle')?.addEventListener('click', function(){const field=document.getElementById('password');const show=field.type==='password';field.type=show?'text':'password';this.setAttribute('aria-label',show?'Hide password':'Show password');this.textContent=show?'◎':'◉';});
</script>
</body>
</html>
