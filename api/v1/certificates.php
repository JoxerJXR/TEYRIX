<?php
/* Keep certificate endpoints JSON-only even when PHP encounters a fatal runtime error. */
if(!ob_get_level())ob_start();
register_shutdown_function(function(){
 $last=error_get_last();
 if($last&&in_array($last['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR),true)){
  while(ob_get_level())ob_end_clean();
  if(!headers_sent()){http_response_code(500);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');}
  echo json_encode(array('error'=>'Внутренняя ошибка сервера при обработке сертификата. Проверьте журнал ошибок PHP.'),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
 }
});
require_once __DIR__.'/security.php';teyrix_security_bootstrap();require_once __DIR__.'/db.php';
$pdo=teyrix_db();$me=teyrix_db_user();if(!$pdo)teyrix_db_json(array('error'=>'Система сертификатов требует настройки MySQL.'),503);if(!$me)teyrix_db_json(array('error'=>'Войдите в аккаунт.'),401);
try{$q=$pdo->prepare('SELECT public_id,lesson_id,lesson_title,recipient_name,issued_at FROM certificates WHERE user_id=? AND revoked_at IS NULL AND issued_by_admin=1 ORDER BY issued_at DESC');$q->execute(array($me['id']));teyrix_db_json(array('items'=>$q->fetchAll()));}catch(Throwable $e){error_log('TEYRIX certificates list: '.$e->getMessage());teyrix_db_json(array('error'=>'Не удалось загрузить сертификаты.'),500);}
