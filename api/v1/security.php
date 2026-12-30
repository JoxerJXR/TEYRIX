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

if (!function_exists('teyrix_clean_html')) {
function teyrix_clean_html($html) {
 $html=(string)$html;if(strlen($html)>2097152)$html=substr($html,0,2097152);
 if(!class_exists('DOMDocument'))return htmlspecialchars(strip_tags($html),ENT_QUOTES,'UTF-8');
 $doc=new DOMDocument('1.0','UTF-8');$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8"><div id="teyrix-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);libxml_clear_errors();libxml_use_internal_errors($old);
 $xp=new DOMXPath($doc);$roots=$xp->query('//*[@id="teyrix-root"]');if(!$roots||!$roots->length)return '';$root=$roots->item(0);$allowed=array('p','br','strong','b','em','i','u','ul','ol','li','h2','h3','blockquote','img','a','div','span');
 $walk=function($node)use(&$walk,$allowed){for($child=$node->firstChild;$child;){$next=$child->nextSibling;if($child->nodeType===XML_ELEMENT_NODE){$tag=strtolower($child->nodeName);if(!in_array($tag,$allowed,true)){if(in_array($tag,array('script','style','iframe','object','embed','svg','math','form','input','button','textarea','video','audio','source'),true))$node->removeChild($child);else{while($child->firstChild)$node->insertBefore($child->firstChild,$child);$node->removeChild($child);}}else{$keep=$tag==='a'?array('href','title'):($tag==='img'?array('src','alt','title'):array());$attrs=array();foreach($child->attributes as $attr)$attrs[]=$attr->name;foreach($attrs as $name){$name=strtolower($name);$value=trim($child->getAttribute($name));if(!in_array($name,$keep,true))$child->removeAttribute($name);elseif($name==='href'&&!preg_match('~^(https?://|mailto:|/)~i',$value))$child->removeAttribute($name);elseif($name==='src'&&!preg_match('~^(https?://|/uploads/)~i',$value))$child->removeAttribute($name);}if($tag==='img'&&!$child->hasAttribute('src'))$node->removeChild($child);else $walk($child);}}elseif($child->nodeType!==XML_TEXT_NODE)$node->removeChild($child);$child=$next;}};$walk($root);$out='';foreach($root->childNodes as $child)$out.=$doc->saveHTML($child);return $out;
}}
