<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();require_once __DIR__.'/db.php';
$pdo=teyrix_db();if(!$pdo)teyrix_db_json(array('error'=>'Система сертификатов требует настроенного MySQL.'),503);
$me=teyrix_db_user();if(!$me)teyrix_db_json(array('error'=>'Войдите в аккаунт.'),401);
if($_SERVER['REQUEST_METHOD']!=='GET')teyrix_db_json(array('error'=>'Выдача сертификатов доступна только администрации.'),405);
$id=isset($_GET['id'])?preg_replace('/[^a-f0-9]/','',strtolower($_GET['id'])):'';
$lesson=isset($_GET['lesson'])?preg_replace('/[^a-zA-Z0-9_-]/','',$_GET['lesson']):'';
try{
 if($id!==''){$q=$pdo->prepare('SELECT public_id,lesson_id,lesson_title,recipient_name,issued_at FROM certificates WHERE public_id=? AND user_id=? AND revoked_at IS NULL AND issued_by_admin=1');$q->execute(array($id,$me['id']));$c=$q->fetch();}
 else{$q=$pdo->prepare('SELECT public_id,lesson_id,lesson_title,recipient_name,issued_at FROM certificates WHERE user_id=? AND lesson_id=? AND revoked_at IS NULL AND issued_by_admin=1');$q->execute(array($me['id'],$lesson));$c=$q->fetch();}
 if(!$c)teyrix_db_json(array('error'=>'Сертификат ещё не выдан администрацией.'),404);
 $c['verify_url']='https://teyrix.ru/verify.php?id='.rawurlencode($c['public_id']);teyrix_db_json($c);
}catch(Exception $e){error_log('TEYRIX certificate read: '.$e->getMessage());teyrix_db_json(array('error'=>'Не удалось загрузить сертификат.'),500);}
