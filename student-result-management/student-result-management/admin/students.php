<?php
require_once "../includes/auth.php";
require_role(["admin"]);
$page_title = "Student Management";
$success = "";
$error = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION["csrf_token"];

function valid_uiu_student_id(string $id): bool {
    return (bool)preg_match('/^[0-9]{9,10}$/', $id);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($csrf, $_POST["csrf_token"] ?? "")) {
        $error = "Your session token expired. Refresh the page and try again.";
    } else {
        $action = $_POST["action"] ?? "";

        if ($action === "save") {
            $student_db_id = (int)($_POST["student_db_id"] ?? 0);
            $name = trim($_POST["name"] ?? "");
            $email = strtolower(trim($_POST["email"] ?? ""));
            $student_id = trim($_POST["student_id"] ?? "");
            if ($student_db_id === 0 && $student_id === "") { $student_id = student_id_auto($conn); }
            $department = trim($_POST["department"] ?? "");
            $semester = trim($_POST["semester"] ?? "");
            $password = $_POST["password"] ?? "";

            if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                ($student_id !== "" && !valid_uiu_student_id($student_id)) || $department === "" || $semester === "") {
                $error = "Please complete all fields. UIU Student ID must contain 9 or 10 digits.";
            } elseif ($student_db_id === 0 && strlen($password) < 8) {
                $error = "For a new student, set a password with at least 8 characters.";
            } else {
                $conn->begin_transaction();
                try {
                    if ($student_db_id > 0) {
                        $find = $conn->prepare("SELECT s.user_id FROM students s WHERE s.id=? LIMIT 1");
                        $find->bind_param("i", $student_db_id);
                        $find->execute();
                        $existing = $find->get_result()->fetch_assoc();
                        if (!$existing) {
                            throw new Exception("Student record not found.");
                        }
                        $user_id = (int)$existing["user_id"];

                        $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id<>? LIMIT 1");
                        $check->bind_param("si", $email, $user_id);
                        $check->execute();
                        if ($check->get_result()->num_rows) {
                            throw new Exception("That email address is already used by another account.");
                        }
                        $check = $conn->prepare("SELECT id FROM students WHERE student_id=? AND id<>? LIMIT 1");
                        $check->bind_param("si", $student_id, $student_db_id);
                        $check->execute();
                        if ($check->get_result()->num_rows) {
                            throw new Exception("That UIU Student ID is already registered.");
                        }

                        $up_user = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=? AND role='student'");
                        $up_user->bind_param("ssi", $name, $email, $user_id);
                        $up_user->execute();
                        if ($password !== "") {
                            if (strlen($password) < 8) throw new Exception("New password must contain at least 8 characters.");
                            $hash = password_hash($password, PASSWORD_DEFAULT);
                            $up_pass = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                            $up_pass->bind_param("si", $hash, $user_id);
                            $up_pass->execute();
                        }
                        $up_student = $conn->prepare("UPDATE students SET student_id=?, department=?, semester=? WHERE id=?");
                        $up_student->bind_param("sssi", $student_id, $department, $semester, $student_db_id);
                        $up_student->execute();
                        $success = "Student information updated successfully.";
                    } else {
                        $check = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
                        $check->bind_param("s", $email);
                        $check->execute();
                        if ($check->get_result()->num_rows) throw new Exception("That email address is already registered.");
                        $check = $conn->prepare("SELECT id FROM students WHERE student_id=? LIMIT 1");
                        $check->bind_param("s", $student_id);
                        $check->execute();
                        if ($check->get_result()->num_rows) throw new Exception("That UIU Student ID is already registered.");

                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $role = "student";
                        $add_user = $conn->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)");
                        $add_user->bind_param("ssss", $name, $email, $hash, $role);
                        $add_user->execute();
                        $user_id = $conn->insert_id;

                        $add_student = $conn->prepare("INSERT INTO students(user_id,student_id,department,semester) VALUES(?,?,?,?)");
                        $add_student->bind_param("isss", $user_id, $student_id, $department, $semester);
                        $add_student->execute();
                        $success = "Student account created successfully. They can now log in.";
                    }
                    $conn->commit();
                } catch (Throwable $e) {
                    $conn->rollback();
                    $error = $e instanceof mysqli_sql_exception && $e->getCode() == 1062
                        ? "The email or Student ID is already in use."
                        : $e->getMessage();
                }
            }
        } elseif ($action === "delete") {
            $student_db_id = (int)($_POST["student_db_id"] ?? 0);
            if ($student_db_id < 1) {
                $error = "Invalid student selected.";
            } else {
                $conn->begin_transaction();
                try {
                    $find = $conn->prepare("SELECT user_id FROM students WHERE id=? LIMIT 1");
                    $find->bind_param("i", $student_db_id);
                    $find->execute();
                    $existing = $find->get_result()->fetch_assoc();
                    if (!$existing) throw new Exception("Student record not found.");
                    $user_id = (int)$existing["user_id"];

                    $del_marks = $conn->prepare("DELETE FROM marks WHERE student_id=?");
                    $del_marks->bind_param("i", $student_db_id);
                    $del_marks->execute();
                    $del_student = $conn->prepare("DELETE FROM students WHERE id=?");
                    $del_student->bind_param("i", $student_db_id);
                    $del_student->execute();
                    $del_user = $conn->prepare("DELETE FROM users WHERE id=? AND role='student'");
                    $del_user->bind_param("i", $user_id);
                    $del_user->execute();
                    $conn->commit();
                    $success = "Student account and its result records were deleted.";
                } catch (Throwable $e) {
                    $conn->rollback();
                    $error = $e->getMessage();
                }
            }
        }
    }
}

