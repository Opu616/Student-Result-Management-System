<?php
$page_title = $page_title ?? "Student Result Management";
$base_url = "/student-result-management";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($page_title) ?> | SRMS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $base_url ?>/css/style.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= $base_url ?>/dashboard.php"><span class="brand-mark">S</span><span>STUDENT<span class="brand-light">HUB</span><small>RESULT MANAGEMENT SYSTEM</small></span></a>
  <nav><a href="<?= $base_url ?>/dashboard.php" class="nav-link">Dashboard</a><?php if (($_SESSION["role"] ?? "") === "admin"): ?><a href="<?= $base_url ?>/admin/students.php" class="nav-link">Students</a><?php endif; ?><span class="user-chip"><span class="avatar"><?= strtoupper(substr($_SESSION["name"] ?? "U",0,1)) ?></span><span><?= h($_SESSION["name"] ?? "") ?><small><?= h(ucfirst($_SESSION["role"] ?? "")) ?> account</small></span></span><a class="logout-link" href="<?= $base_url ?>/logout.php">Logout&nbsp; ↗</a></nav>
</header>
<main class="container">
