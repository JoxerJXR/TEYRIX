<?php
/* JSON-only certificate list endpoint. */
if(!ob_get_level())ob_start();
register_shutdown_function(function(){
 $last=error_get_last();
 if($last&&in_array($last['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR),true)){
  while(ob_get_level())ob_end_clean();
  if(!headers_sent()){http_response_code(500);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');}
  echo json_encode(array('error'=>'Внутренняя ошибка сервера при обработке сертификатов. Проверьте журнал PHP.'),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
 }
});
require_once __DIR__.'/security.php';
teyrix_security_bootstrap();
require_once __DIR__.'/db.php';
$pdo=teyrix_db();
$me=teyrix_db_user();
if(!$pdo)teyrix_db_json(array('error'=>'Не удалось подключиться к MySQL. Проверьте data/db-config.php и доступность базы.'),503);
if(!$me)teyrix_db_json(array('error'=>'Войдите в аккаунт.'),401);
try{
 $check=$pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='certificates'");
 $check->execute();
 if(!(int)$check->fetchColumn())teyrix_db_json(array('error'=>'В базе отсутствует таблица certificates. Выполните database/migrations/20261231_certificates_repair.sql в phpMyAdmin.'),503);
 $check=$pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='certificates' AND COLUMN_NAME IN ('public_id','user_id','lesson_id','lesson_title','recipient_name','issued_at','revoked_at','issued_by_admin')");
 $check->execute();
 if((int)$check->fetchColumn()!==8)teyrix_db_json(array('error'=>'Структура таблицы certificates неполная. Выполните миграцию database/migrations/20261231_certificates_repair.sql и проверьте database/schema.sql.'),503);
 $q=$pdo->prepare('SELECT public_id,lesson_id,lesson_title,recipient_name,issued_at FROM certificates WHERE user_id=? AND revoked_at IS NULL AND issued_by_admin=1 ORDER BY issued_at DESC');
 $q->execute(array($me['id']));
 teyrix_db_json(array('items'=>$q->fetchAll()),200);
}catch(Throwable $e){
 error_log('TEYRIX certificates list: '.$e->getMessage());
 teyrix_db_json(array('error'=>'Не удалось прочитать список сертификатов. Проверьте структуру базы данных или журнал PHP.'),500);
}
