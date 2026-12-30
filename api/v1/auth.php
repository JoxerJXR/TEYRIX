<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir=dirname(__DIR__,2).'/data';
if(!is_dir($dir))@mkdir($dir,0750,true);
$file=$dir.'/users.json';
function ua_read($f){if(!is_file($f))return array();$v=json_decode(file_get_contents($f),true);return is_array($v)?$v:array();}
function ua_save($f,$v){return file_put_contents($f,json_encode($v,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false;}
function ua_out($v,$s=200){http_response_code($s);echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function ua_public($u){return array('id'=>$u['id'],'username'=>$u['username'],'email'=>$u['email'],'created_at'=>$u['created_at'],'role'=>isset($u['role'])?$u['role']:'user');}
$users=ua_read($file);
if($_SERVER['REQUEST_METHOD']==='GET'){
 if(isset($_SESSION['teyrix_user'])&&is_array($_SESSION['teyrix_user']))ua_out(array('authenticated'=>true,'user'=>$_SESSION['teyrix_user']));
 ua_out(array('authenticated'=>false));
}
if($_SERVER['REQUEST_METHOD']!=='POST')ua_out(array('error'=>'Метод не поддерживается.'),405);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();$action=isset($in['action'])?$in['action']:'';
if($action==='register'){
 $username=trim(strip_tags(isset($in['username'])?$in['username']:''));$email=strtolower(trim(isset($in['email'])?$in['email']:''));$password=isset($in['password'])?(string)$in['password']:'';
 if(strlen($username)<3||strlen($username)>32||!preg_match('/^[a-zA-Zа-яА-ЯёЁ0-9_.-]+$/u',$username))ua_out(array('error'=>'Логин: от 3 до 32 символов, буквы, цифры, точка, дефис или подчёркивание.'),422);
 if(!filter_var($email,FILTER_VALIDATE_EMAIL))ua_out(array('error'=>'Укажите корректную электронную почту.'),422);
 if(strlen($password)<8)ua_out(array('error'=>'Пароль должен содержать минимум 8 символов.'),422);
 foreach($users as $u)if(strtolower($u['username'])===strtolower($username)||strtolower($u['email'])===$email)ua_out(array('error'=>'Такой логин или почта уже зарегистрированы.'),409);
 $u=array('id'=>bin2hex(random_bytes(12)),'username'=>$username,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>'user','created_at'=>date('c'));
 $users[]=$u;if(!ua_save($file,$users))ua_out(array('error'=>'Не удалось сохранить аккаунт. Проверьте права на папку data.'),500);
 session_regenerate_id(true);$_SESSION['teyrix_user']=ua_public($u);ua_out(array('success'=>true,'user'=>$_SESSION['teyrix_user']));
}
if($action==='login'){
 $login=strtolower(trim(isset($in['login'])?$in['login']:''));$password=isset($in['password'])?(string)$in['password']:'';
 foreach($users as $u)if(strtolower($u['username'])===$login||strtolower($u['email'])===$login){if(password_verify($password,$u['password_hash'])){session_regenerate_id(true);$_SESSION['teyrix_user']=ua_public($u);ua_out(array('success'=>true,'user'=>$_SESSION['teyrix_user']));}break;}
 ua_out(array('error'=>'Неверный логин, почта или пароль.'),403);
}
if($action==='logout'){unset($_SESSION['teyrix_user']);session_regenerate_id(true);ua_out(array('success'=>true));}
ua_out(array('error'=>'Неизвестное действие.'),400);
