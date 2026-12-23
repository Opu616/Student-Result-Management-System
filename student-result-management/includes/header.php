<?php
$page_title = $page_title ?? "Student Result Management";
$base_url = "/student-result-management";
$role = $_SESSION["role"] ?? "";
$name = $_SESSION["name"] ?? "User";
$initial = strtoupper(substr($name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($page_title) ?> | StudentHub</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base_url ?>/css/style.css?v=20261224b"><link rel="stylesheet" href="<?= $base_url ?>/css/portal-redesign.css?v=20261224b">
</head>
<body class="portal-body">
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="<?= $base_url ?>/dashboard.php">
    <span class="brand-mark">S</span>
    <span>STUDENT<span class="brand-light">HUB</span><small>UIU ACADEMIC PORTAL</small></span>
  </a>
  <div class="sidebar-label">WORKSPACE</div>
  <nav class="side-nav">
    <a href="<?= $base_url ?>/dashboard.php" class="side-link"><span class="side-icon">⌂</span><span>Dashboard</span></a>
    <?php if ($role === "admin"): ?>
      <div class="sidebar-label">MANAGEMENT</div>
      <a href="<?= $base_url ?>/admin/students.php" class="side-link"><span class="side-icon">♙</span><span>Students</span></a>
      <a href="<?= $base_url ?>/admin/teachers.php" class="side-link"><span class="side-icon">▣</span><span>Teachers</span></a>
      <a href="<?= $base_url ?>/admin/people.php" class="side-link"><span class="side-icon">♧</span><span>Staff directory</span></a>
      <a href="<?= $base_url ?>/admin/parents.php" class="side-link"><span class="side-icon">♡</span><span>Parents</span></a>
      <a href="<?= $base_url ?>/admin/courses.php" class="side-link"><span class="side-icon">▤</span><span>Courses</span></a>
    <?php endif; ?>
    <?php if (in_array($role, ["admin","teacher"], true)): ?>
      <div class="sidebar-label">ACADEMICS</div>
      <a href="<?= $base_url ?>/teacher/grades.php" class="side-link"><span class="side-icon">✎</span><span>Grade manager</span></a>
      <a href="<?= $base_url ?>/student/results.php" class="side-link"><span class="side-icon">◷</span><span>Analytics</span></a>
    <?php elseif (in_array($role, ["student","parent"], true)): ?>
      <div class="sidebar-label">MY ACADEMICS</div>
      <a href="<?= $base_url ?>/student/results.php" class="side-link"><span class="side-icon">◷</span><span><?= $role === "parent" ? "Linked students" : "My results" ?></span></a>
    <?php endif; ?>
  </nav>
  <div class="sidebar-bottom">
    <div class="sidebar-help"><span>✦</span><strong>Stay on track</strong><small>Your academic journey, clearly organised.</small></div>
    <a class="side-logout" href="<?= $base_url ?>/logout.php"><span>↪</span> Sign out</a>
  </div>
</aside>
<div class="workspace">
<header class="topbar">
  <div class="topbar-title"><span class="topbar-kicker">STUDENTHUB / <?= h(strtoupper($role)) ?></span><strong><?= h($page_title) ?></strong></div>
  <div class="topbar-actions">
    <div class="topbar-search"><span>⌕</span><span>Academic workspace</span><kbd>UIU</kbd></div>
    <span class="notification-dot" title="Notifications">♧</span>
    <div class="top-user"><span class="avatar"><?= h($initial) ?></span><span><strong><?= h($name) ?></strong><small><?= h(ucfirst($role)) ?> account</small></span></div>
  </div>
</header>
<main class="container">
