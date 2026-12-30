<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
function cp_out($v,$s=200){http_response_code($s);echo json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if($_SERVER['REQUEST_METHOD']!=='POST')cp_out(array('error'=>'Метод не поддерживается.'),405);
if(empty($_FILES['file'])||!isset($_FILES['file']['tmp_name']))cp_out(array('error'=>'Выбери файл.'),422);
$f=$_FILES['file'];if($f['error']!==UPLOAD_ERR_OK)cp_out(array('error'=>'Ошибка загрузки. Код: '.$f['error'].'. Проверь лимиты PHP на хостинге.'),413);
if($f['size']>512*1024*1024)cp_out(array('error'=>'Максимальный размер файла — 512 МБ.'),413);
$ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));if(!in_array($ext,array('pdf','zip','rar','7z','tar','gz','tgz'),true))cp_out(array('error'=>'Формат не поддерживается.'),415);if(!teyrix_rate_allow('compress-ip-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),5,3600))cp_out(array('error'=>'Лимит сжатия: 5 файлов в час с одного подключения.'),429);$quality=isset($_POST['quality'])?max(10,min(95,(int)$_POST['quality'])):75;
$level=max(1,min(9,(int)round((100-$quality)*9/90)));$tmp= tempnam(sys_get_temp_dir(),'teyrix-in-');$out=tempnam(sys_get_temp_dir(),'teyrix-out-');
if(!$tmp||!$out||!move_uploaded_file($f['tmp_name'],$tmp))cp_out(array('error'=>'Не удалось принять файл на сервере.'),500);
@unlink($out);$resultExt=$ext;$message='';
try{
 if($ext==='pdf'){
  $head=file_get_contents($tmp,false,null,0,5);if($head!=='%PDF-')throw new Exception('Файл не похож на PDF.');
  if(!function_exists('exec'))throw new Exception('На хостинге отключён запуск Ghostscript. Сжатие PDF здесь пока недоступно.');
  $profiles=$quality<=35?'/screen':($quality<=65?'/ebook':($quality<=85?'/printer':'/prepress'));
  $pdfOut=$out.'.pdf';$cmd='gs -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS='.$profiles.' -dNOPAUSE -dBATCH -dQUIET -sOutputFile='.escapeshellarg($pdfOut).' '.escapeshellarg($tmp).' 2>&1';$lines=array();$code=1;@exec($cmd,$lines,$code);
  if($code!==0||!is_file($pdfOut)||filesize($pdfOut)===0)throw new Exception('Ghostscript недоступен или не смог обработать PDF. '.substr(implode(' ',$lines),0,240));
  $out=$pdfOut;$resultExt='pdf';$message='PDF обработан профилем '.$profiles.'.';
 }elseif($ext==='zip'){
  if(!class_exists('ZipArchive'))throw new Exception('На хостинге не включено расширение PHP ZipArchive.');
  $src=new ZipArchive();if($src->open($tmp)!==true)throw new Exception('Не удалось открыть ZIP-архив.');if($src->numFiles>5000){$src->close();throw new Exception('В архиве слишком много элементов (максимум 5000).');}$expanded=0;for($z=0;$z<$src->numFiles;$z++){$st=$src->statIndex($z);if(!$st)continue;$nm=str_replace('\\\\','/',$st['name']);if(strpos($nm,'/')===0||preg_match('~(^|/)\\.\\.(/|$)~',$nm)){$src->close();throw new Exception('В архиве обнаружен недопустимый путь.');}$expanded+=(int)$st['size'];if($expanded>1073741824){$src->close();throw new Exception('Распакованный размер архива превышает 1 ГБ.');}if((int)$st['size']>0&&(int)$st['comp_size']===0){$src->close();throw new Exception('Обнаружен подозрительный элемент архива.');}if((int)$st['comp_size']>0&&(int)$st['size']/(int)$st['comp_size']>200){$src->close();throw new Exception('Коэффициент распаковки слишком велик.');}}
  $zipPath=$out.'.zip';$dst=new ZipArchive();if($dst->open($zipPath,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true){$src->close();throw new Exception('Не удалось создать ZIP-архив.');}
  $work=sys_get_temp_dir().'/teyrix-zip-'.bin2hex(random_bytes(6));@mkdir($work,0700,true);
  for($i=0;$i<$src->numFiles;$i++){
   $name=$src->getNameIndex($i);if($name===false)continue;$name=str_replace('\\','/',$name);
   if(strpos($name,'/')===0||preg_match('~(^|/)\.\.(/|$)~',$name))continue;
   if(substr($name,-1)==='/'){$dst->addEmptyDir($name);continue;}
   $stream=$src->getStream($src->getNameIndex($i));if(!$stream)continue;$local=$work.'/'.sprintf('%06d',$i);$target=fopen($local,'wb');if(!$target){fclose($stream);continue;}stream_copy_to_stream($stream,$target);fclose($stream);fclose($target);
   if($dst->addFile($local,$name))$dst->setCompressionName($name,ZipArchive::CM_DEFLATE,$level);
  }
  $src->close();$dst->close();foreach(glob($work.'/*') as $p)@unlink($p);@rmdir($work);
  if(!is_file($zipPath)||filesize($zipPath)===0)throw new Exception('Не удалось пересобрать ZIP-архив.');
  $out=$zipPath;$resultExt='zip';$message='ZIP-архив пересобран, уровень сжатия '.$level.'/9.';
 }elseif($ext==='rar'||$ext==='7z'){
  if(!function_exists('exec'))throw new Exception('На хостинге отключён 7-Zip. Поддержка RAR/7Z недоступна.');
  $probe=array();$probeCode=1;@exec('command -v 7z 2>/dev/null || command -v 7zz 2>/dev/null',$probe,$probeCode);$bin=isset($probe[0])?trim($probe[0]):'';
  if(!$bin||!preg_match('~^[A-Za-z0-9_./-]+$~',$bin))throw new Exception('На сервере не установлен 7-Zip. RAR/7Z пока не поддерживаются этим хостингом.');
  $work=sys_get_temp_dir().'/teyrix-7z-'.bin2hex(random_bytes(6));@mkdir($work,0700,true);$lines=array();$code=1;
  @exec(escapeshellarg($bin).' x -y -o'.escapeshellarg($work).' '.escapeshellarg($tmp).' 2>&1',$lines,$code);
  if($code!==0)throw new Exception('Не удалось распаковать архив: '.substr(implode(' ',$lines),0,220));
  $zipPath=$out.'.zip';$lines=array();$code=1;$cmd='cd '.escapeshellarg($work).' && '.escapeshellarg($bin).' a -tzip -mx='.$level.' '.escapeshellarg($zipPath).' . 2>&1';@exec($cmd,$lines,$code);
  if($code!==0||!is_file($zipPath)||filesize($zipPath)===0)throw new Exception('Не удалось пересобрать архив: '.substr(implode(' ',$lines),0,220));
  $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($work,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);foreach($it as $item){if($item->isDir())@rmdir($item->getPathname());else @unlink($item->getPathname());}@rmdir($work);
  $out=$zipPath;$resultExt='zip';$message='Архив пересобран в ZIP, уровень сжатия '.$level.'/9.';
 }elseif($ext==='tar'||$ext==='gz'||$ext==='tgz'){
  $source=$tmp;
  if($ext==='gz'||$ext==='tgz'){
   $gz=@gzopen($tmp,'rb');if(!$gz)throw new Exception('Не удалось прочитать GZ/TGZ архив.');$source=$out.'.tar';$target=fopen($source,'wb');while(!gzeof($gz)){ $chunk=gzread($gz,1048576);if($chunk===false)break;fwrite($target,$chunk);}gzclose($gz);fclose($target);
  }
  $gzOut=$out.'.tar.gz';$input=fopen($source,'rb');$gz=gzopen($gzOut,'wb'.$level);if(!$input||!$gz)throw new Exception('Не удалось создать сжатый TAR.GZ файл.');while(!feof($input)){$chunk=fread($input,1048576);if($chunk===false||$chunk==='')break;gzwrite($gz,$chunk);}fclose($input);gzclose($gz);if(!is_file($gzOut)||filesize($gzOut)===0)throw new Exception('Не удалось сжать архив.');$out=$gzOut;$resultExt=($ext==='gz'?'gz':'tar.gz');$message='Архив сжат, уровень '.$level.'/9.';
 }else{throw new Exception('Формат не поддерживается. Доступны PDF, ZIP, RAR, 7Z, TAR, GZ и TGZ.');}
}catch(Exception $e){@unlink($tmp);@unlink($out);cp_out(array('error'=>$e->getMessage()),422);}
$dir=dirname(__DIR__,2).'/uploads/compressed';if(!is_dir($dir)&&!@mkdir($dir,0755,true)){@unlink($tmp);@unlink($out);cp_out(array('error'=>'Не удалось создать папку uploads/compressed. Проверь права записи.'),500);}
$name=bin2hex(random_bytes(16)).'.'.$resultExt;$dest=$dir.'/'.$name;if(!@rename($out,$dest)){if(!@copy($out,$dest)){@unlink($tmp);@unlink($out);cp_out(array('error'=>'Не удалось сохранить результат сжатия.'),500);}@unlink($out);}
@unlink($tmp);cp_out(array('success'=>true,'url'=>'/uploads/compressed/'.$name,'name'=>pathinfo($f['name'],PATHINFO_FILENAME).'-teyrix.'.$resultExt,'message'=>$message,'size'=>filesize($dest)));
