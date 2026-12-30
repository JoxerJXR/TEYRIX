<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();require_once __DIR__.'/db.php';
$pdo=teyrix_db();$me=teyrix_db_user();if(!$pdo)teyrix_db_json(array('error'=>'Система сертификатов требует настройки MySQL.'),503);if(!$me)teyrix_db_json(array('error'=>'Войдите в аккаунт.'),401);
try{$q=$pdo->prepare('SELECT public_id,lesson_id,lesson_title,recipient_name,issued_at FROM certificates WHERE user_id=? AND revoked_at IS NULL AND issued_by_admin=1 ORDER BY issued_at DESC');$q->execute(array($me['id']));teyrix_db_json(array('items'=>$q->fetchAll()));}catch(Exception $e){error_log('TEYRIX certificates list: '.$e->getMessage());teyrix_db_json(array('error'=>'Не удалось загрузить сертификаты.'),500);}
