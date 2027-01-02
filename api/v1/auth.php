<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();require_once __DIR__.'/db.php';require_once __DIR__.'/mailer.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir=dirname(__DIR__,2).'/data';
if(!is_dir($dir))@mkdir($dir,0750,true);
$file=$dir.'/users.json';
function ua_read($f){if(!is_file($f))return array();$v=json_decode(file_get_contents($f),true);return is_array($v)?$v:array();}
function ua_save($f,$v){return file_put_contents($f,json_encode($v,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false;}
function ua_out($v,$s=200){http_response_code($s);echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function ua_public($u,$private=true){$p=array('id'=>$u['id'],'username'=>$u['username'],'created_at'=>$u['created_at'],'role'=>isset($u['role'])?$u['role']:'user','display_name'=>isset($u['display_name'])?$u['display_name']:$u['username'],'bio'=>isset($u['bio'])?$u['bio']:'','website'=>isset($u['website'])?$u['website']:'','avatar'=>isset($u['avatar'])?$u['avatar']:'');if($private)$p['email']=$u['email'];return $p;}
function ua_stats($uid,$dir){$stats=array('completed_lessons'=>0,'showcase_works'=>0);$p=$dir.'/progress.json';if(is_file($p)){$v=json_decode(file_get_contents($p),true);if(isset($v[$uid]['completed'])&&is_array($v[$uid]['completed']))$stats['completed_lessons']=count($v[$uid]['completed']);}$s=$dir.'/showcase.json';if(is_file($s)){$v=json_decode(file_get_contents($s),true);if(isset($v['works'])&&is_array($v['works']))foreach($v['works'] as $w)if(isset($w['owner_user'])&&$w['owner_user']===$uid)$stats['showcase_works']++;}return $stats;}
$users=ua_read($file);
if($_SERVER['REQUEST_METHOD']==='GET'){
 if(isset($_GET['user'])){$wanted=strtolower(trim($_GET['user']));foreach($users as $u)if(strtolower($u['username'])===$wanted&&(!isset($u['email_verified'])||(int)$u['email_verified']===1)){$pub=ua_public($u,false);$pub['stats']=ua_stats($u['id'],$dir);ua_out(array('found'=>true,'user'=>$pub));}ua_out(array('found'=>false,'error'=>'Пользователь не найден.'),404);}
 if(isset($_SESSION['teyrix_user'])&&is_array($_SESSION['teyrix_user'])){$uid=$_SESSION['teyrix_user']['id'];foreach($users as $u)if($u['id']===$uid){$_SESSION['teyrix_user']=ua_public($u,true);$pub=ua_public($u,true);$pub['stats']=ua_stats($uid,$dir);ua_out(array('authenticated'=>true,'user'=>$pub));}}
 ua_out(array('authenticated'=>false));
}
if($_SERVER['REQUEST_METHOD']!=='POST')ua_out(array('error'=>'Метод не поддерживается.'),405);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();$action=isset($in['action'])?$in['action']:'';

if($action==='resend_verification'){
 if(!teyrix_rate_allow('resend-verification-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),3,3600))ua_out(array('error'=>'Слишком много запросов. Попробуйте позже.'),429);
 $email=strtolower(trim(isset($in['email'])?$in['email']:''));if(!filter_var($email,FILTER_VALIDATE_EMAIL))ua_out(array('error'=>'Укажите корректную электронную почту.'),422);
 $target=null;foreach($users as $candidate)if(strtolower($candidate['email'])===$email){$target=$candidate;break;}
 if(!$target||!isset($target['email_verified'])||(int)$target['email_verified']!==0)ua_out(array('success'=>true,'message'=>'Если для этого адреса есть неподтверждённый аккаунт, письмо отправлено. Проверьте входящие и папку «Спам».'));
 $pdo=teyrix_db();if(!$pdo)ua_out(array('error'=>'Сервис временно недоступен. Попробуйте позже.'),503);
 $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$expires=date('Y-m-d H:i:s',time()+86400);
 try{$q=$pdo->prepare('UPDATE users SET email_verification_token=?,email_verification_expires=? WHERE id=? AND email_verified=0');$q->execute(array($hash,$expires,$target['id']));}catch(Exception $e){error_log('TEYRIX resend verification: '.$e->getMessage());ua_out(array('error'=>'Не удалось подготовить письмо. Проверьте миграцию базы данных.'),500);}
 $url='https://teyrix.ru/verify-email.php?token='.rawurlencode($token);$name=htmlspecialchars($target['username'],ENT_QUOTES,'UTF-8');$safe=htmlspecialchars($url,ENT_QUOTES,'UTF-8');
 $html='<div style="background:#090a0d;color:#f4f4f4;padding:32px;font-family:Arial,sans-serif"><div style="max-width:560px;margin:auto;border:1px solid #ed252d;padding:28px"><h1 style="color:#ed252d">TEYRIX.RU</h1><h2>Подтверждение электронной почты</h2><p>Здравствуйте, '.$name.'!</p><p>Запрошена повторная отправка ссылки подтверждения.</p><p><a href="'.$safe.'" style="display:inline-block;background:#ed252d;color:#fff;padding:14px 22px;text-decoration:none">ПОДТВЕРДИТЬ ПОЧТУ</a></p><p>Ссылка действует 24 часа.</p></div></div>';
 $plain="Здравствуйте, ".$target['username']."!\n\nПодтвердите адрес электронной почты: ".$url."\n\nСсылка действует 24 часа.";
 if(!teyrix_send_mail($email,'Повторное подтверждение TEYRIX',$html,$plain))ua_out(array('error'=>'Не удалось отправить письмо. Проверьте SMTP-настройки TEYRIX.'),503);
 ua_out(array('success'=>true,'message'=>'Письмо отправлено. Проверьте входящие и папку «Спам».'));
}
if($action==='forgot_password'){
 if(!teyrix_rate_allow('forgot-password-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),3,3600))ua_out(array('error'=>'Слишком много запросов. Попробуйте позже.'),429);
 $email=strtolower(trim(isset($in['email'])?$in['email']:''));if(!filter_var($email,FILTER_VALIDATE_EMAIL))ua_out(array('error'=>'Укажите корректную электронную почту.'),422);
 $target=null;foreach($users as $candidate)if(strtolower($candidate['email'])===$email&&(!isset($candidate['email_verified'])||(int)$candidate['email_verified']===1)){$target=$candidate;break;}
 if($target){
  $pdo=teyrix_db();
  if($pdo){try{
   $q=$pdo->prepare('SELECT id FROM users WHERE id=? AND email_verified=1 LIMIT 1');$q->execute(array($target['id']));
   if($q->fetch()){
    $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);$url='https://teyrix.ru/reset-password.php?token='.rawurlencode($token);
    $pdo->beginTransaction();$q=$pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL');$q->execute(array($target['id']));
    $q=$pdo->prepare('INSERT INTO password_resets(user_id,token_hash,expires_at,created_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR),NOW())');$q->execute(array($target['id'],$hash));$pdo->commit();
    $safeName=htmlspecialchars($target['username'],ENT_QUOTES,'UTF-8');$safeUrl=htmlspecialchars($url,ENT_QUOTES,'UTF-8');
    $html='<div style="background:#090a0d;color:#f4f4f4;padding:32px;font-family:Arial,sans-serif"><div style="max-width:560px;margin:auto;border:1px solid #ed252d;padding:28px"><h1 style="color:#ed252d">TEYRIX.RU</h1><h2>Восстановление пароля</h2><p>Здравствуйте, '.$safeName.'!</p><p>Для смены пароля откройте ссылку ниже. Она действует один час.</p><p><a href="'.$safeUrl.'" style="display:inline-block;background:#ed252d;color:#fff;padding:14px 22px;text-decoration:none">СБРОСИТЬ ПАРОЛЬ</a></p><p>Если вы не запрашивали восстановление, просто проигнорируйте письмо.</p></div></div>';
    $plain="Здравствуйте, ".$target['username']."!\n\nДля сброса пароля откройте ссылку (действует один час): ".$url."\n\nЕсли вы не запрашивали восстановление, проигнорируйте письмо.";
    if(!teyrix_send_mail($email,'Восстановление пароля TEYRIX',$html,$plain)){$q=$pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE token_hash=?');$q->execute(array($hash));error_log('TEYRIX password reset mail failed');}
   }
  }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();error_log('TEYRIX forgot password: '.$e->getMessage());}
  }
 }
 ua_out(array('success'=>true,'message'=>'Если подтверждённый аккаунт с таким адресом существует, мы отправили письмо со ссылкой для восстановления. Проверьте входящие и папку «Спам».'));
}
if($action==='reset_password'){
 $token=isset($in['token'])?strtolower(trim($in['token'])):'';$password=isset($in['password'])?(string)$in['password']:'';
 if(!preg_match('/^[a-f0-9]{64}$/',$token))ua_out(array('error'=>'Ссылка восстановления недействительна.'),422);
 if(strlen($password)<8)ua_out(array('error'=>'Новый пароль должен содержать минимум 8 символов.'),422);
 $pdo=teyrix_db();if(!$pdo)ua_out(array('error'=>'Сервис временно недоступен.'),503);
 try{
  $pdo->beginTransaction();$q=$pdo->prepare('SELECT user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>=NOW() LIMIT 1 FOR UPDATE');$q->execute(array(hash('sha256',$token)));$reset=$q->fetch();
  if(!$reset){$pdo->rollBack();ua_out(array('error'=>'Ссылка восстановления истекла или уже использована. Запросите новую.'),410);}
  $uid=$reset['user_id'];$newHash=password_hash($password,PASSWORD_DEFAULT);$found=false;
  foreach($users as &$candidate)if($candidate['id']===$uid){$candidate['password_hash']=$newHash;$found=true;break;}unset($candidate);
  if(!$found){$pdo->rollBack();ua_out(array('error'=>'Аккаунт не найден. Обратитесь в поддержку TEYRIX.'),404);}
  $q=$pdo->prepare('UPDATE users SET password_hash=?,updated_at=NOW() WHERE id=?');$q->execute(array($newHash,$uid));
  if(!ua_save($file,$users)){$pdo->rollBack();ua_out(array('error'=>'Не удалось сохранить новый пароль. Попробуйте позже.'),500);}
  $q=$pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL');$q->execute(array($uid));$pdo->commit();
  ua_out(array('success'=>true,'message'=>'Пароль изменён. Теперь войдите в аккаунт с новым паролем.'));
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();error_log('TEYRIX reset password: '.$e->getMessage());ua_out(array('error'=>'Не удалось изменить пароль. Запросите новую ссылку.'),500);}
}
if($action==='register'){if(!teyrix_rate_allow('register-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),5,3600))ua_out(array('error'=>'Слишком много регистраций. Попробуйте позже.'),429);
 $username=trim(strip_tags(isset($in['username'])?$in['username']:''));$email=strtolower(trim(isset($in['email'])?$in['email']:''));$password=isset($in['password'])?(string)$in['password']:'';
 if(strlen($username)<3||strlen($username)>32||!preg_match('/^[a-zA-Zа-яА-ЯёЁ0-9_.-]+$/u',$username))ua_out(array('error'=>'Логин: от 3 до 32 символов, буквы, цифры, точка, дефис или подчёркивание.'),422);
 if(!filter_var($email,FILTER_VALIDATE_EMAIL))ua_out(array('error'=>'Укажите корректную электронную почту.'),422);
 if(strlen($password)<8)ua_out(array('error'=>'Пароль должен содержать минимум 8 символов.'),422);
 foreach($users as $u)if(strtolower($u['username'])===strtolower($username)||strtolower($u['email'])===$email)ua_out(array('error'=>'Такой логин или почта уже зарегистрированы.'),409);
 $token=bin2hex(random_bytes(32));$tokenHash=hash('sha256',$token);$expires=date('Y-m-d H:i:s',time()+86400);
 $u=array('id'=>bin2hex(random_bytes(12)),'username'=>$username,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'email_verified'=>0,'role'=>'user','display_name'=>$username,'bio'=>'','website'=>'','avatar'=>'','created_at'=>date('c'));
 $pdo=teyrix_db();if(!$pdo)ua_out(array('error'=>'База данных временно недоступна. Попробуйте позже.'),503);
 try{$pdo->beginTransaction();$q=$pdo->prepare('SELECT id FROM users WHERE username=? OR email=? LIMIT 1');$q->execute(array($username,$email));if($q->fetch()){$pdo->rollBack();ua_out(array('error'=>'Такой логин или почта уже зарегистрированы.'),409);}
 $q=$pdo->prepare('INSERT INTO users(id,username,email,password_hash,email_verified,email_verification_token,email_verification_expires,role,display_name,bio,website,avatar,created_at) VALUES(?,?,?,?,0,?,?,?,?,?,?,?,?)');$q->execute(array($u['id'],$username,$email,$u['password_hash'],$tokenHash,$expires,'user',$username,'','','',date('Y-m-d H:i:s')));
 $q=$pdo->prepare('INSERT INTO user_stats(user_id,xp,level,updated_at) VALUES(?,0,1,NOW())');$q->execute(array($u['id']));$pdo->commit();
 }catch(Exception $e){if($pdo->inTransaction())$pdo->rollBack();error_log('TEYRIX registration MySQL: '.$e->getMessage());ua_out(array('error'=>'Не удалось создать профиль. Проверьте миграцию email-подтверждения.'),500);}
 $users[]=$u;if(!ua_save($file,$users)){$q=$pdo->prepare('DELETE FROM users WHERE id=?');$q->execute(array($u['id']));ua_out(array('error'=>'Не удалось сохранить аккаунт. Проверьте права на папку data.'),500);}
 $verifyUrl='https://teyrix.ru/verify-email.php?token='.rawurlencode($token);$safeName=htmlspecialchars($username,ENT_QUOTES,'UTF-8');$safeUrl=htmlspecialchars($verifyUrl,ENT_QUOTES,'UTF-8');
 $html='<div style="background:#090a0d;color:#f4f4f4;padding:32px;font-family:Arial,sans-serif"><div style="max-width:560px;margin:auto;border:1px solid #ed252d;padding:28px"><h1 style="color:#ed252d">TEYRIX.RU</h1><h2>Подтверждение регистрации</h2><p>Здравствуйте, '.$safeName.'!</p><p>Для завершения регистрации подтвердите адрес электронной почты.</p><p><a href="'.$safeUrl.'" style="display:inline-block;background:#ed252d;color:#fff;padding:14px 22px;text-decoration:none">ПОДТВЕРДИТЬ ПОЧТУ</a></p><p>Ссылка действует 24 часа. Если вы не регистрировались на TEYRIX, просто проигнорируйте письмо.</p></div></div>';
 $plain="Здравствуйте, ".$username."!\n\nПодтвердите адрес электронной почты для завершения регистрации TEYRIX: ".$verifyUrl."\n\nСсылка действует 24 часа.";
 if(!teyrix_send_mail($email,'Подтверждение регистрации TEYRIX',$html,$plain)){$users=array_values(array_filter($users,function($x)use($u){return $x['id']!==$u['id'];}));ua_save($file,$users);$q=$pdo->prepare('DELETE FROM users WHERE id=?');$q->execute(array($u['id']));ua_out(array('error'=>'Не удалось отправить письмо. Регистрация не завершена. Проверьте SMTP-настройки почты TEYRIX.'),503);}
 ua_out(array('success'=>true,'pending_verification'=>true,'message'=>'Письмо с подтверждением отправлено на '.$email.'. Перейдите по ссылке в письме, чтобы активировать аккаунт.'));
}
if($action==='login'){if(!teyrix_rate_allow('user-login-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),8,900))ua_out(array('error'=>'Слишком много попыток входа. Попробуйте через 15 минут.'),429);
 $login=strtolower(trim(isset($in['login'])?$in['login']:''));$password=isset($in['password'])?(string)$in['password']:'';
 foreach($users as $u)if(strtolower($u['username'])===$login||strtolower($u['email'])===$login){if(password_verify($password,$u['password_hash'])){if(isset($u['email_verified'])&&!(int)$u['email_verified'])ua_out(array('error'=>'Сначала подтвердите электронную почту. Проверьте письмо от TEYRIX.'),403);session_regenerate_id(true);$_SESSION['teyrix_user']=ua_public($u);ua_out(array('success'=>true,'user'=>$_SESSION['teyrix_user']));}break;}
 ua_out(array('error'=>'Неверный логин, почта или пароль.'),403);
}
if($action==='update_profile'){
 if(empty($_SESSION['teyrix_user']['id']))ua_out(array('error'=>'Войдите в аккаунт.'),401);
 $uid=$_SESSION['teyrix_user']['id'];$display=trim(strip_tags(isset($in['display_name'])?$in['display_name']:''));$bio=trim(strip_tags(isset($in['bio'])?$in['bio']:''));$website=trim(isset($in['website'])?$in['website']:'');$avatar=trim(isset($in['avatar'])?$in['avatar']:'');
 if($display==='')$display=$_SESSION['teyrix_user']['username'];if(function_exists('mb_substr')){$display=mb_substr($display,0,60,'UTF-8');$bio=mb_substr($bio,0,600,'UTF-8');}else{$display=substr($display,0,60);$bio=substr($bio,0,600);}
 if($website!==''&&!preg_match('~^https://~i',$website))ua_out(array('error'=>'Ссылка на сайт должна начинаться с https://.'),422);
 if($avatar!==''&&!preg_match('~^/uploads/[a-zA-Z0-9._-]+$~',$avatar))ua_out(array('error'=>'Недопустимый путь к аватару.'),422);
 $found=false;foreach($users as &$u)if($u['id']===$uid){$u['display_name']=$display;$u['bio']=$bio;$u['website']=$website;$u['avatar']=$avatar;$u['updated_at']=date('c');$found=true;$_SESSION['teyrix_user']=ua_public($u,true);break;}unset($u);
 if(!$found)ua_out(array('error'=>'Аккаунт не найден.'),404);if(!ua_save($file,$users))ua_out(array('error'=>'Не удалось сохранить профиль.'),500);$pdo=teyrix_db();if($pdo){$q=$pdo->prepare('UPDATE users SET display_name=?,bio=?,website=?,avatar=?,updated_at=NOW() WHERE id=?');$q->execute(array($display,$bio,$website,$avatar,$uid));}ua_out(array('success'=>true,'user'=>$_SESSION['teyrix_user']));
}
if($action==='logout'){unset($_SESSION['teyrix_user']);session_regenerate_id(true);ua_out(array('success'=>true));}
ua_out(array('error'=>'Неизвестное действие.'),400);
