<?php
require_once '../includes/auth.php';
require_role(['admin','teacher']);
$page_title='Assessment & Grade Center';
$success=$error='';

// UIU course assessment: Mid 30 + Final 40 + best 3 of 4 CTs (20)
// + Attendance (5) + Assignment (5) = 100 marks.
function best_three_ct_average(array $scores): float {
    rsort($scores, SORT_NUMERIC);
    return count($scores) >= 3 ? array_sum(array_slice($scores,0,3))/3 : 0.0;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        $sid=(int)($_POST['student_id']??0);
        $sub=(int)($_POST['subject_id']??0);
        $semester=trim($_POST['semester']??'');
        $comments=trim($_POST['comments']??'');
        $mid=(float)($_POST['midterm']??-1);
        $final=(float)($_POST['final']??-1);
        $assignment=(float)($_POST['assignment']??-1);
        $attended=(int)($_POST['attended_classes']??-1);
        $cts=[];
        foreach(['ct1','ct2','ct3','ct4'] as $ct) $cts[]=(float)($_POST[$ct]??-1);
        if(!$sid||!$sub||$semester==='') throw new Exception('Choose a student, course and semester.');
        if($mid<0||$mid>30) throw new Exception('Midterm must be between 0 and 30.');
        if($final<0||$final>40) throw new Exception('Final must be between 0 and 40.');
        if($assignment<0||$assignment>5) throw new Exception('Assignment must be between 0 and 5.');
        if($attended<0||$attended>24) throw new Exception('Attended classes must be between 0 and 24.');
        foreach($cts as $i=>$v) if($v<0||$v>20) throw new Exception('Each CT mark must be between 0 and 20.');
        $ctContribution=best_three_ct_average($cts); // CT contribution out of 20.
        $attendanceMark=($attended/24)*5;
        $total=round($mid+$final+$ctContribution+$attendanceMark+$assignment,2);
        $conn->begin_transaction();
        $find=$conn->prepare('SELECT id,marks FROM marks WHERE student_id=? AND subject_id=? AND semester=?');
        $find->bind_param('iis',$sid,$sub,$semester);$find->execute();$old=$find->get_result()->fetch_assoc();
        $user=(int)$_SESSION['user_id'];
        if($old){
            $markId=(int)$old['id'];$oldMarks=(float)$old['marks'];
            $up=$conn->prepare('UPDATE marks SET marks=?,comments=?,updated_by=? WHERE id=?');
            $up->bind_param('dsii',$total,$comments,$user,$markId);$up->execute();
            $hist=$conn->prepare('INSERT INTO grade_history(mark_id,old_marks,new_marks,changed_by) VALUES(?,?,?,?)');
            $hist->bind_param('iddi',$markId,$oldMarks,$total,$user);$hist->execute();
            $del=$conn->prepare('DELETE FROM mark_components WHERE mark_id=?');$del->bind_param('i',$markId);$del->execute();
        } else {
            $ins=$conn->prepare('INSERT INTO marks(student_id,subject_id,semester,marks,comments,updated_by) VALUES(?,?,?,?,?,?)');
            $ins->bind_param('iisdsi',$sid,$sub,$semester,$total,$comments,$user);$ins->execute();$markId=$conn->insert_id;
            $hist=$conn->prepare('INSERT INTO grade_history(mark_id,old_marks,new_marks,changed_by) VALUES(?,NULL,?,?)');
            $hist->bind_param('idi',$markId,$total,$user);$hist->execute();
        }
        $parts=[
            ['midterm','Midterm', $mid,30,30],
            ['final','Final', $final,40,40],
            ['quiz','CT 1',$cts[0],20,20],['quiz','CT 2',$cts[1],20,20],
            ['quiz','CT 3',$cts[2],20,20],['quiz','CT 4',$cts[3],20,20],
            ['assignment','Assignment',$assignment,5,5],
            ['attendance','Attendance',$attended,24,5]
        ];
        $component=$conn->prepare('INSERT INTO mark_components(mark_id,component_type,component_name,score,max_score,weight) VALUES(?,?,?,?,?,?)');
        foreach($parts as [$type,$name,$score,$max,$weight]){
            $component->bind_param('issddd',$markId,$type,$name,$score,$max,$weight);$component->execute();
        }
        $conn->commit();
        $success='Result saved: '.number_format($total,2).'/100. Best 3 CT average: '.number_format($ctContribution,2).'/20. Attendance: '.number_format($attendanceMark,2).'/5 ('.$attended.'/24 classes).';
    } catch(Throwable $e) {
        try{$conn->rollback();}catch(Throwable $ignored){}
        $error=$e->getMessage();
    }
}
$students=$conn->query('SELECT s.id,s.student_id,u.name FROM students s JOIN users u ON u.id=s.user_id ORDER BY s.student_id');
$subjects=$conn->query('SELECT id,subject_code,subject_name,credit FROM subjects ORDER BY subject_code');
$rows=$conn->query('SELECT m.id,s.student_id,u.name student_name,sub.subject_code,sub.subject_name,m.semester,m.marks,m.updated_at FROM marks m JOIN students s ON s.id=m.student_id JOIN users u ON u.id=s.user_id JOIN subjects sub ON sub.id=m.subject_id ORDER BY m.updated_at DESC LIMIT 100');
include '../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACADEMIC CONTROL CENTER</span><h1>Assessment & Grade Center</h1><p class="muted">A complete 100-mark course assessment with automatic CT and attendance calculations.</p></div><span class="heading-tag">✦ UIU grading</span></div>
<?php if($success):?><div class="alert success"><?=h($success)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<section class="assessment-breakdown">
 <div class="assessment-tile tile-mid"><span>Midterm</span><strong>30</strong><small>Marks</small></div>
 <div class="assessment-tile tile-final"><span>Final</span><strong>40</strong><small>Marks</small></div>
 <div class="assessment-tile tile-ct"><span>Best 3 of 4 CTs</span><strong>20</strong><small>Marks</small></div>
 <div class="assessment-tile tile-att"><span>Attendance</span><strong>5</strong><small>Marks · 24 classes</small></div>
 <div class="assessment-tile tile-assignment"><span>Assignment</span><strong>5</strong><small>Marks</small></div>
