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
 ad_out(array('users'=>$safe,'works'=>isset($showcase['works'])?$showcase['works']:array(),'stats'=>$stats,'logs'=>array_slice(array_reverse($logs),0,100)));
}
if($_SERVER['REQUEST_METHOD']!=='POST')ad_out(array('error'=>'Метод не поддерживается.'),405);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();$action=isset($in['action'])?$in['action']:'';
if($action==='user_role'){$id=isset($in['id'])?$in['id']:'';$role=isset($in['role'])?$in['role']:'user';if(!in_array($role,array('user','moderator'),true))ad_out(array('error'=>'Недопустимая роль.'),422);$found=false;foreach($users as &$u)if(isset($u['id'])&&$u['id']===$id){$u['role']=$role;$found=true;break;}unset($u);if(!$found)ad_out(array('error'=>'Пользователь не найден.'),404);if(!ad_save($dir.'/users.json',$users))ad_out(array('error'=>'Не удалось сохранить роль.'),500);}
elseif($action==='delete_user'){$id=isset($in['id'])?$in['id']:'';$users=array_values(array_filter($users,function($u)use($id){return !isset($u['id'])||$u['id']!==$id;}));if(!ad_save($dir.'/users.json',$users))ad_out(array('error'=>'Не удалось удалить пользователя.'),500);}
elseif($action==='delete_work'){$id=isset($in['id'])?$in['id']:'';$showcase['works']=array_values(array_filter(isset($showcase['works'])?$showcase['works']:array(),function($w)use($id){return !isset($w['id'])||$w['id']!==$id;}));if(!ad_save($dir.'/showcase.json',$showcase))ad_out(array('error'=>'Не удалось удалить работу.'),500);}
elseif($action==='delete_comment'){$workId=isset($in['work_id'])?$in['work_id']:'';$index=isset($in['index'])?(int)$in['index']:-1;$found=false;foreach($showcase['works'] as &$w)if(isset($w['id'])&&$w['id']===$workId){if(isset($w['comments'][$index])){array_splice($w['comments'],$index,1);$found=true;}break;}unset($w);if(!$found)ad_out(array('error'=>'Комментарий не найден.'),404);if(!ad_save($dir.'/showcase.json',$showcase))ad_out(array('error'=>'Не удалось удалить комментарий.'),500);}
else ad_out(array('error'=>'Неизвестное действие.'),400);
$logs[]=array('action'=>$action,'target'=>isset($in['id'])?$in['id']:(isset($in['work_id'])?$in['work_id']:''),'created_at'=>date('c'));ad_save($dir.'/admin-log.json',$logs);ad_out(array('success'=>true));
