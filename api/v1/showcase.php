<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir=dirname(__DIR__,2).'/data';
if(!is_dir($dir)){@mkdir($dir,0750,true);}
$file=$dir.'/showcase.json';
function sc_read($f){if(!is_file($f))return array('works'=>array(),'weekly'=>array(),'frozen'=>array());$d=json_decode(file_get_contents($f),true);return is_array($d)?array_merge(array('works'=>array(),'weekly'=>array(),'frozen'=>array()),$d):array('works'=>array(),'weekly'=>array(),'frozen'=>array());}
function sc_save($f,$d){return file_put_contents($f,json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false;}
function sc_out($d,$c=200){http_response_code($c);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function sc_clean_url($u){$u=trim((string)$u);return preg_match('~^(https?://|/uploads/)[^\s<>]{1,1000}$~i',$u)?$u:'';}
function sc_images($values){$out=array();if(is_array($values))foreach(array_slice($values,0,3) as $v){$u=sc_clean_url($v);if($u)$out[]=$u;}return $out;}
function sc_add_months_clamped($date,$months){$year=(int)$date->format('Y');$month=(int)$date->format('n')+(int)$months;$year+=(int)floor(($month-1)/12);$month=(($month-1)%12)+1;$day=(int)$date->format('j');$last=(int)date('t',strtotime(sprintf('%04d-%02d-01',$year,$month)));$day=min($day,$last);return new DateTime(sprintf('%04d-%02d-%02d %s',$year,$month,$day,$date->format('H:i:s')),$date->getTimezone());}
$data=sc_read($file);
if(empty($data['demo_seeded'])){
 $demoWorks=array(
  array('id'=>'demo-work-01','lesson_id'=>'demo-lesson-01','author'=>'Команда TEYRIX','title'=>'Первая афиша на слоях','body'=>'Демонстрационная работа: фон, заголовок и изображение размещены на отдельных слоях. В дальнейшем здесь появятся реальные проекты участников.','images'=>array(),'created_at'=>date('c',time()-3600*24*4),'likes'=>array(),'comments'=>array()),
  array('id'=>'demo-work-02','lesson_id'=>'demo-lesson-02','author'=>'Команда TEYRIX','title'=>'Модель настольной лампы','body'=>'Учебный пример сборки простого объекта из примитивов с аккуратными пропорциями и понятными именами объектов.','images'=>array(),'created_at'=>date('c',time()-3600*24*3),'likes'=>array(),'comments'=>array()),
  array('id'=>'demo-work-03','lesson_id'=>'demo-lesson-03','author'=>'Команда TEYRIX','title'=>'Анимированный заголовок','body'=>'Пример короткой текстовой анимации с плавным появлением и перемещением по композиции.','images'=>array(),'created_at'=>date('c',time()-3600*24*2),'likes'=>array(),'comments'=>array()),
  array('id'=>'demo-work-04','lesson_id'=>'demo-lesson-04','author'=>'Команда TEYRIX','title'=>'Небольшой монтаж','body'=>'Демонстрация последовательности из нескольких кадров, музыкальной дорожки и титра.','images'=>array(),'created_at'=>date('c',time()-3600*24),'likes'=>array(),'comments'=>array()),
  array('id'=>'demo-work-05','lesson_id'=>'demo-lesson-05','author'=>'Команда TEYRIX','title'=>'Предметный 3D-рендер','body'=>'Пример сцены с материалом, плоскостью, мягким источником света и камерой.','images'=>array(),'created_at'=>date('c'),'likes'=>array(),'comments'=>array())
 );
 $existingIds=array();foreach($data['works'] as $existingWork)if(isset($existingWork['id']))$existingIds[]=(string)$existingWork['id'];
 foreach($demoWorks as $demoWork)if(!in_array((string)$demoWork['id'],$existingIds,true))$data['works'][]=$demoWork;
 $data['demo_seeded']=true;
 sc_save($file,$data);
}
require_once __DIR__.'/db.php';$platformDb=teyrix_db();$visitor=empty($_SESSION['teyrix_user']['id'])?'guest:'.session_id():'user:'.$_SESSION['teyrix_user']['id'];
if($_SERVER['REQUEST_METHOD']==='GET'){
 if(isset($_GET['feed'])&&$_GET['feed']==='1'){$feed=$data['works'];usort($feed,function($a,$b){return strcmp(isset($b['created_at'])?$b['created_at']:'',isset($a['created_at'])?$a['created_at']:'');});$feed=array_slice($feed,0,40);foreach($feed as &$w){$w['likes_count']=isset($w['likes'])?count($w['likes']):0;$w['own']=!empty($_SESSION['teyrix_user']['id'])&&isset($w['owner_user'])&&$w['owner_user']===$_SESSION['teyrix_user']['id'];}unset($w);sc_out(array('works'=>$feed));}
 $lesson=isset($_GET['lesson'])?preg_replace('/[^a-zA-Z0-9_-]/','',$_GET['lesson']):'';
 if($lesson==='')sc_out(array('error'=>'Не указан урок.'),422);
 $works=array_values(array_filter($data['works'],function($w)use($lesson){return isset($w['lesson_id'])&&$w['lesson_id']===$lesson;}));usort($works,function($a,$b){return strcmp(isset($b['created_at'])?$b['created_at']:'',isset($a['created_at'])?$a['created_at']:'');});
 foreach($works as &$w){$w['likes']=isset($w['likes'])?$w['likes']:array();$w['comments']=isset($w['comments'])?$w['comments']:array();$w['liked']=in_array($visitor,$w['likes'],true);$w['own']=!empty($_SESSION['teyrix_user']['id'])&&isset($w['owner_user'])&&$w['owner_user']===$_SESSION['teyrix_user']['id'];$w['likes_count']=count($w['likes']);}unset($w);
 $now=new DateTime('now');$lessonDate=null;$lessonPath=dirname(__DIR__,2).'/data/lessons.json';
 if(is_file($lessonPath)){$ls=json_decode(file_get_contents($lessonPath),true);if(is_array($ls))foreach($ls as $l)if(isset($l['id'])&&$l['id']===$lesson){$lessonDate=new DateTime(isset($l['created_at'])?$l['created_at']:'now');break;}}
 $weekKey=date('o-\\WW');$weekly=isset($data['weekly'][$lesson])?$data['weekly'][$lesson]:array('week'=>$weekKey,'likes'=>array(),'comments'=>array(),'leaders'=>null);
 $frozen=isset($data['frozen'][$lesson])?$data['frozen'][$lesson]:null;
 if($lessonDate){$freezeDate=sc_add_months_clamped($lessonDate,3);if($now>=$freezeDate&&!$frozen){
  $lastLikes=sc_week_leader($works,isset($weekly['likes'])?$weekly['likes']:array(),'likes');
  $lastComments=sc_week_leader($works,isset($weekly['comments'])?$weekly['comments']:array(),'comments');
  if(!$lastLikes&&isset($weekly['leaders']['likes']))$lastLikes=$weekly['leaders']['likes'];
  if(!$lastComments&&isset($weekly['leaders']['comments']))$lastComments=$weekly['leaders']['comments'];
  $frozen=array('likes'=>$lastLikes,'comments'=>$lastComments,'frozen_at'=>$now->format(DateTime::ATOM),'final_week'=>isset($weekly['week'])?$weekly['week']:$weekKey);
  $data['frozen'][$lesson]=$frozen;$weekly['leaders']=array('likes'=>$lastLikes,'comments'=>$lastComments,'week'=>isset($weekly['week'])?$weekly['week']:$weekKey);$data['weekly'][$lesson]=$weekly;sc_save($file,$data);
 }}
 if(!$frozen&&$weekly['week']!==$weekKey){$weekly['leaders']=array('likes'=>sc_week_leader($works,$weekly['likes'],'likes'),'comments'=>sc_week_leader($works,$weekly['comments'],'comments'),'week'=>$weekly['week']);$weekly=array('week'=>$weekKey,'likes'=>array(),'comments'=>array(),'leaders'=>$weekly['leaders']);$data['weekly'][$lesson]=$weekly;sc_save($file,$data);}
 sc_out(array('works'=>$works,'frozen'=>$frozen,'weekly_leaders'=>isset($weekly['leaders'])?$weekly['leaders']:null,'closed'=>!!$frozen));
}
if($_SERVER['REQUEST_METHOD']!=='POST')sc_out(array('error'=>'Метод не поддерживается.'),405);
if(empty($_SESSION['teyrix_user']['id']))sc_out(array('error'=>'Для участия в TEYRIX SHOWCASE войдите или зарегистрируйтесь.','login_url'=>'/profile.php'),401);
$in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=array();$action=isset($in['action'])?$in['action']:'';
if($action==='create'){
 if(!teyrix_rate_allow('showcase-create:'.$_SESSION['teyrix_user']['id'],8,3600))sc_out(array('error'=>'Слишком много публикаций. Попробуйте позже.'),429);
 $lesson=isset($in['lesson_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['lesson_id']):'';
 $author=trim(strip_tags(isset($in['author'])?$in['author']:''));$title=trim(strip_tags(isset($in['title'])?$in['title']:''));$body=trim(strip_tags(isset($in['body'])?$in['body']:''));
 if(!$lesson||!$author||!$title||!$body)sc_out(array('error'=>'Заполните имя, название и описание работы.'),422);
 $lessonPath=dirname(__DIR__,2).'/data/lessons.json';$valid=false;if(is_file($lessonPath)){$ls=json_decode(file_get_contents($lessonPath),true);if(is_array($ls))foreach($ls as $l)if(isset($l['id'])&&$l['id']===$lesson&&!empty($l['published'])){$valid=true;break;}}
 if(!$valid)sc_out(array('error'=>'Урок не найден или не опубликован.'),404);
 $id=bin2hex(random_bytes(6));$data['works'][]=array('id'=>$id,'lesson_id'=>$lesson,'owner_session'=>$visitor,'owner_user'=>$_SESSION['teyrix_user']['id'],'author'=>substr($author,0,60),'title'=>substr($title,0,120),'body'=>substr($body,0,5000),'images'=>sc_images(isset($in['images'])?$in['images']:array()),'created_at'=>date('c'),'likes'=>array(),'comments'=>array());
 if(!sc_save($file,$data))sc_out(array('error'=>'Не удалось сохранить работу.'),500);if($platformDb){try{teyrix_db_award($platformDb,$_SESSION['teyrix_user']['id'],'showcase_work',35,$id);teyrix_db_check_achievements($platformDb,$_SESSION['teyrix_user']['id']);}catch(Exception $e){error_log('TEYRIX Showcase XP: '.$e->getMessage());}}sc_out(array('success'=>true,'id'=>$id));
}
if($action==='update'){
 $id=isset($in['work_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['work_id']):'';
 $title=trim(strip_tags(isset($in['title'])?$in['title']:''));$body=trim(strip_tags(isset($in['body'])?$in['body']:''));
 if($title===''||$body==='')sc_out(array('error'=>'Заполните название и описание работы.'),422);
 if(strlen($title)>120||strlen($body)>5000)sc_out(array('error'=>'Превышена допустимая длина текста.'),422);
 foreach($data['works'] as &$w)if(isset($w['id'])&&$w['id']===$id){
  if(empty($w['owner_user'])||$w['owner_user']!==$_SESSION['teyrix_user']['id'])sc_out(array('error'=>'Редактировать можно только собственную работу.'),403);
  $w['title']=$title;$w['body']=$body;
  if(isset($in['images'])&&is_array($in['images']))$w['images']=sc_images($in['images']);
  $w['updated_at']=date('c');$ok=sc_save($file,$data);unset($w);if(!$ok)sc_out(array('error'=>'Не удалось сохранить изменения.'),500);sc_out(array('success'=>true));
 }unset($w);sc_out(array('error'=>'Работа не найдена.'),404);
}
if($action==='delete'){
 $id=isset($in['work_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['work_id']):'';$found=false;$lessonId='';
 foreach($data['works'] as $i=>$w)if(isset($w['id'])&&$w['id']===$id){
  if(empty($w['owner_user'])||$w['owner_user']!==$_SESSION['teyrix_user']['id'])sc_out(array('error'=>'Удалить можно только собственную работу.'),403);
  $lessonId=isset($w['lesson_id'])?$w['lesson_id']:'';array_splice($data['works'],$i,1);$found=true;break;
 }
 if(!$found)sc_out(array('error'=>'Работа не найдена.'),404);
 if($lessonId!==''&&isset($data['weekly'][$lessonId])){unset($data['weekly'][$lessonId]['likes'][$id],$data['weekly'][$lessonId]['comments'][$id]);}
 if(!sc_save($file,$data))sc_out(array('error'=>'Не удалось удалить работу.'),500);
 sc_out(array('success'=>true));
}
if($action==='like'){
 $id=isset($in['work_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['work_id']):'';
 foreach($data['works'] as &$w)if($w['id']===$id){
  if((isset($w['owner_user'])&&$w['owner_user']===$_SESSION['teyrix_user']['id'])||(isset($w['owner_session'])&&$w['owner_session']===$visitor))sc_out(array('error'=>'Нельзя поставить лайк собственной работе.'),403);
  if(!isset($w['likes']))$w['likes']=array();
  if(!in_array($visitor,$w['likes'],true)){$w['likes'][]=$visitor;$lessonId=$w['lesson_id'];if(!isset($data['weekly'][$lessonId]))$data['weekly'][$lessonId]=array('week'=>date('o-\\WW'),'likes'=>array(),'comments'=>array(),'leaders'=>null);if(!isset($data['weekly'][$lessonId]['likes'][$id]))$data['weekly'][$lessonId]['likes'][$id]=0;$data['weekly'][$lessonId]['likes'][$id]++;}
  else{$w['likes']=array_values(array_diff($w['likes'],array($visitor)));$lessonId=$w['lesson_id'];if(isset($data['weekly'][$lessonId]['likes'][$id])){$data['weekly'][$lessonId]['likes'][$id]--;if($data['weekly'][$lessonId]['likes'][$id]<=0)unset($data['weekly'][$lessonId]['likes'][$id]);}}
  $ok=sc_save($file,$data);$result=array('liked'=>in_array($visitor,$w['likes'],true),'count'=>count($w['likes']));unset($w);if(!$ok)sc_out(array('error'=>'Не удалось сохранить лайк.'),500);sc_out($result);
 }unset($w);sc_out(array('error'=>'Работа не найдена.'),404);
}
if($action==='comment'){
 if(!teyrix_rate_allow('showcase-comment:'.$_SESSION['teyrix_user']['id'],30,3600))sc_out(array('error'=>'Слишком много комментариев. Попробуйте позже.'),429);
 $id=isset($in['work_id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$in['work_id']):'';$author=trim(strip_tags(isset($in['author'])?$in['author']:''));$body=trim(strip_tags(isset($in['body'])?$in['body']:''));
 if(!$author||!$body)sc_out(array('error'=>'Укажите имя и комментарий.'),422);
 foreach($data['works'] as &$w)if($w['id']===$id){if(!isset($w['comments']))$w['comments']=array();$w['comments'][]=array('author'=>substr($author,0,60),'body'=>substr($body,0,1500),'images'=>sc_images(isset($in['images'])?$in['images']:array()),'created_at'=>date('c'));$lessonId=$w['lesson_id'];if(!isset($data['weekly'][$lessonId]))$data['weekly'][$lessonId]=array('week'=>date('o-\\WW'),'likes'=>array(),'comments'=>array(),'leaders'=>null);if(!isset($data['weekly'][$lessonId]['comments'][$id]))$data['weekly'][$lessonId]['comments'][$id]=0;$data['weekly'][$lessonId]['comments'][$id]++;$ok=sc_save($file,$data);unset($w);if(!$ok)sc_out(array('error'=>'Не удалось сохранить комментарий.'),500);if($platformDb){try{teyrix_db_award($platformDb,$_SESSION['teyrix_user']['id'],'showcase_comment',5,$id.'_'.bin2hex(random_bytes(4)));teyrix_db_check_achievements($platformDb,$_SESSION['teyrix_user']['id']);}catch(Exception $e){error_log('TEYRIX comment XP: '.$e->getMessage());}}sc_out(array('success'=>true));}unset($w);sc_out(array('error'=>'Работа не найдена.'),404);
}
sc_out(array('error'=>'Неизвестное действие.'),400);
function sc_week_leader($works,$counts,$field){$best=null;$count=0;foreach($works as $w){$n=isset($counts[$w['id']])?(int)$counts[$w['id']]:0;if($n>$count){$count=$n;$best=array('id'=>$w['id'],'title'=>$w['title'],'author'=>$w['author'],'count'=>$n);}}return $best;}