$edit_student = null;
if (isset($_GET["edit"])) {
    $edit_id = (int)$_GET["edit"];
    $get_edit = $conn->prepare("SELECT s.id,s.student_id,s.department,s.semester,u.name,u.email FROM students s JOIN users u ON u.id=s.user_id WHERE s.id=? AND u.role='student' LIMIT 1");
    $get_edit->bind_param("i", $edit_id);
    $get_edit->execute();
    $edit_student = $get_edit->get_result()->fetch_assoc();
}
$students = $conn->query("SELECT s.id,s.student_id,s.department,s.semester,u.name,u.email,COUNT(m.id) AS result_count FROM students s JOIN users u ON u.id=s.user_id LEFT JOIN marks m ON m.student_id=s.id WHERE u.role='student' GROUP BY s.id,s.student_id,s.department,s.semester,u.name,u.email ORDER BY s.student_id");
include "../includes/header.php";
?>
<div class="page-heading">
  <div><span class="eyebrow">ADMINISTRATION</span><h1>Student Management</h1><p class="muted">Create UIU student accounts, update student IDs and manage academic profiles.</p></div>
  <span class="heading-tag">♙&nbsp; Admin only</span>
</div>
<?php if ($success): ?><div class="alert success">✓&nbsp; <?=h($success)?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error">!&nbsp; <?=h($error)?></div><?php endif; ?>

<div class="student-admin-layout">
<section class="panel student-admin-form">
  <div class="panel-heading"><div class="panel-icon">＋</div><div><h2><?= $edit_student ? "Edit student profile" : "Add a new student" ?></h2><p><?= $edit_student ? "Update the student account and academic information." : "Create the student's login and academic profile together." ?></p></div></div>
  <form method="post" class="entry-form">
    <input type="hidden" name="csrf_token" value="<?=h($csrf)?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="student_db_id" value="<?= (int)($edit_student["id"] ?? 0) ?>">
    <label for="student-name">Full name</label>
    <input id="student-name" name="name" value="<?=h($edit_student["name"] ?? "")?>" placeholder="Student full name" required>
    <label for="student-email">Email address (login)</label>
    <input id="student-email" type="email" name="email" value="<?=h($edit_student["email"] ?? "")?>" placeholder="student@example.com" required>
    <label for="uiu-id">UIU Student ID <span class="label-note">(leave blank to auto-generate for new students)</span></label>
    <input id="uiu-id" name="student_id" value="<?=h($edit_student["student_id"] ?? "")?>" inputmode="numeric" pattern="[0-9]{9,10}" maxlength="10" minlength="9" placeholder="Auto-generated if left blank" <?= $edit_student ? "required" : "" ?>>
    <label for="department">Department</label>
    <input id="department" name="department" value="<?=h($edit_student["department"] ?? "")?>" placeholder="e.g. Computer Science and Engineering" required>
    <label for="semester">Current trimester / semester</label>
    <input id="semester" name="semester" value="<?=h($edit_student["semester"] ?? "")?>" placeholder="e.g. Fall 2026" required>
    <label for="student-password">Temporary password <?= $edit_student ? '<span class="label-note">(leave blank to keep current password)</span>' : '<span class="label-note">(minimum 8 characters)</span>' ?></label>
    <input id="student-password" type="password" name="password" <?= $edit_student ? "" : "required" ?> minlength="8" autocomplete="new-password" placeholder="<?= $edit_student ? "Leave blank to keep current password" : "Set initial password" ?>">
    <button class="btn btn-primary submit-grade" type="submit"><?= $edit_student ? "Save changes" : "Create student account" ?>&nbsp; →</button>
    <?php if ($edit_student): ?><a class="admin-cancel" href="students.php">Cancel editing</a><?php endif; ?>
  </form>
</section>
<aside class="student-admin-help">
  <div class="tip-card"><span class="tip-icon">✦</span><h3>Student account setup</h3><ol><li>Enter the student's name and email.</li><li>Enter their 10-digit UIU Student ID (existing 9-digit IDs remain supported).</li><li>Set department and current trimester.</li><li>Create the account. The student can then sign in.</li></ol></div>
  <div class="admin-note"><strong>Student ID stays as entered</strong><p>Leading zeroes are preserved because the ID is stored as text, not a number. You can change it later using Edit.</p></div>
</aside>
</div>

<section class="panel saved-panel">
  <div class="section-title inside-title"><div><span class="eyebrow">STUDENT DIRECTORY</span><h2>Registered students</h2><p class="muted">Edit profile details or remove a student account.</p></div><span class="count-pill"><?=$students->num_rows?> students</span></div>
  <div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Email / Login</th><th>Department</th><th>Trimester</th><th>Results</th><th>Actions</th></tr></thead><tbody>
  <?php if ($students->num_rows): while ($s=$students->fetch_assoc()): ?>
    <tr><td><strong><?=h($s["student_id"])?></strong></td><td><?=h($s["name"])?></td><td><?=h($s["email"])?></td><td><?=h($s["department"])?></td><td><?=h($s["semester"])?></td><td><?=$s["result_count"]?></td><td><div class="admin-actions"><a class="mini-action" href="students.php?edit=<?=(int)$s["id"]?>">Edit</a><form method="post" onsubmit="return confirm('Delete this student account and all of their saved marks? This cannot be undone.');"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="student_db_id" value="<?=(int)$s["id"]?>"><button class="mini-action danger-action" type="submit">Delete</button></form></div></td></tr>
  <?php endwhile; else: ?><tr><td colspan="7" class="empty">No student accounts found. Add the first student using the form.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<?php include "../includes/footer.php"; ?>
