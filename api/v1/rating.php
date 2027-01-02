<?php
require_once __DIR__.'/security.php';teyrix_security_bootstrap();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$dir=dirname(__DIR__,2).'/data';if(!is_dir($dir))@mkdir($dir,0750,true);
$file=$dir.'/ratings.json';
function rating_read($file){if(!is_file($file))return array();$d=json_decode(file_get_contents($file),true);return is_array($d)?$d:array();}
function rating_out($d,$code=200){http_response_code($code);echo json_encode($d,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$kind=isset($_REQUEST['kind'])?preg_replace('/[^a-z]/','',$_REQUEST['kind']):'';
$id=isset($_REQUEST['id'])?preg_replace('/[^a-zA-Z0-9_-]/','',$_REQUEST['id']):'';
if(!in_array($kind,array('news','lesson','program','article'),true)||$id==='')rating_out(array('error'=>'Некорректный материал.'),422);
$data=rating_read($file);$key=$kind.':'.$id;if(!isset($data[$key])||!is_array($data[$key]))$data[$key]=array('votes'=>array());
$visitor=!empty($_SESSION['teyrix_user']['id'])?(string)$_SESSION['teyrix_user']['id']:'';
if($_SERVER['REQUEST_METHOD']==='GET'){$votes=$data[$key]['votes'];$sum=0;foreach($votes as $v)$sum+=(int)$v;$count=count($votes);rating_out(array('average'=>$count?round($sum/$count,1):0,'count'=>$count,'mine'=>isset($votes[$visitor])?(int)$votes[$visitor]:0));}
if($_SERVER['REQUEST_METHOD']!=='POST')rating_out(array('error'=>'Метод не поддерживается.'),405);
if(empty($_SESSION['teyrix_user']['id']))rating_out(array('error'=>'Чтобы оценивать материалы, войдите или зарегистрируйтесь.','login_url'=>'/profile.php'),401);
$input=json_decode(file_get_contents('php://input'),true);$score=isset($input['score'])?(int)$input['score']:0;
if($score<1||$score>10)rating_out(array('error'=>'Оценка должна быть от 1 до 10.'),422);
$data[$key]['votes'][$visitor]=$score;
if(file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),LOCK_EX)===false)rating_out(array('error'=>'Не удалось сохранить оценку.'),500);
$votes=$data[$key]['votes'];$sum=0;foreach($votes as $v)$sum+=(int)$v;$count=count($votes);rating_out(array('success'=>true,'average'=>round($sum/$count,1),'count'=>$count,'mine'=>$score));
