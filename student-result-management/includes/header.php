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
<link rel="stylesheet" href="<?= $base_url ?>/css/style.css?v=20261224c"><link rel="stylesheet" href="<?= $base_url ?>/css/portal-redesign.css?v=20261224c"><link rel="stylesheet" href="<?= $base_url ?>/css/glass-3d.css?v=20261228b"><link rel="stylesheet" href="<?= $base_url ?>/css/campus-atlas.css?v=20261228a">
<script>(function(){try{if(localStorage.getItem("studenthub-theme")==="dark")document.documentElement.classList.add("dark-mode");}catch(e){}})();</script>
</head>
<body class="portal-body glass-portal">
<script>if(document.documentElement.classList.contains("dark-mode"))document.body.classList.add("dark-mode");</script>
<div class="ambient-academics" aria-hidden="true"><span class="ambient-orb orb-a"></span><span class="ambient-orb orb-b"></span><div class="campus-atlas"><span class="atlas-base"></span><span class="atlas-wing left"></span><span class="atlas-wing right"></span><span class="atlas-tower"></span><span class="atlas-orbit"></span></div></div>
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
    <a class="side-link" href="<?= $base_url ?>/change-password.php"><span class="side-icon">⌑</span><span>Change password</span></a>
    <div class="sidebar-help"><span>✦</span><strong>Stay on track</strong><small>Your academic journey, clearly organised.</small></div>
    <a class="side-logout" href="<?= $base_url ?>/logout.php"><span>↪</span> Sign out</a>
  </div>
</aside>
<div class="workspace">
<header class="topbar">
  <div class="topbar-title"><span class="topbar-kicker">STUDENTHUB / <?= h(strtoupper($role)) ?></span><strong><?= h($page_title) ?></strong></div>
  <div class="topbar-actions">
    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" aria-pressed="false"><span class="theme-icon" id="themeIcon">☾</span><span class="theme-label" id="themeLabel">Dark mode</span></button>
    <form class="topbar-search" action="<?= $base_url ?>/search.php" method="get" role="search">
      <button type="submit" aria-label="Search">⌕</button>
      <input type="search" name="q" placeholder="Search students, subjects…" aria-label="Search academic records">
      <kbd>↵</kbd>
    </form>
    <div class="notification-wrap">
      <button class="notification-dot" id="notificationToggle" type="button" aria-label="Show notifications" aria-expanded="false">♧<span class="notification-indicator"></span></button>
      <div class="notification-menu" id="notificationMenu" hidden>
        <div class="notification-heading"><strong>Recent activity</strong><span>Last 7 days</span></div>
        <?php
        $noticeRows = [];
        try {
          $noticeSql = "SELECT sub.subject_name, m.marks, m.updated_at, su.name AS student_name FROM marks m JOIN subjects sub ON sub.id=m.subject_id JOIN students st ON st.id=m.student_id JOIN users su ON su.id=st.user_id WHERE m.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
          if ($role === 'student') { $noticeSql .= " AND st.user_id=".(int)($_SESSION['user_id'] ?? 0); }
          elseif ($role === 'parent') { $noticeSql .= " AND EXISTS (SELECT 1 FROM parent_student ps WHERE ps.student_id=st.id AND ps.parent_user_id=".(int)($_SESSION['user_id'] ?? 0).")"; }
          $noticeSql .= " ORDER BY m.updated_at DESC LIMIT 5";
          $noticeResult = $conn->query($noticeSql);
          while ($notice = $noticeResult->fetch_assoc()) $noticeRows[] = $notice;
        } catch (Throwable $noticeError) { $noticeRows = []; }
        ?>
        <?php if ($noticeRows): foreach ($noticeRows as $notice): ?>
          <div class="notification-item"><span class="notification-item-icon">✓</span><div><strong><?= h($notice['subject_name']) ?> result updated</strong><p><?= $role === 'student' ? 'Your result' : h($notice['student_name']) ?> · <?= h($notice['marks']) ?>/100</p><small><?= h(date('M j, g:i A', strtotime($notice['updated_at']))) ?></small></div></div>
        <?php endforeach; else: ?>
          <div class="notification-empty"><span>✦</span><strong>You're all caught up</strong><p>New result updates from the last 7 days will appear here.</p></div>
        <?php endif; ?>
        <a class="notification-footer" href="<?= $base_url ?>/student/results.php">Open academic results →</a>
      </div>
    </div>
    <div class="top-user"><span class="avatar"><?= h($initial) ?></span><span><strong><?= h($name) ?></strong><small><?= h(ucfirst($role)) ?> account</small></span></div>
  </div>
</header>
<main class="container">
