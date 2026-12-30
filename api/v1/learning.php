<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(empty($_SESSION['teyrix_user']['id'])){http_response_code(401);echo json_encode(array('error'=>'Войдите в аккаунт, чтобы сохранять прогресс обучения.'));exit;}
$dir=dirname(__DIR__,2).'/data';if(!is_dir($dir))@mkdir($dir,0750,true);$file=$dir.'/progress.json';
function lp_read($f){if(!is_file($f))return array();$d=json_decode(file_get_contents($f),true);return is_array($d)?$d:array();}
function lp_out($d,$s=200){http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function lp_lesson($id,$dir){$p=$dir.'/lessons.json';if(!is_file($p))return null;$a=json_decode(file_get_contents($p),true);if(!is_array($a))return null;foreach($a as $l)if(isset($l['id'])&&$l['id']===$id&&!empty($l['published']))return $l;return null;}
$data=lp_read($file);$uid=$_SESSION['teyrix_user']['id'];require_once __DIR__.'/db.php';$pdo=teyrix_db();if(!isset($data[$uid]))$data[$uid]=array('completed'=>array(),'tests'=>array());
if($_SERVER['REQUEST_METHOD']==='GET'){lp_out($data[$uid]);}
if($_SERVER['REQUEST_METHOD']!=='POST')lp_out(array('error'=>'Метод не поддерживается.'),405);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();$action=isset($in['action'])?$in['action']:'';
$id=isset($in['lesson_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['lesson_id']):'';$lesson=lp_lesson($id,$dir);if(!$lesson)lp_out(array('error'=>'Урок не найден.'),404);
if($action==='complete'){$already=isset($data[$uid]['completed'][$id]);$data[$uid]['completed'][$id]=date('c');$ok=file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX);if($ok===false)lp_out(array('error'=>'Не удалось сохранить прогресс.'),500);$reward=null;if($pdo&&!$already){try{$reward=teyrix_db_award($pdo,$uid,'lesson_complete',50,$id);$q=$pdo->prepare('SELECT COUNT(*) FROM user_achievements WHERE user_id=?');$q->execute(array($uid));$q2=$pdo->prepare('SELECT COUNT(*) FROM progress_dummy WHERE 1=0');}catch(Exception $e){error_log('TEYRIX XP: '.$e->getMessage());}}lp_out(array('success'=>true,'completed'=>$data[$uid]['completed'],'xp'=>$reward));}
if($action==='test'){
 $quiz=isset($lesson['quiz'])?$lesson['quiz']:array();if(is_string($quiz))$quiz=json_decode($quiz,true);if(!is_array($quiz)||!count($quiz))lp_out(array('error'=>'Для этого урока тест пока не опубликован.'),422);
 $answers=isset($in['answers'])&&is_array($in['answers'])?$in['answers']:array();$correct=0;$total=count($quiz);
 foreach($quiz as $i=>$q){$answer=isset($answers[$i])?(int)$answers[$i]:-1;$expected=isset($q['answer'])?(int)$q['answer']:-2;if($answer===$expected)$correct++;}
 $score=(int)round($correct/$total*100);$attempt=array('score'=>$score,'correct'=>$correct,'total'=>$total,'passed'=>$score>=70,'created_at'=>date('c'));$data[$uid]['tests'][$id]=$attempt;$newlyCompleted=$score>=70&&!isset($data[$uid]['completed'][$id]);if($score>=70)$data[$uid]['completed'][$id]=date('c');
 if(file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)===false)lp_out(array('error'=>'Не удалось сохранить результат теста.'),500);
 $reward=null;if($pdo&&$newlyCompleted){try{$reward=teyrix_db_award($pdo,$uid,'lesson_complete',50,$id);}catch(Exception $e){error_log('TEYRIX XP: '.$e->getMessage());}}lp_out(array('success'=>true,'result'=>$attempt,'completed'=>$data[$uid]['completed'],'xp'=>$reward));
}
lp_out(array('error'=>'Неизвестное действие.'),400);
