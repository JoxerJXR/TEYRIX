<?php
if (!function_exists('teyrix_security_bootstrap')) {
function teyrix_security_bootstrap() {
 $https=(!empty($_SERVER['HTTPS'])&&strtolower((string)$_SERVER['HTTPS'])!=='off')||(isset($_SERVER['HTTP_X_FORWARDED_PROTO'])&&strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'])==='https');
 if(session_status()!==PHP_SESSION_ACTIVE){ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');session_name('TEYRIXSESSID');session_set_cookie_params(0,'/','',$https,true);session_start();}
 header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('Cache-Control: no-store');
 if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
  $host=strtolower((string)($_SERVER['HTTP_HOST']??''));$origin=(string)($_SERVER['HTTP_ORIGIN']??'');
  if($origin!==''){$parts=parse_url($origin);$oh=isset($parts['host'])?strtolower($parts['host']):'';$rh=preg_replace('/:\\d+$/','',$host);if(!$oh||($oh!==$rh&&$oh!=='www.'.$rh&&'www.'.$oh!==$rh)){http_response_code(403);header('Content-Type: application/json; charset=utf-8');echo json_encode(array('error'=>'Запрос отклонён проверкой источника.'));exit;}}
  if(strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE']??''))==='cross-site'){http_response_code(403);header('Content-Type: application/json; charset=utf-8');echo json_encode(array('error'=>'Межсайтовый запрос запрещён.'));exit;}
 }
}
function teyrix_rate_allow($key,$limit,$window){
 $dir=dirname(__DIR__,2).'/data';if(!is_dir($dir)&&!@mkdir($dir,0750,true))return false;$fp=@fopen($dir.'/rate-limits.json','c+');if(!$fp)return false;flock($fp,LOCK_EX);$raw=stream_get_contents($fp);$all=json_decode($raw,true);if(!is_array($all))$all=array();$now=time();$e=isset($all[$key])&&is_array($all[$key])?$all[$key]:array('start'=>$now,'count'=>0);if($now-(int)$e['start']>=$window)$e=array('start'=>$now,'count'=>0);$ok=(int)$e['count']<$limit;if($ok)$e['count']++;$all[$key]=$e;ftruncate($fp,0);rewind($fp);fwrite($fp,json_encode($all));fflush($fp);flock($fp,LOCK_UN);fclose($fp);return $ok;
}
}