</section>
<section class="panel assessment-panel"><div class="panel-heading"><div class="panel-icon">✎</div><div><h2>Enter student assessment</h2><p>Enter each assessment score in its actual maximum marks. Total is calculated automatically.</p></div></div>
<form method="post" class="entry-form assessment-form">
 <div class="form-two"><div><label>Student</label><select name="student_id" required><option value="">Choose student</option><?php while($s=$students->fetch_assoc()):?><option value="<?=$s['id']?>"><?=h($s['student_id'].' — '.$s['name'])?></option><?php endwhile;?></select></div><div><label>Course</label><select name="subject_id" required><option value="">Choose course</option><?php while($s=$subjects->fetch_assoc()):?><option value="<?=$s['id']?>"><?=h($s['subject_code'].' — '.$s['subject_name'].' ('.$s['credit'].' credits)')?></option><?php endwhile;?></select></div></div>
 <label>Trimester / semester</label><input name="semester" placeholder="e.g. Spring 2027" required>
 <div class="assessment-input-grid">
  <div class="assessment-input input-mid"><label>Midterm <span>/ 30</span></label><input type="number" name="midterm" min="0" max="30" step="0.01" required placeholder="0–30"></div>
  <div class="assessment-input input-final"><label>Final <span>/ 40</span></label><input type="number" name="final" min="0" max="40" step="0.01" required placeholder="0–40"></div>
  <div class="assessment-input input-ct"><label>CT 1 <span>/ 20</span></label><input type="number" name="ct1" min="0" max="20" step="0.01" required placeholder="0–20"></div>
  <div class="assessment-input input-ct"><label>CT 2 <span>/ 20</span></label><input type="number" name="ct2" min="0" max="20" step="0.01" required placeholder="0–20"></div>
  <div class="assessment-input input-ct"><label>CT 3 <span>/ 20</span></label><input type="number" name="ct3" min="0" max="20" step="0.01" required placeholder="0–20"></div>
  <div class="assessment-input input-ct"><label>CT 4 <span>/ 20</span></label><input type="number" name="ct4" min="0" max="20" step="0.01" required placeholder="0–20"></div>
  <div class="assessment-input input-att"><label>Classes attended <span>/ 24</span></label><input type="number" name="attended_classes" min="0" max="24" step="1" required placeholder="0–24"><small>Missed classes: <b id="missedClasses">24</b></small></div>
  <div class="assessment-input input-assignment"><label>Assignment <span>/ 5</span></label><input type="number" name="assignment" min="0" max="5" step="0.01" required placeholder="0–5"></div>
 </div>
 <div class="live-total-card"><div><span>Live calculated result</span><small>Best 3 CTs + proportional attendance</small></div><strong><b id="liveTotal">0.00</b><small> / 100</small></strong></div>
 <label>Teacher feedback (optional)</label><textarea name="comments" rows="2" maxlength="1000" placeholder="Add feedback for this student..."></textarea>
 <button class="btn btn-primary" type="submit">Save assessment & publish result →</button>
</form></section>
<section class="panel saved-panel"><div class="section-title inside-title"><div><span class="eyebrow">LATEST RECORDS</span><h2>Recently saved results</h2></div><span class="heading-tag">Latest 100</span></div><div class="table-wrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Course</th><th>Semester</th><th>Total / 100</th><th>Updated</th></tr></thead><tbody><?php if($rows->num_rows):while($r=$rows->fetch_assoc()):?><tr><td><?=h($r['student_id'])?></td><td><?=h($r['student_name'])?></td><td><?=h($r['subject_code'].' '.$r['subject_name'])?></td><td><?=h($r['semester'])?></td><td><strong><?=number_format((float)$r['marks'],2)?></strong></td><td><?=h($r['updated_at'])?></td></tr><?php endwhile;else:?><tr><td colspan="6" class="empty">No assessment results have been saved yet.</td></tr><?php endif;?></tbody></table></div></section>
<script>
(()=>{const form=document.querySelector('.assessment-form');if(!form)return;const get=n=>Number(form.elements[n]?.value||0);const inputs=['midterm','final','ct1','ct2','ct3','ct4','attended_classes','assignment'];function update(){const cts=[get('ct1'),get('ct2'),get('ct3'),get('ct4')].sort((a,b)=>b-a);const ct=(cts[0]+cts[1]+cts[2])/3;const attendance=get('attended_classes')/24*5;const total=get('midterm')+get('final')+ct+attendance+get('assignment');document.getElementById('liveTotal').textContent=total.toFixed(2);document.getElementById('missedClasses').textContent=24-Math.min(24,get('attended_classes'));}inputs.forEach(n=>form.elements[n].addEventListener('input',update));update();})();
</script>
<?php include '../includes/footer.php';?>
