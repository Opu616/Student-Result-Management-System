<?php
require_once '../includes/auth.php';
require_role(['admin']);
$page_title='Teacher Management'; $success=''; $error='';
if(empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$csrf=$_SESSION['csrf_token'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($csrf,$_POST['csrf_token']??'')) $error='Your session expired. Refresh and try again.';
 else {
  $action=$_POST['action']??'';
  try {
   if($action==='create'){
    $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $department=trim($_POST['department']??''); $password=$_POST['password']??'';
    if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<8) throw new Exception('Enter a name, valid email and password of at least 8 characters.');
    $conn->begin_transaction();
    $hash=password_hash($password,PASSWORD_DEFAULT); $role='teacher';
    $q=$conn->prepare("INSERT INTO users(name,email,password,role) VALUES(?,?,?,?)"); $q->bind_param('ssss',$name,$email,$hash,$role); $q->execute(); $uid=$conn->insert_id;
    $q=$conn->prepare('INSERT INTO teachers(user_id,department) VALUES(?,?)'); $q->bind_param('is',$uid,$department); $q->execute();
    $conn->commit(); $success='Teacher account created successfully. The teacher can now sign in.';
   } elseif($action==='delete'){
    $id=(int)($_POST['id']??0); if($id===(int)$_SESSION['user_id']) throw new Exception('You cannot delete your own account.');
    $q=$conn->prepare("DELETE FROM users WHERE id=? AND role='teacher'"); $q->bind_param('i',$id); $q->execute(); $success='Teacher account deleted.';
   }
  }catch(Throwable $e){ if($conn->errno || $conn->connect_errno===0){try{$conn->rollback();}catch(Throwable $ignore){}} $error=($e instanceof mysqli_sql_exception && $e->getCode()===1062)?'This email is already registered.':$e->getMessage(); }
 }
}
$rows=$conn->query("SELECT u.id,u.name,u.email,COALESCE(t.department,'') department FROM users u LEFT JOIN teachers t ON t.user_id=u.id WHERE u.role='teacher' ORDER BY u.name");
include '../includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">ACADEMIC TEAM</span><h1>Teacher Management</h1><p class="muted">Create teacher login accounts and manage your teaching staff.</p></div><span class="heading-tag">Staff administration</span></div>
<?php if($success):?><div class="alert success"><?=h($success)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=h($error)?></div><?php endif;?>
<div class="student-admin-layout"><section class="panel student-admin-form"><div class="panel-heading"><div class="panel-icon">✎</div><div><h2>Add a new teacher</h2><p>Teacher role is assigned automatically.</p></div></div>
<form method="post" class="entry-form"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="action" value="create"><label>Teacher full name</label><input name="name" required placeholder="Full name"><label>Email address (login)</label><input type="email" name="email" required placeholder="teacher@uiu.ac.bd"><label>Department</label><input name="department" placeholder="e.g. Computer Science & Engineering"><label>Temporary password</label><input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters"><button class="btn btn-primary" type="submit">＋ Create teacher account</button></form></section><aside class="student-admin-help"><div class="tip-card"><span class="tip-icon">✦</span><h3>Teacher access</h3><ol><li>Enter the teacher's name and email.</li><li>Set a temporary password.</li><li>Share the login details securely.</li><li>Teacher can sign in and enter student grades.</li></ol></div></aside></div>
<section class="panel saved-panel"><div class="section-title inside-title"><div><span class="eyebrow">STAFF DIRECTORY</span><h2>Registered teachers</h2></div><span class="heading-tag"><?=$rows->num_rows?> teachers</span></div><div class="table-wrap"><table><thead><tr><th>Teacher</th><th>Email</th><th>Department</th><th>Action</th></tr></thead><tbody><?php if($rows->num_rows):while($r=$rows->fetch_assoc()):?><tr><td><?=h($r['name'])?></td><td><?=h($r['email'])?></td><td><?=h($r['department'])?></td><td><form method="post" onsubmit="return confirm('Delete this teacher account?')"><input type="hidden" name="csrf_token" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="mini-action danger-action" type="submit">Delete</button></form></td></tr><?php endwhile;else:?><tr><td colspan="4" class="empty">No teachers have been added yet.</td></tr><?php endif;?></tbody></table></div></section>
<?php include '../includes/footer.php';?>
