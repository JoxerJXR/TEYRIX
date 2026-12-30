<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(empty($_SESSION['teyrix_admin'])){http_response_code(401);echo json_encode(array('error'=>'Загружать файлы для Downloads может только администратор.'));exit;}
function uf_out($d,$s=200){http_response_code($s);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')uf_out(array('error'=>'Метод не поддерживается.'),405);
if(empty($_FILES['file']))uf_out(array('error'=>'Выберите файл.'),422);
$f=$_FILES['file'];if($f['error']!==UPLOAD_ERR_OK)uf_out(array('error'=>'Ошибка загрузки файла (код '.$f['error'].').'),422);
if($f['size']>100*1024*1024)uf_out(array('error'=>'Размер файла не должен превышать 100 МБ.'),413);
$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));$allowed=array('zip','7z','rar','pdf','exe','msi','msix','apk','doc','docx','xls','xlsx','ppt','pptx','txt','mp4','webm','mp3','iso');
if(!in_array($ext,$allowed,true))uf_out(array('error'=>'Этот тип файла нельзя публиковать.'),415);
$dir=dirname(__DIR__,2).'/uploads/files';if(!is_dir($dir)&&!@mkdir($dir,0755,true))uf_out(array('error'=>'Не удалось создать папку для файлов.'),500);
$name=bin2hex(random_bytes(16)).'.'.$ext;if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))uf_out(array('error'=>'Не удалось сохранить файл.'),500);
uf_out(array('success'=>true,'url'=>'/uploads/files/'.$name,'name'=>basename($f['name'])));
