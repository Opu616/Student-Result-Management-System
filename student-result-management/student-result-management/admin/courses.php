<?php
require_once '../includes/auth.php';
require_role(['admin']);

$page_title = 'Course Management';
if (empty($_SESSION['csrf_courses'])) {
    $_SESSION['csrf_courses'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_courses'];
$ok = '';
$err = '';
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($csrf, (string)($_POST['csrf_token'] ?? ''))) {
            throw new Exception('Your session token expired. Refresh the page and try again.');
        }

        $action = $_POST['action'] ?? 'save';
        $id = (int)($_POST['id'] ?? 0);

        if ($action === 'delete') {
            if ($id < 1) throw new Exception('Invalid course selected.');
            $stmt = $conn->prepare('DELETE FROM subjects WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if ($stmt->affected_rows < 1) throw new Exception('Course not found.');
            $_SESSION['course_flash'] = ['type' => 'success', 'message' => 'Course deleted successfully.'];
        } else {
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            $credit = (float)($_POST['credit'] ?? 0);
            if ($code === '' || $name === '') throw new Exception('Course code and course name are required.');
            if (strlen($code) > 30 || strlen($name) > 180) throw new Exception('Course code or name is too long.');
            if ($credit < 0.5 || $credit > 10 || fmod($credit * 2, 1.0) !== 0.0) throw new Exception('Credit hours must be between 0.5 and 10, in 0.5 steps.');

            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE subjects SET subject_code = ?, subject_name = ?, credit = ? WHERE id = ?');
                $stmt->bind_param('ssdi', $code, $name, $credit, $id);
                $stmt->execute();
                $_SESSION['course_flash'] = ['type' => 'success', 'message' => 'Course updated successfully.'];
            } else {
                $stmt = $conn->prepare('INSERT INTO subjects (subject_code, subject_name, credit) VALUES (?, ?, ?)');
                $stmt->bind_param('ssd', $code, $name, $credit);
                $stmt->execute();
                $_SESSION['course_flash'] = ['type' => 'success', 'message' => 'New course added successfully.'];
            }
        }
        header('Location: courses.php');
        exit;
    } catch (mysqli_sql_exception $e) {
        $err = ((int)$e->getCode() === 1062)
            ? 'That course code already exists. Please use a unique code.'
            : 'The course could not be saved. It may be linked to existing academic records.';
    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

if (!empty($_SESSION['course_flash'])) {
    $flash = $_SESSION['course_flash'];
    $ok = $flash['type'] === 'success' ? $flash['message'] : '';
    unset($_SESSION['course_flash']);
}

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT id, subject_code, subject_name, credit FROM subjects WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
    if (!$edit) $err = 'The selected course could not be found.';
}

$search = trim((string)($_GET['q'] ?? ''));
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $conn->prepare('SELECT id, subject_code, subject_name, credit FROM subjects WHERE subject_code LIKE ? OR subject_name LIKE ? ORDER BY subject_code');
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $rows = $stmt->get_result();
} else {
    $rows = $conn->query('SELECT id, subject_code, subject_name, credit FROM subjects ORDER BY subject_code');
}
$totalCourses = (int)$conn->query('SELECT COUNT(*) AS total FROM subjects')->fetch_assoc()['total'];
include '../includes/header.php';
?>
<div class="course-page">
  <div class="page-heading course-heading">
    <div><span class="eyebrow">ACADEMIC SETUP</span><h1>Course Management</h1><p class="muted">Create and maintain the courses offered in your academic portal.</p></div>
    <div class="course-total"><span class="course-total-icon">▤</span><span><strong><?= $totalCourses ?></strong><small>Courses available</small></span></div>
  </div>

  <?php if ($ok): ?><div class="alert success" role="status"><?= h($ok) ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert error" role="alert"><?= h($err) ?></div><?php endif; ?>

  <div class="course-layout">
    <section class="panel course-form-panel">
      <div class="course-panel-title"><span class="course-title-icon">＋</span><div><h2><?= $edit ? 'Update course' : 'Add a new course' ?></h2><p><?= $edit ? 'Change the details of this course.' : 'Enter the course information below to add it to StudentHub.' ?></p></div></div>
      <form method="post" class="entry-form course-form">
        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <label for="course-code">Course code</label>
        <input id="course-code" name="code" maxlength="30" placeholder="e.g. CSE-2211" required value="<?= h($edit['subject_code'] ?? '') ?>">
        <label for="course-name">Course name</label>
        <input id="course-name" name="name" maxlength="180" placeholder="e.g. Database Management Systems" required value="<?= h($edit['subject_name'] ?? '') ?>">
        <label for="course-credit">Credit hours</label>
        <input id="course-credit" type="number" name="credit" min="0.5" max="10" step="0.5" required value="<?= h($edit['credit'] ?? '3.0') ?>">
        <div class="course-form-actions">
          <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : '＋ Add course' ?></button>
          <?php if ($edit): ?><a class="course-cancel" href="courses.php">Cancel edit</a><?php endif; ?>
        </div>
      </form>
      <div class="course-form-note"><span>ⓘ</span><p>Course codes must be unique. Courses already used in student results cannot be deleted.</p></div>
    </section>

    <section class="panel course-list-panel">
      <div class="course-list-heading"><div><h2>All courses</h2><p class="muted">Manage your course catalogue.</p></div><span class="count-pill"><?= $totalCourses ?> total</span></div>
      <form method="get" class="course-search" role="search"><span>⌕</span><input type="search" name="q" value="<?= h($search) ?>" placeholder="Search by course code or name"><button type="submit">Search</button><?php if ($search !== ''): ?><a href="courses.php">Clear</a><?php endif; ?></form>
      <div class="table-wrap course-table-wrap"><table><thead><tr><th>Course</th><th>Credit</th><th>Actions</th></tr></thead><tbody>
      <?php if ($rows->num_rows): while ($course = $rows->fetch_assoc()): ?>
        <tr><td><div class="course-name-cell"><span class="course-row-icon">▤</span><span><strong><?= h($course['subject_name']) ?></strong><small><?= h($course['subject_code']) ?></small></span></div></td><td><span class="credit-pill"><?= h(number_format((float)$course['credit'], 1)) ?> credits</span></td><td><div class="course-actions"><a class="mini-action" href="?edit=<?= (int)$course['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete <?= h($course['subject_code']) ?>? This cannot be undone.');"><input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$course['id'] ?>"><button class="mini-action danger-action" type="submit">Delete</button></form></div></td></tr>
      <?php endwhile; else: ?><tr><td colspan="3" class="empty"><?= $search !== '' ? 'No courses match your search.' : 'No courses have been added yet. Use the form to add your first course.' ?></td></tr><?php endif; ?>
      </tbody></table></div>
    </section>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
