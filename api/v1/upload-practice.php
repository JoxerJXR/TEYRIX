<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
function pu_out($d,$s=200){http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')pu_out(array('error'=>'Метод не поддерживается.'),405);
if(empty($_SESSION['teyrix_user']['id']))pu_out(array('error'=>'Войдите в аккаунт.'),401);if(!teyrix_rate_allow('practice-upload:'.$_SESSION['teyrix_user']['id'],20,3600))pu_out(array('error'=>'Лимит загрузок на сегодня исчерпан. Попробуйте позже.'),429);
if(empty($_FILES['file']))pu_out(array('error'=>'Выберите файл.'),422);
$f=$_FILES['file'];if($f['error']!==UPLOAD_ERR_OK)pu_out(array('error'=>'Ошибка загрузки файла.'),422);
if($f['size']>25*1024*1024)pu_out(array('error'=>'Максимальный размер одного файла — 25 МБ.'),413);
$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));$allowed=array('jpg','jpeg','png','webp','gif','pdf','zip','7z','rar','txt','doc','docx','xls','xlsx','ppt','pptx','mp4','webm');
if(!in_array($ext,$allowed,true))pu_out(array('error'=>'Этот формат файла не поддерживается.'),415);
if(in_array($ext,array('jpg','jpeg','png','webp','gif'),true)&&!@getimagesize($f['tmp_name']))pu_out(array('error'=>'Некорректное изображение.'),415);
$dir=dirname(__DIR__,2).'/uploads/practice';if(!is_dir($dir)&&!@mkdir($dir,0755,true))pu_out(array('error'=>'Не удалось создать каталог загрузок.'),500);
$name=bin2hex(random_bytes(16)).'.'.$ext;if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))pu_out(array('error'=>'Не удалось сохранить файл.'),500);
pu_out(array('success'=>true,'url'=>'/uploads/practice/'.$name,'name'=>basename($f['name'])));
