<?php
require_once "includes/auth.php";
require_login();
$page_title = "Dashboard";
$role = $_SESSION["role"];
$user_id = (int)$_SESSION["user_id"];


// Initialize dashboard statistics before loading database counts.
$student_count = 0;
$subject_count = 0;
$marks_count = 0;
$student = null; $result_count = 0; $gpa = null;
if ($role === "student") {
    $st=$conn->prepare("SELECT id,student_id,department,semester FROM students WHERE user_id=? LIMIT 1");
    $st->bind_param("i",$user_id); $st->execute(); $student=$st->get_result()->fetch_assoc();
    if ($student) {
        $q=$conn->prepare("SELECT COUNT(*) AS n, COALESCE(SUM(m.marks),0) AS total FROM marks m WHERE m.student_id=?");
        $q->bind_param("i",$student["id"]); $q->execute(); $result_count=(int)$q->get_result()->fetch_assoc()["n"];
        $q=$conn->prepare("SELECT sub.credit,m.marks FROM marks m JOIN subjects sub ON sub.id=m.subject_id WHERE m.student_id=?");
        $q->bind_param("i",$student["id"]); $q->execute(); $rs=$q->get_result(); $pts=0; $credits=0;
        while($r=$rs->fetch_assoc()){[, $gp]=grade_from_marks((float)$r["marks"]);$pts += $gp*(float)$r["credit"]; $credits += (float)$r["credit"];}
        if($credits>0) $gpa=$pts/$credits;
    }
}
if (in_array($role,["teacher","admin"],true)) {
    $student_count=(int)$conn->query("SELECT COUNT(*) n FROM students")->fetch_assoc()["n"];
    $subject_count=(int)$conn->query("SELECT COUNT(*) n FROM subjects")->fetch_assoc()["n"];
    $marks_count=(int)$conn->query("SELECT COUNT(*) n FROM marks")->fetch_assoc()["n"];
}
include "includes/header.php";
?>
<?php if (in_array($role,["teacher","admin"],true)): ?>
<section class="hero hero-teacher"><div class="hero-content"><span class="eyebrow light">TEACHER WORKSPACE</span><h1>Good to see you,<br><?= h($_SESSION["name"]) ?> <span>✦</span></h1><p>Manage student performance, record marks and keep academic results up to date.</p><a class="btn btn-white" href="teacher/grades.php">＋&nbsp; Enter student marks</a></div><div class="hero-art"><div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div><div class="art-card"><span>ACADEMIC PERFORMANCE</span><strong>100%</strong><small>One record at a time</small><div class="mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div></div><div class="art-dot">✦</div></div></section>
<div class="section-title"><div><span class="eyebrow">AT A GLANCE</span><h2>Academic overview</h2></div><a class="text-link" href="teacher/grades.php">Open grade manager&nbsp; →</a></div>
<div class="stats-grid"><div class="metric-card metric-blue"><span class="metric-icon">♙</span><span class="metric-label">Registered students</span><strong><?= $student_count ?></strong><small>Student profiles</small></div><div class="metric-card metric-purple"><span class="metric-icon">▤</span><span class="metric-label">Available subjects</span><strong><?= $subject_count ?></strong><small>In the academic database</small></div><div class="metric-card metric-green"><span class="metric-icon">✓</span><span class="metric-label">Marks recorded</span><strong><?= $marks_count ?></strong><small>Saved subject results</small></div></div>
<?php if ($role === "admin"): ?><div class="action-panel"><div class="action-icon">♙</div><div><h3>Manage student accounts</h3><p>Add students, update their 10-digit UIU IDs, edit profiles and create login accounts.</p></div><a class="btn btn-primary" href="admin/students.php">Student Management&nbsp; →</a></div><div class="action-panel"><div class="action-icon">✎</div><div><h3>Add or manage teachers</h3><p>Create teacher login accounts and maintain your academic team.</p></div><a class="btn btn-primary" href="admin/teachers.php">Teacher Management&nbsp; →</a></div><div class="action-panel"><div class="action-icon">♧</div><div><h3>Connect parent accounts</h3><p>Create parent logins and link them to the correct student profiles.</p></div><a class="btn btn-primary" href="admin/parents.php">Parent Management&nbsp; →</a></div><?php endif; ?><div class="action-panel"><div class="action-icon">✎</div><div><h3>Ready to publish a result?</h3><p>Choose a student, select a subject and enter marks out of 100. Students will see the saved result in their own account.</p></div><a class="btn btn-primary" href="teacher/grades.php">Go to Grade Management&nbsp; →</a></div>
<?php elseif ($role === "student"): ?>
<section class="hero hero-student"><div class="hero-content"><span class="eyebrow light">STUDENT PORTAL</span><h1>Welcome back,<br><?= h($_SESSION["name"]) ?> <span>✦</span></h1><p>Your academic progress, subject grades and GPA — all in one place.</p><a class="btn btn-white" href="student/results.php">View my results&nbsp; →</a></div><div class="student-hero-icon">◎</div></section>
<?php if($student): ?><div class="section-title"><div><span class="eyebrow">YOUR ACADEMIC PROFILE</span><h2>My overview</h2></div></div><div class="stats-grid student-stats"><div class="metric-card metric-blue"><span class="metric-icon">ID</span><span class="metric-label">Student ID</span><strong class="id-value"><?= h($student["student_id"]) ?></strong><small><?= h($student["department"] ?: "Department not set") ?></small></div><div class="metric-card metric-purple"><span class="metric-icon">▤</span><span class="metric-label">Published subjects</span><strong><?= $result_count ?></strong><small>Results available</small></div><div class="metric-card metric-green"><span class="metric-icon">★</span><span class="metric-label">Current GPA</span><strong><?= $gpa===null ? "—" : number_format($gpa,2) ?></strong><small>Out of 4.00</small></div></div>
<div class="student-status <?= $result_count ? "status-ready" : "status-pending" ?>"><div class="status-symbol"><?= $result_count ? "✓" : "…" ?></div><div><h3><?= $result_count ? "Your results are available" : "Your results are not published yet" ?></h3><p><?= $result_count ? "Your teacher has entered marks for $result_count subject(s). Open your results to see the full breakdown." : "There are no marks recorded for your account yet. Once your teacher enters and saves your marks, they will appear here automatically." ?></p></div><a href="student/results.php" class="text-link">View results&nbsp; →</a></div>
<?php else: ?><div class="student-status status-pending"><div class="status-symbol">!</div><div><h3>Student profile not linked</h3><p>Your login is not connected to a student record. Please contact the administrator.</p></div></div><?php endif; ?>
<?php else: ?>
<?php $pq=$conn->prepare('SELECT COUNT(*) n FROM parent_student WHERE parent_user_id=?'); $pq->bind_param('i',$user_id); $pq->execute(); $linked_count=(int)$pq->get_result()->fetch_assoc()['n']; ?>
<section class="hero hero-parent"><div class="hero-content"><span class="eyebrow light">PARENT PORTAL</span><h1>Welcome, <?= h($_SESSION["name"]) ?> <span>✦</span></h1><p>Follow linked students’ academic progress, course results and GPA/CGPA reports from one secure place.</p><a class="btn btn-white" href="student/results.php">View linked students&nbsp; →</a></div><div class="student-hero-icon">♧</div></section>
<div class="section-title"><div><span class="eyebrow">FAMILY OVERVIEW</span><h2>Linked student accounts</h2></div></div><div class="stats-grid"><div class="metric-card metric-purple"><span class="metric-label">Linked students</span><strong><?= $linked_count ?></strong><small>Profiles connected by the administrator</small></div></div><?php if(!$linked_count):?><div class="student-status status-pending"><div class="status-symbol">!</div><div><h3>No student linked yet</h3><p>Please contact the administrator to connect your parent account with a student profile.</p></div></div><?php endif;?>
<?php endif; ?>
<?php include "includes/footer.php"; ?>
