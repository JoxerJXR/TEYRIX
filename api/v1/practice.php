<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();require_once __DIR__.'/db.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
function pr_out($d,$s=200){http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$pdo=teyrix_db();if(!$pdo)pr_out(array('error'=>'Практические задания требуют настройки MySQL.'),503);
$me=teyrix_db_user();if(!$me)pr_out(array('error'=>'Войдите в аккаунт.'),401);
$uid=$me['id'];$dir=dirname(__DIR__,2).'/data';
function pr_lesson($id,$dir){$f=$dir.'/lessons.json';$a=is_file($f)?json_decode(file_get_contents($f),true):array();if(is_array($a))foreach($a as $l)if(isset($l['id'])&&$l['id']===$id&&!empty($l['published']))return $l;return null;}
if($_SERVER['REQUEST_METHOD']==='GET'){
 try{$q=$pdo->prepare('SELECT id,parent_id,lesson_id,lesson_title,version_no,status,files_json,work_text,admin_comment,created_at,reviewed_at FROM practice_submissions WHERE user_id=? ORDER BY created_at DESC,id DESC');$q->execute(array($uid));pr_out(array('items'=>$q->fetchAll()));}catch(Exception $e){error_log('TEYRIX practice list: '.$e->getMessage());pr_out(array('error'=>'Не удалось загрузить практические задания.'),500);}
}
if($_SERVER['REQUEST_METHOD']!=='POST')pr_out(array('error'=>'Метод не поддерживается.'),405);
if(!teyrix_rate_allow('practice:'.$uid,10,3600))pr_out(array('error'=>'Слишком много отправок. Попробуйте позже.'),429);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();
$id=isset($in['lesson_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['lesson_id']):'';$lesson=pr_lesson($id,$dir);if(!$lesson)pr_out(array('error'=>'Урок не найден.'),404);
$progressFile=$dir.'/progress.json';$progress=is_file($progressFile)?json_decode(file_get_contents($progressFile),true):array();$done=!empty($progress[$uid]['completed'][$id]);$test=!empty($progress[$uid]['tests'][$id]['passed']);if(!$done&&!$test)pr_out(array('error'=>'Сначала заверши урок и отметь его прохождение.'),403);
$files=isset($in['files'])&&is_array($in['files'])?$in['files']:array();if(count($files)>5)pr_out(array('error'=>'Можно прикрепить не более пяти файлов к одной попытке.'),422);$clean=array();foreach($files as $f){if(!is_array($f)||empty($f['url'])||strpos($f['url'],'/uploads/practice/')!==0)continue;$base=basename($f['url']);$disk=$dir.'/../uploads/practice/'.$base;if(!is_file($disk))continue;$clean[]=array('url'=>'/uploads/practice/'.$base,'name'=>isset($f['name'])?substr(basename($f['name']),0,180):$base);}
$work=isset($in['work_text'])?trim((string)$in['work_text']):'';if(strlen($work)>10000)$work=substr($work,0,10000);if(!$clean&&$work==='')pr_out(array('error'=>'Прикрепите файл или добавьте описание выполненной работы.'),422);
try{
 $q=$pdo->prepare("SELECT id,parent_id,version_no,status FROM practice_submissions WHERE user_id=? AND lesson_id=? ORDER BY created_at DESC,id DESC LIMIT 1");$q->execute(array($uid,$id));$last=$q->fetch();
 if($last&&$last['status']==='pending')pr_out(array('error'=>'Ваша работа уже ожидает проверки.'),409);
 if($last&&$last['status']==='approved')pr_out(array('error'=>'По этому уроку сертификат уже выдан.'),409);
 $root=$last?((int)$last['parent_id']?(int)$last['parent_id']:(int)$last['id']):null;$version=$last?(int)$last['version_no']+1:1;
 $q=$pdo->prepare("INSERT INTO practice_submissions(parent_id,user_id,lesson_id,lesson_title,version_no,status,files_json,work_text,created_at) VALUES(?,?,?,?,?,'pending',?,?,NOW())");
 $q->execute(array($root,$uid,$id,$lesson['title'],$version,json_encode($clean,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),$work));
 $n=$pdo->prepare("INSERT INTO notifications(user_id,kind,title,body,url,created_at) SELECT id,'practice','Новое практическое задание','Пользователь отправил работу по уроку: ?', '/jxr/',NOW() FROM users WHERE role IN ('admin','moderator')");$n->execute(array($lesson['title']));
 pr_out(array('success'=>true,'id'=>(int)$pdo->lastInsertId(),'version'=>$version,'status'=>'pending'));
}catch(Exception $e){error_log('TEYRIX practice submit: '.$e->getMessage());pr_out(array('error'=>'Не удалось отправить работу. Проверьте настройку базы данных.'),500);}
