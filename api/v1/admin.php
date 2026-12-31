<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(empty($_SESSION['teyrix_admin'])){http_response_code(401);echo json_encode(array('error'=>'Требуется вход администратора.'));exit;}
$dir=dirname(__DIR__,2).'/data';if(!is_dir($dir))@mkdir($dir,0750,true);
function ad_read($f,$d=array()){$v=is_file($f)?json_decode(file_get_contents($f),true):$d;return is_array($v)?$v:$d;}
function ad_save($f,$d){return file_put_contents($f,json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false;}
function ad_out($d,$s=200){http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$users=ad_read($dir.'/users.json');$showcase=ad_read($dir.'/showcase.json',array('works'=>array()));$logs=ad_read($dir.'/admin-log.json');
if($_SERVER['REQUEST_METHOD']==='GET'){
 $safe=array();foreach($users as $u)$safe[]=array('id'=>$u['id'],'username'=>$u['username'],'email'=>$u['email'],'role'=>isset($u['role'])?$u['role']:'user','created_at'=>$u['created_at']);
 $stats=array();foreach(array('lessons','news','programs','courses','downloads','games','articles') as $f)$stats[$f]=count(ad_read($dir.'/'.$f.'.json'));
 $submissions=array();require_once __DIR__.'/db.php';$pdo=teyrix_db();if($pdo){try{$q=$pdo->query("SELECT p.id,p.parent_id,p.user_id,p.lesson_id,p.lesson_title,p.version_no,p.status,p.files_json,p.work_text,p.created_at,u.username,u.display_name FROM practice_submissions p JOIN users u ON u.id=p.user_id WHERE p.status='pending' ORDER BY p.created_at ASC");$submissions=$q->fetchAll();}catch(Exception $e){error_log('TEYRIX admin practice queue: '.$e->getMessage());}}
 ad_out(array('users'=>$safe,'works'=>isset($showcase['works'])?$showcase['works']:array(),'stats'=>$stats,'logs'=>array_slice(array_reverse($logs),0,100),'submissions'=>$submissions));
}
if($_SERVER['REQUEST_METHOD']!=='POST')ad_out(array('error'=>'Метод не поддерживается.'),405);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();$action=isset($in['action'])?$in['action']:'';
if($action==='migrate_legacy_users'){
 require_once __DIR__.'/db.php';$pdo=teyrix_db();if(!$pdo)ad_out(array('error'=>'База MySQL недоступна. Проверьте data/db-config.php.'),503);
 $inserted=0;$updatedCount=0;$skipped=0;
 try{$pdo->beginTransaction();
  foreach($users as $legacy){
   $id=isset($legacy['id'])?(string)$legacy['id']:'';$username=trim(isset($legacy['username'])?(string)$legacy['username']:'');$email=strtolower(trim(isset($legacy['email'])?(string)$legacy['email']:''));
   $hash=isset($legacy['password_hash'])?(string)$legacy['password_hash']:'';
   if($id===''||strlen($id)>48||$username===''||strlen($username)>32||!preg_match('/^[a-zA-Zа-яА-ЯёЁ0-9_.-]+$/u',$username)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190||$hash===''||strlen($hash)>255){$skipped++;continue;}
   $q=$pdo->prepare('SELECT id FROM users WHERE id=? OR username=? OR email=?');$q->execute(array($id,$username,$email));$matches=$q->fetchAll(PDO::FETCH_COLUMN);
   $conflict=false;$same=false;foreach($matches as $match){if((string)$match===$id)$same=true;else $conflict=true;}
   if($conflict){$skipped++;continue;}
   $verified=isset($legacy['email_verified'])?((int)$legacy['email_verified']?1:0):1;
   $role=isset($legacy['role'])&&in_array($legacy['role'],array('user','moderator'),true)?$legacy['role']:'user';
   $display=trim(isset($legacy['display_name'])?(string)$legacy['display_name']:$username);if($display==='')$display=$username;
   $bio=isset($legacy['bio'])?(string)$legacy['bio']:'';$website=isset($legacy['website'])?(string)$legacy['website']:'';$avatar=isset($legacy['avatar'])?(string)$legacy['avatar']:'';if(function_exists('mb_substr')){$display=mb_substr($display,0,60,'UTF-8');$website=mb_substr($website,0,500,'UTF-8');$avatar=mb_substr($avatar,0,500,'UTF-8');}else{$display=substr($display,0,60);$website=substr($website,0,500);$avatar=substr($avatar,0,500);}
   $createdTs=isset($legacy['created_at'])?strtotime($legacy['created_at']):false;$created=$createdTs?date('Y-m-d H:i:s',$createdTs):date('Y-m-d H:i:s');
   $updatedTs=isset($legacy['updated_at'])?strtotime($legacy['updated_at']):false;$updatedAt=$updatedTs?date('Y-m-d H:i:s',$updatedTs):null;
   if($same){$q=$pdo->prepare('UPDATE users SET username=?,email=?,password_hash=?,email_verified=?,role=?,display_name=?,bio=?,website=?,avatar=?,created_at=?,updated_at=? WHERE id=?');$q->execute(array($username,$email,$hash,$verified,$role,$display,$bio,$website,$avatar,$created,$updatedAt,$id));$updatedCount++;}
   else{$q=$pdo->prepare('INSERT INTO users(id,username,email,password_hash,email_verified,role,display_name,bio,website,avatar,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');$q->execute(array($id,$username,$email,$hash,$verified,$role,$display,$bio,$website,$avatar,$created,$updatedAt));$inserted++;}
   $q=$pdo->prepare('INSERT IGNORE INTO user_stats(user_id,xp,level,updated_at) VALUES(?,0,1,NOW())');$q->execute(array($id));
  }
  $pdo->commit();
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();error_log('TEYRIX legacy user migration: '.$e->getMessage());ad_out(array('error'=>'Не удалось перенести пользователей. Проверьте структуру MySQL и повторите попытку.'),500);}
 $logs[]=array('action'=>'migrate_legacy_users','target'=>'inserted='.$inserted.', updated='.$updatedCount.', skipped='.$skipped,'created_at'=>date('c'));ad_save($dir.'/admin-log.json',$logs);
 ad_out(array('success'=>true,'inserted'=>$inserted,'updated'=>$updatedCount,'skipped'=>$skipped,'message'=>'Перенос завершён. Пароли и идентификаторы пользователей сохранены.'));
}
if($action==='user_role'){
 $id=isset($in['id'])?$in['id']:'';$role=isset($in['role'])?$in['role']:'user';if(!in_array($role,array('user','moderator'),true))ad_out(array('error'=>'Недопустимая роль.'),422);
 $found=false;foreach($users as &$u)if(isset($u['id'])&&$u['id']===$id){$u['role']=$role;$found=true;break;}unset($u);if(!$found)ad_out(array('error'=>'Пользователь не найден.'),404);
 require_once __DIR__.'/db.php';$pdo=teyrix_db();if($pdo){try{$q=$pdo->prepare('UPDATE users SET role=? WHERE id=?');$q->execute(array($role,$id));}catch(Exception $e){error_log('TEYRIX admin role sync: '.$e->getMessage());ad_out(array('error'=>'Не удалось обновить роль в MySQL.'),500);}}
 if(!ad_save($dir.'/users.json',$users))ad_out(array('error'=>'Не удалось сохранить роль.'),500);
}
elseif($action==='delete_user'){
 $id=isset($in['id'])?$in['id']:'';$exists=false;foreach($users as $u)if(isset($u['id'])&&$u['id']===$id){$exists=true;break;}if(!$exists)ad_out(array('error'=>'Пользователь не найден.'),404);
 $updated=array_values(array_filter($users,function($u)use($id){return !isset($u['id'])||$u['id']!==$id;}));
 require_once __DIR__.'/db.php';$pdo=teyrix_db();if($pdo)$pdo->beginTransaction();
 try{if($pdo){$q=$pdo->prepare('DELETE FROM users WHERE id=?');$q->execute(array($id));}
  if(!ad_save($dir.'/users.json',$updated))throw new Exception('Не удалось сохранить список пользователей.');
  $users=$updated;if($pdo)$pdo->commit();
 }catch(Exception $e){if($pdo&&$pdo->inTransaction())$pdo->rollBack();error_log('TEYRIX admin delete user: '.$e->getMessage());ad_out(array('error'=>'Не удалось удалить пользователя. Проверьте базу и права на папку data.'),500);}
}
elseif($action==='delete_work'){$id=isset($in['id'])?$in['id']:'';$showcase['works']=array_values(array_filter(isset($showcase['works'])?$showcase['works']:array(),function($w)use($id){return !isset($w['id'])||$w['id']!==$id;}));if(!ad_save($dir.'/showcase.json',$showcase))ad_out(array('error'=>'Не удалось удалить работу.'),500);}
elseif($action==='delete_comment'){$workId=isset($in['work_id'])?$in['work_id']:'';$index=isset($in['index'])?(int)$in['index']:-1;$found=false;foreach($showcase['works'] as &$w)if(isset($w['id'])&&$w['id']===$workId){if(isset($w['comments'][$index])){array_splice($w['comments'],$index,1);$found=true;}break;}unset($w);if(!$found)ad_out(array('error'=>'Комментарий не найден.'),404);if(!ad_save($dir.'/showcase.json',$showcase))ad_out(array('error'=>'Не удалось удалить комментарий.'),500);}
elseif($action==='practice_comment'||$action==='practice_issue'){
 require_once __DIR__.'/db.php';$pdo=teyrix_db();if(!$pdo)ad_out(array('error'=>'Для проверки практических работ требуется настроенный MySQL.'),503);
 $sid=isset($in['submission_id'])?(int)$in['submission_id']:0;$q=$pdo->prepare("SELECT p.*,u.display_name,u.username FROM practice_submissions p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.status='pending'");$q->execute(array($sid));$submission=$q->fetch();if(!$submission)ad_out(array('error'=>'Заявка не найдена или уже обработана.'),404);
 if($action==='practice_comment'){
  $comment=isset($in['comment'])?trim((string)$in['comment']):'';if($comment==='')ad_out(array('error'=>'Напишите комментарий с рекомендациями по доработке.'),422);if(strlen($comment)>5000)$comment=substr($comment,0,5000);
  $q=$pdo->prepare("UPDATE practice_submissions SET status='revision_requested',admin_comment=?,reviewed_at=NOW() WHERE id=? AND status='pending'");$q->execute(array($comment,$sid));if(!$q->rowCount())ad_out(array('error'=>'Заявка уже была обработана.'),409);
  $n=$pdo->prepare("INSERT INTO notifications(user_id,kind,title,body,url,created_at) VALUES(?,?,?,?,?,NOW())");$n->execute(array($submission['user_id'],'practice_feedback','Нужно доработать практическое задание','По уроку «'.$submission['lesson_title'].'»: '.$comment,'/lessons.php'));
 }else{
  $public=bin2hex(random_bytes(16));$pdo->beginTransaction();try{
   $recipient=!empty($submission['display_name'])?$submission['display_name']:$submission['username'];
   $q=$pdo->prepare("UPDATE certificates SET public_id=?,lesson_title=?,recipient_name=?,issued_at=NOW(),revoked_at=NULL,issued_by_admin=1 WHERE user_id=? AND lesson_id=?");$q->execute(array($public,$submission['lesson_title'],$recipient,$submission['user_id'],$submission['lesson_id']));
   if(!$q->rowCount()){$q=$pdo->prepare("INSERT INTO certificates(public_id,user_id,lesson_id,lesson_title,recipient_name,issued_at,issued_by_admin) VALUES(?,?,?,?,?,NOW(),1)");$q->execute(array($public,$submission['user_id'],$submission['lesson_id'],$submission['lesson_title'],$recipient));}
   $q=$pdo->prepare("UPDATE practice_submissions SET status='approved',reviewed_at=NOW(),admin_comment=NULL WHERE id=? AND status='pending'");$q->execute(array($sid));if(!$q->rowCount())throw new Exception('Заявка уже обработана.');
   $n=$pdo->prepare("INSERT INTO notifications(user_id,kind,title,body,url,created_at) VALUES(?,?,?,?,?,NOW())");$n->execute(array($submission['user_id'],'certificate','Выдан сертификат TEYRIX','Администрация проверила вашу работу и выдала сертификат по уроку «'.$submission['lesson_title'].'».','/my-certificates.php'));$pdo->commit();
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('TEYRIX certificate issuance failed: '.$e->getMessage());ad_out(array('error'=>'Не удалось выдать сертификат. Проверьте структуру таблицы certificates и журнал PHP.'),500);}
 }
 $logs[]=array('action'=>$action,'target'=>'practice:'.$sid,'created_at'=>date('c'));ad_save($dir.'/admin-log.json',$logs);ad_out(array('success'=>true));
}
else ad_out(array('error'=>'Неизвестное действие.'),400);
$logs[]=array('action'=>$action,'target'=>isset($in['id'])?$in['id']:(isset($in['work_id'])?$in['work_id']:''),'created_at'=>date('c'));ad_save($dir.'/admin-log.json',$logs);ad_out(array('success'=>true));
