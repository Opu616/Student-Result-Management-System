<?php
require_once "../includes/auth.php";
require_role(["admin","teacher"]);
$page_title="Grade Management"; $success=$error="";
if($_SERVER["REQUEST_METHOD"]==="POST"){
 $student_id=(int)($_POST["student_id"]??0);$subject_id=(int)($_POST["subject_id"]??0);$marks_value=filter_var($_POST["marks"]??null,FILTER_VALIDATE_FLOAT);$comments=trim($_POST["comments"]??"");
 if(!$student_id||!$subject_id||$marks_value===false||$marks_value<0||$marks_value>100){$error="Please select a student and subject, then enter marks from 0 to 100.";}
 else{
  $check=$conn->prepare("SELECT id FROM students WHERE id=?");$check->bind_param("i",$student_id);$check->execute();$student_exists=$check->get_result()->num_rows>0;
  $check2=$conn->prepare("SELECT id FROM subjects WHERE id=?");$check2->bind_param("i",$subject_id);$check2->execute();$subject_exists=$check2->get_result()->num_rows>0;
  if(!$student_exists||!$subject_exists)$error="The selected student or subject was not found.";
  else{$stmt=$conn->prepare("INSERT INTO marks(student_id,subject_id,marks,comments) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE marks=VALUES(marks),comments=VALUES(comments)");$stmt->bind_param("iids",$student_id,$subject_id,$marks_value,$comments);if($stmt->execute())$success="Marks saved successfully. The student's result is now updated.";else $error="Could not save marks. Check your database and try again.";}
 }
}
$students=$conn->query("SELECT s.id,s.student_id,u.name FROM students s LEFT JOIN users u ON u.id=s.user_id ORDER BY s.student_id");
$subjects=$conn->query("SELECT id,subject_code,subject_name,credit FROM subjects ORDER BY subject_code");
$rows=$conn->query("SELECT s.student_id,u.name student_name,sub.subject_code,sub.subject_name,m.marks,m.comments,m.id FROM marks m JOIN students s ON s.id=m.student_id LEFT JOIN users u ON u.id=s.user_id JOIN subjects sub ON sub.id=m.subject_id ORDER BY s.student_id,sub.subject_code");
include "../includes/header.php";
?>
<div class="page-heading"><div><span class="eyebrow">TEACHER WORKSPACE</span><h1>Grade Management</h1><p class="muted">Enter marks, update existing scores and publish student results.</p></div><span class="heading-tag">✎&nbsp; Marks entry</span></div>
<?php if($success):?><div class="alert success">✓&nbsp; <?=h($success)?></div><?php endif;?><?php if($error):?><div class="alert error">!&nbsp; <?=h($error)?></div><?php endif;?>
<div class="grade-layout"><section class="panel grade-form-panel"><div class="panel-heading"><div class="panel-icon">＋</div><div><h2>Enter student marks</h2><p>Select the student and course for this result.</p></div></div>
<?php if($students->num_rows===0||$subjects->num_rows===0):?><div class="alert error">No student or subject records found. Add student and subject records in phpMyAdmin before entering marks.</div><?php else:?>
<form method="post" class="entry-form"><label for="student_id">Student</label><select id="student_id" name="student_id" required><option value="">Choose a student</option><?php while($s=$students->fetch_assoc()):?><option value="<?= (int)$s["id"] ?>"><?=h($s["student_id"]." — ".($s["name"]?:"Student name unavailable"))?></option><?php endwhile;?></select>
<label for="subject_id">Subject</label><select id="subject_id" name="subject_id" required><option value="">Choose a subject</option><?php while($s=$subjects->fetch_assoc()):?><option value="<?= (int)$s["id"] ?>"><?=h($s["subject_code"]." — ".$s["subject_name"]." (".$s["credit"]." credits)")?></option><?php endwhile;?></select>
<label for="marks">Marks <span class="label-note">(out of 100)</span></label><input id="marks" type="number" name="marks" min="0" max="100" step="0.01" placeholder="e.g. 85" required>
<label for="comments">Teacher feedback <span class="label-note">(optional)</span></label><textarea id="comments" name="comments" rows="3" maxlength="1000" placeholder="Add a short note about performance..."></textarea>
<button class="btn btn-primary submit-grade" type="submit">Save result&nbsp; →</button></form><?php endif;?></section>
<aside class="grade-side"><div class="tip-card"><span class="tip-icon">✦</span><h3>How it works</h3><ol><li>Select a student account.</li><li>Choose the subject.</li><li>Enter marks from 0 to 100.</li><li>Save — GPA and grade update automatically.</li></ol></div><div class="scale-card"><h3>UIU grade scale</h3><div><span>90–100</span><b>A · 4.00</b></div><div><span>86–89</span><b>A− · 3.67</b></div><div><span>82–85</span><b>B+ · 3.33</b></div><div><span>78–81</span><b>B · 3.00</b></div><div><span>74–77</span><b>B− · 2.67</b></div><div><span>70–73</span><b>C+ · 2.33</b></div><div><span>66–69</span><b>C · 2.00</b></div><div><span>62–65</span><b>C− · 1.67</b></div><div><span>58–61</span><b>D+ · 1.33</b></div><div><span>55–57</span><b>D · 1.00</b></div><div><span>0–54</span><b>F · 0.00</b></div></div></aside></div>
<section class="panel saved-panel"><div class="section-title inside-title"><div><span class="eyebrow">RESULT DATABASE</span><h2>Saved marks</h2><p class="muted">All marks entered by teachers are listed below.</p></div><span class="count-pill"><?=$rows->num_rows?> records</span></div><div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Student name</th><th>Subject</th><th>Marks</th><th>Feedback</th></tr></thead><tbody><?php if($rows->num_rows):while($r=$rows->fetch_assoc()):?><tr><td><strong><?=h($r["student_id"])?></strong></td><td><?=h($r["student_name"]??"—")?></td><td><span class="subject-code"><?=h($r["subject_code"])?></span> <?=h($r["subject_name"])?></td><td><span class="mark-value"><?=number_format((float)$r["marks"],2)?></span></td><td><?=h($r["comments"])?></td></tr><?php endwhile;else:?><tr><td colspan="5" class="empty">No marks entered yet. Use the form above to publish the first result.</td></tr><?php endif;?></tbody></table></div></section>
<?php include "../includes/footer.php"; ?>
