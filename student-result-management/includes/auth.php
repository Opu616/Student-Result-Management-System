<?php
if(session_status()===PHP_SESSION_NONE)session_start();require_once __DIR__.'/../config/database.php';
function require_login():void{if(empty($_SESSION['user_id'])){header('Location: /student-result-management/login.php');exit;}}
function require_role(array $roles):void{require_login();if(!in_array($_SESSION['role']??'', $roles,true)){http_response_code(403);exit('Access denied.');}}
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function grade_from_marks(float $m):array{foreach([[90,'A',4],[86,'A-',3.67],[82,'B+',3.33],[78,'B',3],[74,'B-',2.67],[70,'C+',2.33],[66,'C',2],[62,'C-',1.67],[58,'D+',1.33],[55,'D',1]] as $g){if($m>=$g[0])return[$g[1],$g[2]];}return['F',0.0];}
function student_id_auto(mysqli $db):string{for($i=0;$i<30;$i++){$id=str_pad((string)random_int(0,999999999),9,'0',STR_PAD_LEFT);$s=$db->prepare('SELECT id FROM students WHERE student_id=?');$s->bind_param('s',$id);$s->execute();if(!$s->get_result()->num_rows)return$id;}throw new Exception('Could not generate a unique student ID.');}
