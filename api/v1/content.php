<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$dir=dirname(__DIR__,2).'/data';
if(!is_dir($dir))@mkdir($dir,0750,true);
function read_json_file($path,$fallback){if(!is_file($path))return $fallback;$value=json_decode(file_get_contents($path),true);return is_array($value)?$value:$fallback;}
function save_json_file($path,$value){return file_put_contents($path,json_encode($value,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)!==false;}
function api_out($value,$status=200){http_response_code($status);echo json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function content_clean_html($html){$html=strip_tags((string)$html,'<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><blockquote><img><a><div><span>');$html=preg_replace('/\\s+on[a-z0-9_-]+\\s*=\\s*(?:"[^"]*"|\\x27[^\\x27]*\\x27|[^\\s>]+)/i','',$html);$html=preg_replace('/\\s+style\\s*=\\s*(?:"[^"]*"|\\x27[^\\x27]*\\x27|[^\\s>]+)/i','',$html);$html=preg_replace_callback('/\\s+(src|href)\\s*=\\s*(["\\x27])(.*?)\\2/i',function($m){$attr=strtolower($m[1]);$url=trim($m[3]);$ok=$attr==='src'?preg_match('~^(https?://|/uploads/)~i',$url):preg_match('~^(https?://|mailto:|/)~i',$url);return $ok?' '.$attr.'="'.$url.'"':'';},$html);$html=preg_replace('/<img(?![^>]*\\bsrc\\s*=)[^>]*>/i','',$html);return trim($html);}
function content_log($dir,$action,$kind,$id){$path=$dir.'/admin-log.json';$logs=is_file($path)?json_decode(file_get_contents($path),true):array();if(!is_array($logs))$logs=array();$logs[]=array('action'=>$action,'kind'=>$kind,'target'=>$id,'created_at'=>date('c'));file_put_contents($path,json_encode($logs,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX);}
$types=array('program'=>'programs','lesson'=>'lessons','news'=>'news','course'=>'courses','download'=>'downloads','game'=>'games','article'=>'articles','page'=>'pages');
$files=array();$items=array();
foreach($types as $kind=>$plural){$files[$kind]=$dir.'/'.$plural.'.json';$items[$kind]=read_json_file($files[$kind],array());}
if(!is_file($files['program'])){$items['program']=array(
 array('id'=>'base-photoshop','slug'=>'photoshop','title'=>'Adobe Photoshop','description'=>'Редактирование изображений, фотомонтаж, графический дизайн и цифровая живопись.','body'=>'Adobe Photoshop — профессиональный редактор растровой графики.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
 array('id'=>'base-cinema4d','slug'=>'cinema4d','title'=>'Cinema 4D','description'=>'3D-моделирование, материалы, освещение, анимация и визуализация.','body'=>'Cinema 4D — программа для трёхмерной графики и motion design.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
 array('id'=>'base-aftereffects','slug'=>'aftereffects','title'=>'Adobe After Effects','description'=>'Создание визуальных эффектов, анимации и motion graphics.','body'=>'Adobe After Effects — программа для композитинга и анимационной графики.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
 array('id'=>'base-premiere','slug'=>'premiere','title'=>'Adobe Premiere Pro','description'=>'Монтаж видео, работа со звуком, цветокоррекция и экспорт.','body'=>'Adobe Premiere Pro — профессиональная программа для видеомонтажа.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true),
 array('id'=>'base-blender','slug'=>'blender','title'=>'Blender','description'=>'Бесплатный пакет для 3D-моделирования, анимации и рендеринга.','body'=>'Blender — универсальный пакет для создания трёхмерной графики.','screenshots'=>'','file_url'=>'','external_url'=>'','image'=>'','published'=>true)
 );save_json_file($files['program'],$items['program']);}
$admin=read_json_file($dir.'/admin.json',array());
$type=isset($_GET['type'])?$_GET['type']:'';
if($_SERVER['REQUEST_METHOD']==='GET'){
 if($type==='auth')api_out(array('authenticated'=>!empty($_SESSION['teyrix_admin']),'configured'=>!empty($admin['password_hash'])));
 if($type==='manage'){if(empty($_SESSION['teyrix_admin']))api_out(array('error'=>'Требуется вход администратора.'),401);$result=array();foreach($types as $kind=>$plural)$result[$plural]=$items[$kind];$result['navigation']=read_json_file($dir.'/navigation.json',array());api_out($result);}
 if($type==='navigation'){ $nav=read_json_file($dir.'/navigation.json',array());$programs=array();foreach($items['program'] as $p)if(!empty($p['published']))$programs[]=array('slug'=>isset($p['slug'])?$p['slug']:'','title'=>isset($p['title'])?$p['title']:'');api_out(array('items'=>$nav,'programs'=>$programs));}
 if($type==='page'){ $slug=isset($_GET['slug'])?preg_replace('/[^a-z0-9-]/','',strtolower($_GET['slug'])):'';$found=null;foreach($items['page'] as $p)if(!empty($p['published'])&&isset($p['slug'])&&$p['slug']===$slug){$found=$p;break;}if(!$found)api_out(array('error'=>'Страница не найдена.'),404);api_out(array('item'=>$found));}
 if($type==='summary'){$published=array_values(array_filter($items['news'],function($n){return !empty($n['published']);}));usort($published,function($a,$b){return strcmp(isset($b['created_at'])?$b['created_at']:'',isset($a['created_at'])?$a['created_at']:'');});$lessonCount=count(array_filter($items['lesson'],function($l){return !empty($l['published']);}));api_out(array('lesson_count'=>$lessonCount,'latest_news'=>count($published)?$published[0]:null));}
 $map=array('lessons'=>'lesson','news'=>'news','programs'=>'program','courses'=>'course','downloads'=>'download','games'=>'game','articles'=>'article','pages'=>'page');
 if(isset($map[$type])){$kind=$map[$type];$slug=isset($_GET['slug'])?$_GET['slug']:'';$program=isset($_GET['program'])?$_GET['program']:'';$id=isset($_GET['id'])?$_GET['id']:'';$list=array_values(array_filter($items[$kind],function($v)use($kind,$slug,$program,$id){if(empty($v['published']))return false;if($id&&(!isset($v['id'])||$v['id']!==$id))return false;if($slug&&(!isset($v['slug'])||$v['slug']!==$slug))return false;if($program&&(!isset($v['program'])||$v['program']!==$program))return false;return true;}));usort($list,function($a,$b){return strcmp(isset($b['created_at'])?$b['created_at']:'',isset($a['created_at'])?$a['created_at']:'');});api_out(array('items'=>$list));}
 api_out(array('error'=>'Неизвестный запрос.'),404);
}
if($_SERVER['REQUEST_METHOD']!=='POST')api_out(array('error'=>'Метод не поддерживается.'),405);
$input=json_decode(file_get_contents('php://input'),true);if(!is_array($input))$input=array();$action=isset($input['action'])?$input['action']:'';
if($action==='setup'){if(!teyrix_rate_allow('admin-setup-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),3,3600))api_out(array('error'=>'Слишком много попыток настройки.'),429);if(!empty($admin['password_hash']))api_out(array('error'=>'Доступ администратора уже создан. Войдите по своему паролю.'),409);$pass=isset($input['password'])?(string)$input['password']:'';if(strlen($pass)<12)api_out(array('error'=>'Пароль должен содержать минимум 12 символов.'),422);if(!save_json_file($dir.'/admin.json',array('password_hash'=>password_hash($pass,PASSWORD_DEFAULT))))api_out(array('error'=>'Не удалось сохранить пароль. Проверьте права на папку data.'),500);session_regenerate_id(true);$_SESSION['teyrix_admin']=true;api_out(array('success'=>true));}
if($action==='login'){if(!teyrix_rate_allow('admin-login-'.hash('sha256',isset($_SERVER['REMOTE_ADDR'])?$_SERVER['REMOTE_ADDR']:'unknown'),8,900))api_out(array('error'=>'Слишком много попыток входа. Подождите 15 минут.'),429);$pass=isset($input['password'])?(string)$input['password']:'';if(empty($admin['password_hash'])||!password_verify($pass,$admin['password_hash']))api_out(array('error'=>'Неверный пароль администратора.'),403);session_regenerate_id(true);$_SESSION['teyrix_admin']=true;api_out(array('success'=>true));}
if($action==='logout'){unset($_SESSION['teyrix_admin']);session_regenerate_id(true);api_out(array('success'=>true));}
if(empty($_SESSION['teyrix_admin']))api_out(array('error'=>'Требуется вход администратора.'),401);
if($action==='navigation_save'){ $nav=isset($input['items'])&&is_array($input['items'])?$input['items']:array();$clean=array();foreach($nav as $n){if(!is_array($n))continue;$label=trim(strip_tags(isset($n['label'])?$n['label']:''));$url=trim(isset($n['url'])?$n['url']:'');$parent=trim(strip_tags(isset($n['parent'])?$n['parent']:''));if($label===''||$url===''||strlen($label)>60||!preg_match('~^(https?://|/)[^<>\"\\\\]*$~i',$url))continue;$clean[]=array('id'=>bin2hex(random_bytes(5)),'label'=>$label,'url'=>$url,'parent'=>$parent);}if(!save_json_file($dir.'/navigation.json',$clean))api_out(array('error'=>'Не удалось сохранить меню.'),500);api_out(array('success'=>true,'items'=>$clean));}
$kind=isset($input['kind'])?$input['kind']:'';if(!isset($types[$kind]))api_out(array('error'=>'Неизвестный раздел.'),422);
$id=isset($input['id'])?(string)$input['id']:'';
if($action==='delete'||$action==='update'){
 $found=false;
 foreach($items[$kind] as $i=>$old){
  if(isset($old['id'])&&(string)$old['id']===$id){
   $found=true;
   if($action==='delete'){if($kind==='page'){$nav=read_json_file($dir.'/navigation.json',array());$nav=array_values(array_filter($nav,function($n)use($old){return !isset($n['url'])||$n['url']!=='/page.php?slug='.$old['slug'];}));save_json_file($dir.'/navigation.json',$nav);}if($kind==='download'&&isset($old['file_url'])&&strpos($old['file_url'],'/uploads/files/')===0){$local=dirname(__DIR__,2).$old['file_url'];if(is_file($local))@unlink($local);}array_splice($items[$kind],$i,1);}
   else{
    $title=trim(isset($input['title'])?(string)$input['title']:'');if($title==='')api_out(array('error'=>'Укажите название.'),422);
    $items[$kind][$i]['title']=$title;$items[$kind][$i]['body']=content_clean_html(isset($input['body'])?$input['body']:'');$items[$kind][$i]['image']=trim(isset($input['image'])?(string)$input['image']:'');
    if($kind==='program'||$kind==='page'){$slug=strtolower(trim(isset($input['slug'])?(string)$input['slug']:''));if(!preg_match('/^[a-z0-9-]+$/',$slug))api_out(array('error'=>'Код должен содержать латинские буквы, цифры и дефис.'),422);foreach($items[$kind] as $j=>$other)if($j!==$i&&isset($other['slug'])&&$other['slug']===$slug)api_out(array('error'=>'Такой код уже используется.'),409);$items[$kind][$i]['slug']=$slug;}
    if($kind==='lesson'){$items[$kind][$i]['program']=strtolower(trim(isset($input['program'])?(string)$input['program']:'photoshop'));$quiz=trim(isset($input['quiz'])?(string)$input['quiz']:'');if($quiz!==''&&!is_array(json_decode($quiz,true)))api_out(array('error'=>'Тест должен быть корректным JSON-массивом.'),422);$items[$kind][$i]['quiz']=$quiz;}
    if($kind==='program')foreach(array('description','screenshots','file_url','external_url') as $field)$items[$kind][$i][$field]=trim(isset($input[$field])?(string)$input[$field]:'');
    if($kind==='course')$items[$kind][$i]['description']=trim(isset($input['description'])?(string)$input['description']:'');
    if($kind==='download'){$items[$kind][$i]['file_url']=trim(isset($input['file_url'])?(string)$input['file_url']:'');$items[$kind][$i]['external_url']=trim(isset($input['external_url'])?(string)$input['external_url']:'');}
    if($kind==='game')$items[$kind][$i]['external_url']=trim(isset($input['external_url'])?(string)$input['external_url']:'');
    if(in_array($kind,array('lesson','news'),true))$items[$kind][$i]['youtube']=trim(isset($input['youtube'])?(string)$input['youtube']:'');
    if(in_array($kind,array('lesson','news','course','article','page'),true))$items[$kind][$i]['excerpt']=function_exists('mb_substr')?mb_substr(strip_tags($items[$kind][$i]['body']),0,180,'UTF-8'):substr(strip_tags($items[$kind][$i]['body']),0,180);
   }
   break;
  }
 }
 if(!$found)api_out(array('error'=>'Материал не найден.'),404);
 if(!save_json_file($files[$kind],$items[$kind]))api_out(array('error'=>'Не удалось сохранить изменения. Проверьте права на папку data.'),500);
 content_log($dir,$action,$kind,$id);api_out(array('success'=>true));
}
if($action==='create'){
 $title=trim(isset($input['title'])?(string)$input['title']:'');$body=content_clean_html(isset($input['body'])?$input['body']:'');if($title==='')api_out(array('error'=>'Укажите название.'),422);
 $item=array('id'=>bin2hex(random_bytes(6)),'title'=>$title,'body'=>$body,'created_at'=>gmdate('c'),'date'=>date('d.m.Y'),'published'=>true,'image'=>trim(isset($input['image'])?(string)$input['image']:''));
 if($kind==='program'||$kind==='page'){$slug=strtolower(trim(isset($input['slug'])?(string)$input['slug']:''));if(!preg_match('/^[a-z0-9-]+$/',$slug))api_out(array('error'=>'Код должен содержать латинские буквы, цифры и дефис.'),422);foreach($items[$kind] as $old)if(isset($old['slug'])&&$old['slug']===$slug)api_out(array('error'=>'Такой код уже существует.'),409);$item['slug']=$slug;if($kind==='program')$item=array_merge($item,array('description'=>trim(isset($input['description'])?(string)$input['description']:''),'screenshots'=>trim(isset($input['screenshots'])?(string)$input['screenshots']:''),'file_url'=>trim(isset($input['file_url'])?(string)$input['file_url']:''),'external_url'=>trim(isset($input['external_url'])?(string)$input['external_url']:'')));}
 if($kind==='lesson'){$item['program']=strtolower(trim(isset($input['program'])?(string)$input['program']:'photoshop'));$item['youtube']=trim(isset($input['youtube'])?(string)$input['youtube']:'');$quiz=trim(isset($input['quiz'])?(string)$input['quiz']:'');if($quiz!==''&&!is_array(json_decode($quiz,true)))api_out(array('error'=>'Тест должен быть корректным JSON-массивом.'),422);$item['quiz']=$quiz;}
 if($kind==='news')$item['youtube']=trim(isset($input['youtube'])?(string)$input['youtube']:'');
 if($kind==='course')$item['description']=trim(isset($input['description'])?(string)$input['description']:'');
 if($kind==='download'){$item['file_url']=trim(isset($input['file_url'])?(string)$input['file_url']:'');$item['external_url']=trim(isset($input['external_url'])?(string)$input['external_url']:'');if(!$item['file_url']&&!$item['external_url'])api_out(array('error'=>'Добавьте файл или внешнюю ссылку.'),422);}
 if($kind==='game')$item['external_url']=trim(isset($input['external_url'])?(string)$input['external_url']:'');
 if(in_array($kind,array('lesson','news','course','article','page'),true)){$item['excerpt']=function_exists('mb_substr')?mb_substr(strip_tags($body),0,180,'UTF-8'):substr(strip_tags($body),0,180);if($kind!=='course'&&$body==='')api_out(array('error'=>'Заполните текст публикации.'),422);}
 $items[$kind][]=$item;if(!save_json_file($files[$kind],$items[$kind]))api_out(array('error'=>'Не удалось сохранить материал. Проверьте права на папку data.'),500);content_log($dir,'create',$kind,$item['id']);api_out(array('success'=>true,'item'=>$item));
}
api_out(array('error'=>'Неизвестное действие.'),400);
