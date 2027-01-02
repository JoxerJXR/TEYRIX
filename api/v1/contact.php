<?php
require_once __DIR__.'/security.php';
teyrix_security_bootstrap();
require_once __DIR__.'/mailer.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function contact_out($data,$status=200){http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')contact_out(array('error'=>'Метод не поддерживается.'),405);
$ip=isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown';
if(!teyrix_rate_allow('contact-'.hash('sha256',$ip),3,3600))contact_out(array('error'=>'Слишком много сообщений. Попробуйте позже.'),429);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();
if(!empty($in['website']))contact_out(array('success'=>true,'message'=>'Спасибо! Сообщение принято.'));
$name=trim(preg_replace('/[\\x00-\\x1F\\x7F]+/u',' ',strip_tags(isset($in['name'])?$in['name']:'')));
$email=strtolower(trim(isset($in['email'])?$in['email']:''));
$subject=trim(preg_replace('/[\\x00-\\x1F\\x7F]+/u',' ',strip_tags(isset($in['subject'])?$in['subject']:'')));
$message=trim(strip_tags(isset($in['message'])?$in['message']:''));
if(strlen($name)<2||strlen($name)>80)contact_out(array('error'=>'Имя должно содержать от 2 до 80 символов.'),422);
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)contact_out(array('error'=>'Укажите корректный адрес электронной почты.'),422);
if(strlen($subject)<3||strlen($subject)>120)contact_out(array('error'=>'Тема должна содержать от 3 до 120 символов.'),422);
if(strlen($message)<10||strlen($message)>5000)contact_out(array('error'=>'Сообщение должно содержать от 10 до 5000 символов.'),422);
$safeName=htmlspecialchars($name,ENT_QUOTES,'UTF-8');
$safeEmail=htmlspecialchars($email,ENT_QUOTES,'UTF-8');
$safeSubject=htmlspecialchars($subject,ENT_QUOTES,'UTF-8');
$safeMessage=nl2br(htmlspecialchars($message,ENT_QUOTES,'UTF-8'));
$html='<div style="background:#090a0d;color:#f4f4f4;padding:28px;font-family:Arial,sans-serif"><div style="max-width:640px;margin:auto;border:1px solid #ed252d;padding:24px"><h1 style="color:#ed252d">TEYRIX.RU — сообщение с сайта</h1><p><b>Имя:</b> '.$safeName.'</p><p><b>Email:</b> '.$safeEmail.'</p><p><b>Тема:</b> '.$safeSubject.'</p><hr style="border-color:#444"><p>'.$safeMessage.'</p></div></div>';
$plain="Новое сообщение с сайта TEYRIX.RU\n\nИмя: ".$name."\nEmail: ".$email."\nТема: ".$subject."\n\n".$message;
if(!teyrix_send_mail('teyrix@teyrix.ru','TEYRIX: '.$subject,$html,$plain,$email))contact_out(array('error'=>'Не удалось отправить сообщение. Проверьте SMTP-настройки почты TEYRIX или попробуйте позже.'),503);
contact_out(array('success'=>true,'message'=>'Сообщение отправлено. Спасибо, мы получили его.'));
