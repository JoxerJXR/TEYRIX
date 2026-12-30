<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function upload_out($data,$status=200){http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')upload_out(array('error'=>'Метод не поддерживается.'),405);
if(empty($_SESSION['teyrix_user']['id'])&&empty($_SESSION['teyrix_admin']))upload_out(array('error'=>'Войдите в аккаунт, чтобы загружать изображения.'),401);
if(empty($_FILES['image'])||!isset($_FILES['image']['tmp_name']))upload_out(array('error'=>'Выберите изображение.'),422);
$f=$_FILES['image'];
if($f['error']!==UPLOAD_ERR_OK)upload_out(array('error'=>'Ошибка загрузки файла (код '.$f['error'].').'),422);
if($f['size']>8*1024*1024)upload_out(array('error'=>'Размер изображения не должен превышать 8 МБ.'),413);
$info=@getimagesize($f['tmp_name']);
if(!$info)upload_out(array('error'=>'Файл не является корректным изображением.'),415);
$mime=isset($info['mime'])?$info['mime']:'';
$extensions=array('image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif');
if(!isset($extensions[$mime]))upload_out(array('error'=>'Поддерживаются JPG, PNG, WebP и GIF.'),415);
$root=dirname(__DIR__,2);$dir=$root.'/uploads';
if(!is_dir($dir)&&!@mkdir($dir,0755,true))upload_out(array('error'=>'Не удалось создать папку uploads. Проверьте права на сервере.'),500);
$name=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))upload_out(array('error'=>'Не удалось сохранить изображение.'),500);
upload_out(array('success'=>true,'url'=>'/uploads/'.$name,'name'=>$name));
