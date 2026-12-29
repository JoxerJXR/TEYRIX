<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$dir=dirname(__DIR__,2).'/data';
if(!is_dir($dir)){mkdir($dir,0750,true);}
$lessonsFile=$dir.'/lessons.json';$newsFile=$dir.'/news.json';$usersFile=$dir.'/admin.json';
function read_json(string $p,array $fallback=[]):array{if(!is_file($p))return $fallback;$v=json_decode((string)file_get_contents($p),true);return is_array($v)?$v:$fallback;}
function save_json(string $p,array $v):bool{return file_put_contents($p,json_encode($v,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false;}
function out(array $v,int $code=200):never{http_response_code($code);echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$lessons=read_json($lessonsFile);$news=read_json($newsFile);
$type=$_GET['type']??'';
if($_SERVER['REQUEST_METHOD']==='GET'){
 if($type==='summary'){$published=array_values(array_filter($news,fn($n)=>!empty($n['published'])));usort($published,fn($a,$b)=>strcmp($b['created_at']??'',$a['created_at']??''));out(['lesson_count'=>count(array_filter($lessons,fn($l)=>!empty($l['published']))),'latest_news'=>$published[0]??null]);}
 if($type==='lessons'){$program=$_GET['program']??'';$items=array_values(array_filter($lessons,fn($l)=>!empty($l['published'])&&(!$program||($l['program']??'')===$program)));out(['items'=>$items]);}
 if($type==='news'){$id=$_GET['id']??'';$items=array_values(array_filter($news,fn($n)=>!empty($n['published'])&&(!$id||($n['id']??'')===$id)));usort($items,fn($a,$b)=>strcmp($b['created_at']??'',$a['created_at']??''));out(['items'=>$items]);}
 if($type==='auth')out(['authenticated'=>!empty($_SESSION['teyrix_admin'])]);
 out(['error'=>'Unknown request'],404);
}
if($_SERVER['REQUEST_METHOD']!=='POST')out(['error'=>'Method not allowed'],405);
$input=json_decode((string)file_get_contents('php://input'),true)??[];$action=$input['action']??'';
$users=read_json($usersFile);
if($action==='setup'){
 if(!empty($users['password_hash']))out(['error'=>'Admin already configured'],409);
 $pass=(string)($input['password']??'');if(strlen($pass)<12)out(['error'=>'Пароль должен содержать минимум 12 символов'],422);
 save_json($usersFile,['password_hash'=>password_hash($pass,PASSWORD_DEFAULT)]);
 $_SESSION['teyrix_admin']=true;out(['success'=>true]);
}
if($action==='login'){
 $pass=(string)($input['password']??'');if(empty($users['password_hash'])||!password_verify($pass,$users['password_hash']))out(['error'=>'Неверный пароль'],403);
 session_regenerate_id(true);$_SESSION['teyrix_admin']=true;out(['success'=>true]);
}
if($action==='logout'){$_SESSION=[];session_destroy();out(['success'=>true]);}
if(empty($_SESSION['teyrix_admin']))out(['error'=>'Требуется вход администратора'],401);
if($action==='create'){
 $kind=$input['kind']??'';$title=trim((string)($input['title']??''));$body=trim((string)($input['body']??''));if(!in_array($kind,['lesson','news'],true)||$title===''||$body==='')out(['error'=>'Заполните заголовок и текст'],422);
 $id=bin2hex(random_bytes(6));$item=['id'=>$id,'title'=>$title,'body'=>$body,'excerpt'=>mb_substr(strip_tags($body),0,180),'created_at'=>gmdate('c'),'date'=>date('d.m.Y'),'published'=>true];
 if($kind==='lesson'){$item['program']=(string)($input['program']??'photoshop');$item['image']=(string)($input['image']??'');$item['youtube']=(string)($input['youtube']??'');$lessons[]=$item;save_json($lessonsFile,$lessons);}
 else{$item['image']=(string)($input['image']??'');$item['youtube']=(string)($input['youtube']??'');$news[]=$item;save_json($newsFile,$news);}
 out(['success'=>true,'item'=>$item]);
}
out(['error'=>'Unknown action'],400);
