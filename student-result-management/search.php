<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$page_title = 'Search';
$q = trim($_GET['q'] ?? '');
$role = $_SESSION['role'] ?? '';
$results = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    if (in_array($role, ['admin','teacher'], true)) {
        $stmt = $conn->prepare("SELECT 'Student' AS type, u.name AS title, CONCAT('Student ID: ',s.student_id,' · ',s.department) AS detail, CONCAT('admin/students.php?edit=',s.id) AS target FROM students s JOIN users u ON u.id=s.user_id WHERE u.name LIKE ? OR u.email LIKE ? OR s.student_id LIKE ? OR s.department LIKE ? UNION ALL SELECT 'Subject', subject_name, subject_code, 'admin/courses.php' FROM subjects WHERE subject_name LIKE ? OR subject_code LIKE ? ORDER BY title LIMIT 40");
        $stmt->bind_param('ssssss', $like,$like,$like,$like,$like,$like);
    } elseif ($role === 'parent') {
        $stmt = $conn->prepare("SELECT 'Linked student' AS type,u.name AS title,CONCAT('Student ID: ',s.student_id,' · ',s.department) AS detail,CONCAT('student/results.php?student=',s.id) AS target FROM parent_student ps JOIN students s ON s.id=ps.student_id JOIN users u ON u.id=s.user_id WHERE ps.parent_user_id=? AND (u.name LIKE ? OR s.student_id LIKE ? OR s.department LIKE ?) ORDER BY u.name LIMIT 40");
        $uid=(int)$_SESSION['user_id']; $stmt->bind_param('isss',$uid,$like,$like,$like);
    } else {
        $uid=(int)$_SESSION['user_id'];
        $stmt = $conn->prepare("SELECT 'My result' AS type, sub.subject_name AS title, CONCAT(sub.subject_code,' · ',m.marks,'/100 · ',m.semester) AS detail, 'student/results.php' AS target FROM marks m JOIN students s ON s.id=m.student_id JOIN subjects sub ON sub.id=m.subject_id WHERE s.user_id=? AND (sub.subject_name LIKE ? OR sub.subject_code LIKE ? OR m.semester LIKE ?) ORDER BY m.updated_at DESC LIMIT 40");
        $stmt->bind_param('isss',$uid,$like,$like,$like);
    }
    $stmt->execute(); $results=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
include __DIR__ . '/includes/header.php';
?>
<section class="page-heading"><div><span class="eyebrow">ACADEMIC WORKSPACE</span><h1>Search records</h1><p class="muted">Find student profiles, subjects and academic results you have permission to view.</p></div></section>
<section class="panel search-page-panel">
<form method="get" action="search.php" class="search-page-form"><input type="search" name="q" value="<?=h($q)?>" placeholder="Try a student name, 10-digit ID, subject or course code" autofocus><button class="btn btn-primary" type="submit">Search →</button></form>
<?php if ($q===''): ?><div class="search-empty"><span>⌕</span><h2>What are you looking for?</h2><p>Search results are limited to records available to your account.</p></div>
<?php elseif ($results): ?><div class="section-title"><div><span class="eyebrow">MATCHING RECORDS</span><h2><?=count($results)?> result(s) for “<?=h($q)?>”</h2></div></div><div class="search-results"><?php foreach($results as $item): ?><a class="search-result" href="<?=h($item['target'])?>"><span class="search-result-icon">⌕</span><span><small><?=h($item['type'])?></small><strong><?=h($item['title'])?></strong><em><?=h($item['detail'])?></em></span><b>→</b></a><?php endforeach; ?></div>
<?php else: ?><div class="search-empty"><span>⌕</span><h2>No matching records</h2><p>Try another name, student ID, subject title or course code.</p></div><?php endif; ?>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
